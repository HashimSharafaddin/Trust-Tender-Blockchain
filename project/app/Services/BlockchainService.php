<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Cache;

class BlockchainService
{
    private const DRIFT_CACHE_KEY = 'blockchain.time_drift_seconds_signed';
    private const DRIFT_CACHE_TTL_SECONDS = 300; // 5 minutes

    /**
     * Whether blockchain node is connected.
     * Set to false for stub mode.
     */
    /**
     * @var bool
     */
    private $isConnected = false;

    /**
     * Contract address from config
     */
    /**
     * @var string
     */
    private $contractAddress;

    /**
     * Contract ABI
     */
    /**
     * @var array|null
     */
    private $abi = null;

    /**
     * Signed drift in seconds: server_timestamp - blockchain_timestamp.
     * Positive means server ahead of chain, negative means server behind chain.
     *
     * @var int|null
     */
    private $timeDriftSecondsSigned = null;

    /**
     * Constructor - Initialize from config
     */
    public function __construct(){
        $this->contractAddress = config('blockchain.contract.address', '0x0000000000000000000000000000000000000000');
        $this->isConnected = config('blockchain.enabled', false);

        if ($this->isConnected) {
            $privateKey = trim((string) config('blockchain.admin.private_key'));
            if ($privateKey === '') {
                $privateKey = trim((string) env('BLOCKCHAIN_ADMIN_PRIVATE_KEY', ''));
            }
            if ($privateKey === '' || str_contains($privateKey, 'YOUR_PRIVATE_KEY_HERE')) {
                $this->isConnected = false;
                Log::warning('BlockchainService disabled - admin private key missing');
            }
        }
    }

    /**
     * Store signed drift in both memory and cache.
     */
    private function storeTimeDriftSecondsSigned(int $driftSecondsSigned): void
    {
        $this->timeDriftSecondsSigned = $driftSecondsSigned;
        // IMPORTANT: Some installations use database cache without the `cache` table migrated.
        // Use file cache for this key to avoid SQL errors, and fail gracefully if caching is unavailable.
        try {
            Cache::store('file')->put(self::DRIFT_CACHE_KEY, $driftSecondsSigned, self::DRIFT_CACHE_TTL_SECONDS);
        } catch (\Throwable $e) {
            // ignore cache failures (we still keep the in-memory drift)
        }
    }

    /**
     * Get the last known signed drift (server - chain), from memory or cache.
     */
    public function getTimeDriftSecondsSigned(): int
    {
        if ($this->timeDriftSecondsSigned !== null) {
            return (int) $this->timeDriftSecondsSigned;
        }

        try {
            $cached = Cache::store('file')->get(self::DRIFT_CACHE_KEY);
            if (is_numeric($cached)) {
                $this->timeDriftSecondsSigned = (int) $cached;
                return (int) $this->timeDriftSecondsSigned;
            }
        } catch (\Throwable $e) {
            // ignore cache failures
        }

        return 0;
    }

    /**
     * Return an adjusted "blockchain-aligned" current time using the last known drift.
     *
     * As requested: time() - drift_seconds (with drift stored as signed server - chain).
     */
    public function getAdjustedBlockchainTime(): int
    {
        return time() - $this->getTimeDriftSecondsSigned();
    }

    /**
     * Read on-chain project state using the public `projects(projectId)` mapping.
     * Also returns `winners(projectId)` (0x0 if not selected).
     *
     * @param int $projectId On-chain project ID
     * @return array{
     *   projectId:int,
     *   deadline:int,
     *   minAmount:string,
     *   maxAmount:string,
     *   clientAddress:string,
     *   createdAt:int,
     *   isOpened:bool,
     *   isClosed:bool,
     *   bidsCount:int,
     *   winner:string
     * }
     * @throws Exception
     */
    public function getProjectState(int $projectId): array
    {
        try {
            if (!$this->isConnected) {
                throw new Exception('Blockchain is disabled or not configured.');
            }

            $rpcUrl = $this->getRpcUrl();
            $abiPath = config('blockchain.abi_path');

            if (!$rpcUrl) {
                throw new Exception('BLOCKCHAIN_RPC_URL is not configured.');
            }
            if (!$abiPath || !File::exists($abiPath)) {
                throw new Exception('Contract ABI file not found at: ' . ($abiPath ?: '(null)'));
            }

            $payload = $this->runNodeScript(base_path('scripts/blockchain/getProjectState.mjs'), [
                '--rpcUrl', $rpcUrl,
                '--contractAddress', $this->contractAddress,
                '--abiPath', $abiPath,
                '--projectId', (string) $projectId,
            ]);

            $deadline = isset($payload['deadline']) && is_numeric($payload['deadline']) ? (int) $payload['deadline'] : 0;
            $isOpened = (bool) ($payload['isOpened'] ?? false);
            $isClosed = (bool) ($payload['isClosed'] ?? false);
            $bidsCount = isset($payload['bidsCount']) && is_numeric($payload['bidsCount']) ? (int) $payload['bidsCount'] : 0;
            $winner = (string) ($payload['winner'] ?? '0x0000000000000000000000000000000000000000');

            return [
                'projectId' => (int) ($payload['projectId'] ?? $projectId),
                'deadline' => $deadline,
                'minAmount' => (string) ($payload['minAmount'] ?? '0'),
                'maxAmount' => (string) ($payload['maxAmount'] ?? '0'),
                'clientAddress' => (string) ($payload['clientAddress'] ?? ''),
                'createdAt' => isset($payload['createdAt']) && is_numeric($payload['createdAt']) ? (int) $payload['createdAt'] : 0,
                'isOpened' => $isOpened,
                'isClosed' => $isClosed,
                'bidsCount' => $bidsCount,
                'winner' => $winner,
            ];
        } catch (Exception $e) {
            Log::error('BlockchainService::getProjectState failed', [
                'error' => $e->getMessage(),
                'project_id' => $projectId,
                'trace' => $e->getTraceAsString(),
            ]);
            throw new Exception('Failed to read project state on blockchain: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Create a project on the blockchain
     *
     * @param int $projectId The Laravel project ID
     * @param string $clientAddress The client's wallet address (0x... format)
     * @param int $deadlineTimestamp Unix timestamp for project deadline
     * @param int $minAmount Minimum bid amount (in wei/smallest unit)
     * @param int $maxAmount Maximum bid amount (in wei/smallest unit)
     * @param string $projectInfoHash SHA-256 hash of title/description/attachment URL(s) (bytes32)
     * @return string Transaction hash (0x... format)
     * @throws Exception
     */
    public function createProject(
        int $projectId,
        string $clientAddress,
        int $deadlineTimestamp,
        int $minAmount,
        int $maxAmount,
        string $projectInfoHash
    ): string {
        try {
            if (!$this->isConnected) {
                throw new Exception('Blockchain is disabled or not configured.');
            }

            $rpcUrl = $this->getRpcUrl();
            $rawPrivateKey = (string) config('blockchain.admin.private_key');
            if (trim($rawPrivateKey) === '') {
                $rawPrivateKey = (string) env('BLOCKCHAIN_ADMIN_PRIVATE_KEY', '');
            }
            $adminPrivateKey = $this->normalizeEvmPrivateKey($rawPrivateKey);
            $abiPath = config('blockchain.abi_path');

            if (!$rpcUrl) {
                throw new Exception('BLOCKCHAIN_RPC_URL is not configured.');
            }
            if (!$adminPrivateKey) {
                throw new Exception('BLOCKCHAIN_ADMIN_PRIVATE_KEY is not configured.');
            }
            if (!$this->isValidEvmAddress($clientAddress)) {
                throw new Exception('Client EVM address is invalid. Expected 0x + 40 hex chars.');
            }
            if (!$abiPath || !File::exists($abiPath)) {
                throw new Exception('Contract ABI file not found at: ' . ($abiPath ?: '(null)'));
            }

            $projectInfoHash = $this->normalizeBytes32Hash($projectInfoHash);
            $payload = $this->runNodeScript(base_path('scripts/blockchain/createProject.mjs'), [
                '--rpcUrl', $rpcUrl,
                '--privateKey', $adminPrivateKey,
                '--contractAddress', $this->contractAddress,
                '--abiPath', $abiPath,
                '--projectId', (string) $projectId,
                '--clientAddress', $clientAddress,
                '--deadline', (string) $deadlineTimestamp,
                '--minAmount', (string) $minAmount,
                '--maxAmount', (string) $maxAmount,
                '--projectInfoHash', $projectInfoHash,
                '--gasLimit', (string) config('blockchain.gas_limit', 5000000),
            ]);

            $transactionHash = $payload['transactionHash'] ?? null;
            if (!$transactionHash || !is_string($transactionHash)) {
                throw new Exception('Blockchain script did not return a transactionHash.');
            }

            Log::info('BlockchainService::createProject - SENT', [
                'project_id' => $projectId,
                'client_address' => $clientAddress,
                'deadline_timestamp' => $deadlineTimestamp,
                'min_amount' => $minAmount,
                'max_amount' => $maxAmount,
                'transaction_hash' => $transactionHash,
                'contract_address' => $this->contractAddress,
                'block_number' => $payload['blockNumber'] ?? null,
                'receipt_status' => $payload['status'] ?? null,
                'mode' => 'node+ethers',
            ]);

            return $transactionHash;
        } catch (Exception $e) {
            Log::error('BlockchainService::createProject failed', [
                'error' => $e->getMessage(),
                'project_id' => $projectId,
                'client_address' => $clientAddress,
                'deadline_timestamp' => $deadlineTimestamp,
                'trace' => $e->getTraceAsString(),
            ]);
            throw new Exception('Failed to create project on blockchain: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Submit a bid to the blockchain
     *
     * @param int $projectId The project ID
     * @param string $bidHash SHA-256 hash of encrypted bid file (bytes32 format)
     * @param string $technicalHash SHA-256 hash of technical conditions (bytes32 format)
     * @param int $amount Bid amount (in wei/smallest unit)
     * @param string|null $signerPrivateKey The bidder's private key (required, contract uses msg.sender)
     * @return string Transaction hash (0x... format)
     * @throws Exception
     */
    public function submitBid(
        int $projectId,
        string $bidHash,
        string $technicalHash,
        int $amount,
        ?string $signerPrivateKey = null
    ): string {
        try {
            if (!$this->isConnected) {
                throw new Exception('Blockchain is disabled or not configured.');
            }

            // Validate time synchronization before submitting bid
            $this->validateTimeSynchronization();

            $rpcUrl = $this->getRpcUrl();
            $abiPath = config('blockchain.abi_path');

            if (!$rpcUrl) {
                throw new Exception('BLOCKCHAIN_RPC_URL is not configured.');
            }
            if (!$signerPrivateKey) {
                throw new Exception('Signer private key is required to submit bid (contract uses msg.sender).');
            }
            $signerPrivateKey = $this->normalizeEvmPrivateKey($signerPrivateKey);
            if (!$abiPath || !File::exists($abiPath)) {
                throw new Exception('Contract ABI file not found at: ' . ($abiPath ?: '(null)'));
            }

            // Normalize hashes to bytes32 format (0x + 64 hex chars)
            $bidHash = $this->normalizeBytes32Hash($bidHash);
            $technicalHash = $this->normalizeBytes32Hash($technicalHash);

            $payload = $this->runNodeScript(base_path('scripts/blockchain/submitBid.mjs'), [
                '--rpcUrl', $rpcUrl,
                '--privateKey', $signerPrivateKey,
                '--contractAddress', $this->contractAddress,
                '--abiPath', $abiPath,
                '--projectId', (string) $projectId,
                '--bidHash', $bidHash,
                '--technicalHash', $technicalHash,
                '--amount', (string) $amount,
                '--gasLimit', (string) config('blockchain.gas_limit', 5000000),
            ]);

            $transactionHash = $payload['transactionHash'] ?? null;
            if (!$transactionHash || !is_string($transactionHash)) {
                throw new Exception('Blockchain script did not return a transactionHash.');
            }

            Log::info('BlockchainService::submitBid - SENT', [
                'project_id' => $projectId,
                'amount' => $amount,
                'bid_hash' => $bidHash,
                'technical_hash' => $technicalHash,
                'transaction_hash' => $transactionHash,
                'contract_address' => $this->contractAddress,
                'block_number' => $payload['blockNumber'] ?? null,
                'receipt_status' => $payload['status'] ?? null,
                'mode' => 'node+ethers',
            ]);

            return $transactionHash;
        } catch (Exception $e) {
            Log::error('BlockchainService::submitBid failed', [
                'error' => $e->getMessage(),
                'project_id' => $projectId,
                'bid_hash' => $bidHash,
                'technical_hash' => $technicalHash,
                'amount' => $amount,
                'trace' => $e->getTraceAsString(),
            ]);
            throw new Exception('Failed to submit bid on blockchain: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Get bid hashes from the blockchain for verification
     *
     * @param int $projectId The project ID
     * @param string $bidderAddress The contractor's wallet address
     * @return array{bidHash: string, technicalHash: string}|null The stored hashes, or null if not found
     * @throws Exception
     */
    public function getBidHashes(int $projectId, string $bidderAddress): ?array
    {
        try {
            if ($this->isConnected) {
                // TODO: Implement actual blockchain interaction
                // This would use Web3 library to call getBidHashes() on the smart contract
                // $web3 = new Web3($this->getRpcUrl());
                // $contract = $web3->contract($this->contractAddress, $this->getABI());
                // $result = $contract->call('getBidHashes', [$projectId, $bidderAddress]);
                // return [
                //     'bidHash' => $result['bidHash'],
                //     'technicalHash' => $result['technicalHash']
                // ];
            }

            // Stub implementation: Return fake hashes for testing
            $fakeBidHash = $this->generateFakeHash();
            $fakeTechnicalHash = $this->generateFakeHash();

            // Log the read operation for debugging
            Log::info('BlockchainService::getBidHashes - STUB MODE', [
                'project_id' => $projectId,
                'bidder_address' => $bidderAddress,
                'returned_bid_hash' => $fakeBidHash,
                'returned_technical_hash' => $fakeTechnicalHash,
                'contract_method' => 'getBidHashes',
                'contract_address' => $this->contractAddress,
                'mode' => 'stub',
            ]);

            return [
                'bidHash' => $fakeBidHash,
                'technicalHash' => $fakeTechnicalHash,
            ];
        } catch (Exception $e) {
            Log::error('BlockchainService::getBidHashes failed', [
                'error' => $e->getMessage(),
                'project_id' => $projectId,
                'bidder_address' => $bidderAddress,
                'trace' => $e->getTraceAsString(),
            ]);
            throw new Exception('Failed to get bid hashes from blockchain: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Verify a bid submission transaction receipt (BidSubmitted event).
     * Used by backend to confirm tx on chain before saving bid to DB.
     *
     * @param int $projectId On-chain project ID
     * @param string $transactionHash Tx hash (0x + 64 hex)
     * @param string|null $bidderEvmAddress Expected bidder address (optional; if provided must match event)
     * @return array{success: bool, projectId?: int, bidder?: string, blockNumber?: int, reason?: string}
     * @throws Exception
     */
    public function verifyBidSubmissionTransaction(
        int $projectId,
        string $transactionHash,
        ?string $bidderEvmAddress = null
    ): array {
        try {
            if (!$this->isConnected) {
                return ['success' => false, 'reason' => 'blockchain_disabled'];
            }

            $rpcUrl = $this->getRpcUrl();
            $abiPath = config('blockchain.abi_path');
            if (!$rpcUrl || !$abiPath || !File::exists($abiPath)) {
                return ['success' => false, 'reason' => 'config_missing'];
            }

            $args = [
                '--rpcUrl', $rpcUrl,
                '--contractAddress', $this->contractAddress,
                '--abiPath', $abiPath,
                '--transactionHash', $transactionHash,
                '--projectId', (string) $projectId,
            ];
            if ($bidderEvmAddress !== null && $bidderEvmAddress !== '') {
                $args[] = '--bidder';
                $args[] = $bidderEvmAddress;
            }

            $payload = $this->runNodeScript(base_path('scripts/blockchain/getBidSubmissionReceipt.mjs'), $args);

            if (!empty($payload['success']) && !empty($payload['projectId'])) {
                if ((int) $payload['projectId'] !== $projectId) {
                    return ['success' => false, 'reason' => 'project_id_mismatch'];
                }
                if ($bidderEvmAddress !== null && $bidderEvmAddress !== '' && !empty($payload['bidder'])) {
                    $normalized = strtolower(trim($payload['bidder']));
                    $expected = strtolower(trim($bidderEvmAddress));
                    if ($normalized !== $expected) {
                        return ['success' => false, 'reason' => 'bidder_mismatch'];
                    }
                }
                return [
                    'success' => true,
                    'projectId' => (int) $payload['projectId'],
                    'bidder' => $payload['bidder'] ?? null,
                    'blockNumber' => isset($payload['blockNumber']) ? (int) $payload['blockNumber'] : null,
                ];
            }

            return [
                'success' => false,
                'reason' => $payload['reason'] ?? 'verification_failed',
            ];
        } catch (Exception $e) {
            Log::error('BlockchainService::verifyBidSubmissionTransaction failed', [
                'error' => $e->getMessage(),
                'project_id' => $projectId,
                'transaction_hash' => $transactionHash,
            ]);
            return ['success' => false, 'reason' => 'exception', 'message' => $e->getMessage()];
        }
    }

    /**
     * Verify technical evaluation update transaction receipt (TechnicalEvaluationUpdated event).
     *
     * @param int $projectId On-chain project ID
     * @param string $transactionHash Tx hash (0x + 64 hex)
     * @param string|null $bidderEvmAddress Expected bidder address
     * @param bool|null $matched Expected matched value
     * @return array{success: bool, projectId?: int, bidder?: string, matched?: bool, reason?: string}
     */
    public function verifyTechnicalEvaluationTransaction(
        int $projectId,
        string $transactionHash,
        ?string $bidderEvmAddress = null,
        ?bool $matched = null
    ): array {
        try {
            if (!$this->isConnected) {
                return ['success' => false, 'reason' => 'blockchain_disabled'];
            }

            $rpcUrl = $this->getRpcUrl();
            $abiPath = config('blockchain.abi_path');
            if (!$rpcUrl || !$abiPath || !File::exists($abiPath)) {
                return ['success' => false, 'reason' => 'config_missing'];
            }

            $args = [
                '--rpcUrl', $rpcUrl,
                '--contractAddress', $this->contractAddress,
                '--abiPath', $abiPath,
                '--transactionHash', $transactionHash,
                '--projectId', (string) $projectId,
            ];
            if ($bidderEvmAddress !== null && $bidderEvmAddress !== '') {
                $args[] = '--bidder';
                $args[] = $bidderEvmAddress;
            }
            if ($matched !== null) {
                $args[] = '--matched';
                $args[] = $matched ? 'true' : 'false';
            }

            $payload = $this->runNodeScript(base_path('scripts/blockchain/getTechnicalEvaluationReceipt.mjs'), $args);

            if (!empty($payload['success']) && !empty($payload['projectId'])) {
                if ((int) $payload['projectId'] !== $projectId) {
                    return ['success' => false, 'reason' => 'project_id_mismatch'];
                }
                if ($bidderEvmAddress !== null && $bidderEvmAddress !== '' && !empty($payload['bidder'])) {
                    $normalized = strtolower(trim($payload['bidder']));
                    $expected = strtolower(trim($bidderEvmAddress));
                    if ($normalized !== $expected) {
                        return ['success' => false, 'reason' => 'bidder_mismatch'];
                    }
                }
                if ($matched !== null && isset($payload['matched']) && (bool) $payload['matched'] !== $matched) {
                    return ['success' => false, 'reason' => 'matched_mismatch'];
                }
                return [
                    'success' => true,
                    'projectId' => (int) $payload['projectId'],
                    'bidder' => $payload['bidder'] ?? null,
                    'matched' => $payload['matched'] ?? null,
                ];
            }

            return [
                'success' => false,
                'reason' => $payload['reason'] ?? 'verification_failed',
            ];
        } catch (Exception $e) {
            Log::error('BlockchainService::verifyTechnicalEvaluationTransaction failed', [
                'error' => $e->getMessage(),
                'project_id' => $projectId,
                'transaction_hash' => $transactionHash,
            ]);
            return ['success' => false, 'reason' => 'exception', 'message' => $e->getMessage()];
        }
    }

    /**
     * Verify ProjectOpened transaction receipt (ProjectOpened event).
     *
     * @param int $projectId On-chain project ID
     * @param string $transactionHash Tx hash (0x + 64 hex)
     * @return array{success: bool, projectId?: int, timestamp?: string|null, blockNumber?: int|null, reason?: string, message?: string}
     */
    public function verifyProjectOpenedTransaction(int $projectId, string $transactionHash): array
    {
        try {
            if (!$this->isConnected) {
                return ['success' => false, 'reason' => 'blockchain_disabled'];
            }

            $rpcUrl = $this->getRpcUrl();
            $abiPath = config('blockchain.abi_path');
            if (!$rpcUrl || !$abiPath || !File::exists($abiPath)) {
                return ['success' => false, 'reason' => 'config_missing'];
            }

            $args = [
                '--rpcUrl', $rpcUrl,
                '--contractAddress', $this->contractAddress,
                '--abiPath', $abiPath,
                '--transactionHash', $transactionHash,
                '--projectId', (string) $projectId,
            ];

            $payload = $this->runNodeScript(base_path('scripts/blockchain/getProjectOpenedReceipt.mjs'), $args);

            if (!empty($payload['success']) && !empty($payload['projectId'])) {
                if ((int) $payload['projectId'] !== $projectId) {
                    return ['success' => false, 'reason' => 'project_id_mismatch'];
                }
                return [
                    'success' => true,
                    'projectId' => (int) $payload['projectId'],
                    'timestamp' => $payload['timestamp'] ?? null,
                    'blockNumber' => isset($payload['blockNumber']) ? (int) $payload['blockNumber'] : null,
                ];
            }

            return [
                'success' => false,
                'reason' => $payload['reason'] ?? 'verification_failed',
            ];
        } catch (Exception $e) {
            Log::error('BlockchainService::verifyProjectOpenedTransaction failed', [
                'error' => $e->getMessage(),
                'project_id' => $projectId,
                'transaction_hash' => $transactionHash,
            ]);
            return ['success' => false, 'reason' => 'exception', 'message' => $e->getMessage()];
        }
    }

    /**
     * Verify WinnerSelected transaction receipt (WinnerSelected event).
     *
     * @param int $projectId On-chain project ID
     * @param string $transactionHash Tx hash (0x + 64 hex)
     * @return array{success: bool, projectId?: int, winner?: string|null, winningAmount?: string|null, winningBidHash?: string|null, blockNumber?: int|null, reason?: string, message?: string}
     */
    public function verifyWinnerSelectedTransaction(int $projectId, string $transactionHash): array
    {
        try {
            if (!$this->isConnected) {
                return ['success' => false, 'reason' => 'blockchain_disabled'];
            }

            $rpcUrl = $this->getRpcUrl();
            $abiPath = config('blockchain.abi_path');
            if (!$rpcUrl || !$abiPath || !File::exists($abiPath)) {
                return ['success' => false, 'reason' => 'config_missing'];
            }

            $args = [
                '--rpcUrl', $rpcUrl,
                '--contractAddress', $this->contractAddress,
                '--abiPath', $abiPath,
                '--transactionHash', $transactionHash,
                '--projectId', (string) $projectId,
            ];

            $payload = $this->runNodeScript(base_path('scripts/blockchain/getWinnerSelectedReceipt.mjs'), $args);

            if (!empty($payload['success']) && !empty($payload['projectId'])) {
                if ((int) $payload['projectId'] !== $projectId) {
                    return ['success' => false, 'reason' => 'project_id_mismatch'];
                }
                return [
                    'success' => true,
                    'projectId' => (int) $payload['projectId'],
                    'winner' => $payload['winner'] ?? null,
                    'winningAmount' => isset($payload['winningAmount']) ? (string) $payload['winningAmount'] : null,
                    'winningBidHash' => $payload['winningBidHash'] ?? null,
                    'blockNumber' => isset($payload['blockNumber']) ? (int) $payload['blockNumber'] : null,
                ];
            }

            return [
                'success' => false,
                'reason' => $payload['reason'] ?? 'verification_failed',
            ];
        } catch (Exception $e) {
            Log::error('BlockchainService::verifyWinnerSelectedTransaction failed', [
                'error' => $e->getMessage(),
                'project_id' => $projectId,
                'transaction_hash' => $transactionHash,
            ]);
            return ['success' => false, 'reason' => 'exception', 'message' => $e->getMessage()];
        }
    }

    /**
     * Verify openProjectAndSelectWinner transaction receipt (both ProjectOpened AND WinnerSelected events).
     * Used for the combined open + select winner single transaction flow.
     *
     * @param int $projectId On-chain project ID
     * @param string $transactionHash Tx hash (0x + 64 hex)
     * @return array{success: bool, projectId?: int, timestamp?: string|null, winner?: string|null, winningAmount?: string|null, winningBidHash?: string|null, blockNumber?: int|null, reason?: string, message?: string}
     */
    public function verifyOpenAndSelectWinnerTransaction(int $projectId, string $transactionHash): array
    {
        try {
            if (!$this->isConnected) {
                return ['success' => false, 'reason' => 'blockchain_disabled'];
            }

            $rpcUrl = $this->getRpcUrl();
            $abiPath = config('blockchain.abi_path');
            if (!$rpcUrl || !$abiPath || !File::exists($abiPath)) {
                return ['success' => false, 'reason' => 'config_missing'];
            }

            $args = [
                '--rpcUrl', $rpcUrl,
                '--contractAddress', $this->contractAddress,
                '--abiPath', $abiPath,
                '--transactionHash', $transactionHash,
                '--projectId', (string) $projectId,
            ];

            $payload = $this->runNodeScript(base_path('scripts/blockchain/getOpenAndSelectWinnerReceipt.mjs'), $args);

            if (!empty($payload['success']) && !empty($payload['projectId'])) {
                if ((int) $payload['projectId'] !== $projectId) {
                    return ['success' => false, 'reason' => 'project_id_mismatch'];
                }
                return [
                    'success' => true,
                    'projectId' => (int) $payload['projectId'],
                    'timestamp' => $payload['timestamp'] ?? null,
                    'winner' => $payload['winner'] ?? null,
                    'winningAmount' => isset($payload['winningAmount']) ? (string) $payload['winningAmount'] : null,
                    'winningBidHash' => $payload['winningBidHash'] ?? null,
                    'blockNumber' => isset($payload['blockNumber']) ? (int) $payload['blockNumber'] : null,
                ];
            }

            return [
                'success' => false,
                'reason' => $payload['reason'] ?? 'verification_failed',
            ];
        } catch (Exception $e) {
            Log::error('BlockchainService::verifyOpenAndSelectWinnerTransaction failed', [
                'error' => $e->getMessage(),
                'project_id' => $projectId,
                'transaction_hash' => $transactionHash,
            ]);
            return ['success' => false, 'reason' => 'exception', 'message' => $e->getMessage()];
        }
    }

    /**
     * Update technical evaluation for a bid
     *
     * @param int $projectId The project ID
     * @param string $bidderAddress The contractor's wallet address
     * @param bool $matched Whether the technical evaluation matched (true = Compliant, false = Non-Compliant)
     * @return string Transaction hash (0x... format)
     * @throws Exception
     */
    public function updateTechnicalEvaluation(
        int $projectId,
        string $bidderAddress,
        bool $matched
    ): string {
        try {
            if (!$this->isConnected) {
                throw new Exception('Blockchain is disabled or not configured.');
            }

            // Validate time synchronization before updating technical status
            $this->validateTimeSynchronization();

            $rpcUrl = $this->getRpcUrl();
            $rawPrivateKey = (string) config('blockchain.admin.private_key');
            if (trim($rawPrivateKey) === '') {
                $rawPrivateKey = (string) env('BLOCKCHAIN_ADMIN_PRIVATE_KEY', '');
            }
            $adminPrivateKey = $this->normalizeEvmPrivateKey($rawPrivateKey);
            $abiPath = config('blockchain.abi_path');

            if (!$rpcUrl) {
                throw new Exception('BLOCKCHAIN_RPC_URL is not configured.');
            }
            if (!$adminPrivateKey) {
                throw new Exception('BLOCKCHAIN_ADMIN_PRIVATE_KEY is not configured.');
            }
            if (!$this->isValidEvmAddress($bidderAddress)) {
                throw new Exception('Bidder EVM address is invalid. Expected 0x + 40 hex chars.');
            }
            if (!$abiPath || !File::exists($abiPath)) {
                throw new Exception('Contract ABI file not found at: ' . ($abiPath ?: '(null)'));
            }

            $payload = $this->runNodeScript(base_path('scripts/blockchain/updateTechnicalStatus.mjs'), [
                '--rpcUrl', $rpcUrl,
                '--privateKey', $adminPrivateKey,
                '--contractAddress', $this->contractAddress,
                '--abiPath', $abiPath,
                '--projectId', (string) $projectId,
                '--bidderAddress', $bidderAddress,
                '--matched', $matched ? 'true' : 'false',
                '--gasLimit', (string) config('blockchain.gas_limit', 5000000),
            ]);

            $transactionHash = $payload['transactionHash'] ?? null;
            if (!$transactionHash || !is_string($transactionHash)) {
                throw new Exception('Blockchain script did not return a transactionHash.');
            }

            Log::info('BlockchainService::updateTechnicalEvaluation - SENT', [
                'project_id' => $projectId,
                'bidder_address' => $bidderAddress,
                'matched' => $matched,
                'transaction_hash' => $transactionHash,
                'contract_address' => $this->contractAddress,
                'block_number' => $payload['blockNumber'] ?? null,
                'receipt_status' => $payload['status'] ?? null,
                'mode' => 'node+ethers',
            ]);

            return $transactionHash;
        } catch (Exception $e) {
            Log::error('BlockchainService::updateTechnicalEvaluation failed', [
                'error' => $e->getMessage(),
                'project_id' => $projectId,
                'bidder_address' => $bidderAddress,
                'matched' => $matched,
                'trace' => $e->getTraceAsString(),
            ]);
            throw new Exception('Failed to update technical evaluation on blockchain: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Close a project (stop accepting bids)
     *
     * @param int $projectId The project ID
     * @return string Transaction hash (0x... format)
     * @throws Exception
     */
    public function closeProject(int $projectId): string
    {
        try {
            if ($this->isConnected) {
                // TODO: Implement actual blockchain interaction
                // $web3 = new Web3($this->getRpcUrl());
                // $contract = $web3->contract($this->contractAddress, $this->getABI());
                // $result = $contract->send('closeProject', [$projectId]);
                // return $result->hash;
            }

            $transactionHash = $this->generateFakeTransactionHash();

            Log::info('BlockchainService::closeProject - STUB MODE', [
                'project_id' => $projectId,
                'transaction_hash' => $transactionHash,
                'contract_method' => 'closeProject',
                'contract_address' => $this->contractAddress,
                'mode' => 'stub',
            ]);

            return $transactionHash;
        } catch (Exception $e) {
            Log::error('BlockchainService::closeProject failed', [
                'error' => $e->getMessage(),
                'project_id' => $projectId,
                'trace' => $e->getTraceAsString(),
            ]);
            throw new Exception('Failed to close project on blockchain: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Open a project (after deadline, for evaluation)
     *
     * @param int $projectId The project ID
     * @param string $projectInfoHash SHA-256 hash of title/description/attachment URL(s) (bytes32)
     * @return string Transaction hash (0x... format)
     * @throws Exception
     */
    public function openProject(int $projectId, string $projectInfoHash): string
    {
        try {
            if (!$this->isConnected) {
                throw new Exception('Blockchain is disabled or not configured.');
            }

            // Validate time synchronization before opening project
            $this->validateTimeSynchronization();

            $rpcUrl = $this->getRpcUrl();
            $rawPrivateKey = (string) config('blockchain.admin.private_key');
            if (trim($rawPrivateKey) === '') {
                $rawPrivateKey = (string) env('BLOCKCHAIN_ADMIN_PRIVATE_KEY', '');
            }
            $adminPrivateKey = $this->normalizeEvmPrivateKey($rawPrivateKey);
            $abiPath = config('blockchain.abi_path');

            if (!$rpcUrl) {
                throw new Exception('BLOCKCHAIN_RPC_URL is not configured.');
            }
            if (!$adminPrivateKey) {
                throw new Exception('BLOCKCHAIN_ADMIN_PRIVATE_KEY is not configured.');
            }
            if (!$abiPath || !File::exists($abiPath)) {
                throw new Exception('Contract ABI file not found at: ' . ($abiPath ?: '(null)'));
            }

            $projectInfoHash = $this->normalizeBytes32Hash($projectInfoHash);
            $payload = $this->runNodeScript(base_path('scripts/blockchain/openProject.mjs'), [
                '--rpcUrl', $rpcUrl,
                '--privateKey', $adminPrivateKey,
                '--contractAddress', $this->contractAddress,
                '--abiPath', $abiPath,
                '--projectId', (string) $projectId,
                '--projectInfoHash', $projectInfoHash,
                '--gasLimit', (string) config('blockchain.gas_limit', 5000000),
            ]);

            $transactionHash = $payload['transactionHash'] ?? null;
            if (!$transactionHash || !is_string($transactionHash)) {
                throw new Exception('Blockchain script did not return a transactionHash.');
            }

            Log::info('BlockchainService::openProject - SENT', [
                'project_id' => $projectId,
                'transaction_hash' => $transactionHash,
                'contract_address' => $this->contractAddress,
                'block_number' => $payload['blockNumber'] ?? null,
                'receipt_status' => $payload['status'] ?? null,
                'mode' => 'node+ethers',
            ]);

            return $transactionHash;
        } catch (Exception $e) {
            Log::error('BlockchainService::openProject failed', [
                'error' => $e->getMessage(),
                'project_id' => $projectId,
                'trace' => $e->getTraceAsString(),
            ]);
            throw new Exception('Failed to open project on blockchain: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Select winner for a project
     * The contract automatically selects the lowest compliant bid.
     *
     * @param int $projectId The project ID
     * @return array{winner: string, transactionHash: string, winningAmount?: string, winningBidHash?: string} Winner details
     * @throws Exception
     */
    public function selectWinner(int $projectId): array
    {
        try {
            if (!$this->isConnected) {
                throw new Exception('Blockchain is disabled or not configured.');
            }

            // Validate time synchronization before selecting winner
            $this->validateTimeSynchronization();

            $rpcUrl = $this->getRpcUrl();
            $rawPrivateKey = (string) config('blockchain.admin.private_key');
            if (trim($rawPrivateKey) === '') {
                $rawPrivateKey = (string) env('BLOCKCHAIN_ADMIN_PRIVATE_KEY', '');
            }
            $adminPrivateKey = $this->normalizeEvmPrivateKey($rawPrivateKey);
            $abiPath = config('blockchain.abi_path');

            if (!$rpcUrl) {
                throw new Exception('BLOCKCHAIN_RPC_URL is not configured.');
            }
            if (!$adminPrivateKey) {
                throw new Exception('BLOCKCHAIN_ADMIN_PRIVATE_KEY is not configured.');
            }
            if (!$abiPath || !File::exists($abiPath)) {
                throw new Exception('Contract ABI file not found at: ' . ($abiPath ?: '(null)'));
            }

            $payload = $this->runNodeScript(base_path('scripts/blockchain/selectWinner.mjs'), [
                '--rpcUrl', $rpcUrl,
                '--privateKey', $adminPrivateKey,
                '--contractAddress', $this->contractAddress,
                '--abiPath', $abiPath,
                '--projectId', (string) $projectId,
                '--gasLimit', (string) config('blockchain.gas_limit', 5000000),
            ]);

            $transactionHash = $payload['transactionHash'] ?? null;
            if (!$transactionHash || !is_string($transactionHash)) {
                throw new Exception('Blockchain script did not return a transactionHash.');
            }

            $winnerAddress = $payload['winner'] ?? null;
            if (!$winnerAddress || !$this->isValidEvmAddress($winnerAddress)) {
                Log::warning('BlockchainService::selectWinner - No valid winner returned', [
                    'project_id' => $projectId,
                    'transaction_hash' => $transactionHash,
                    'winner_from_payload' => $winnerAddress,
                ]);
                // Still return the transaction hash even if winner is null (contract may have reverted)
                $winnerAddress = null;
            }

            $winningAmount = $payload['winningAmount'] ?? null;
            if ($winningAmount !== null && !is_string($winningAmount)) {
                $winningAmount = (string) $winningAmount;
            }
            if ($winningAmount !== null && $winningAmount !== '' && !ctype_digit(ltrim($winningAmount, '+'))) {
                Log::warning('BlockchainService::selectWinner - Invalid winningAmount returned', [
                    'project_id' => $projectId,
                    'transaction_hash' => $transactionHash,
                    'winningAmount_from_payload' => $winningAmount,
                ]);
                $winningAmount = null;
            }

            $winningBidHash = $payload['winningBidHash'] ?? null;
            if ($winningBidHash !== null && !is_string($winningBidHash)) {
                $winningBidHash = (string) $winningBidHash;
            }
            if ($winningBidHash !== null) {
                $winningBidHash = strtolower(trim($winningBidHash));
                if (!str_starts_with($winningBidHash, '0x') || strlen($winningBidHash) !== 66) {
                    Log::warning('BlockchainService::selectWinner - Invalid winningBidHash returned', [
                        'project_id' => $projectId,
                        'transaction_hash' => $transactionHash,
                        'winningBidHash_from_payload' => $winningBidHash,
                    ]);
                    $winningBidHash = null;
                }
            }

            Log::info('BlockchainService::selectWinner - SENT', [
                'project_id' => $projectId,
                'winner' => $winnerAddress,
                'transaction_hash' => $transactionHash,
                'winning_amount' => $winningAmount,
                'winning_bid_hash' => $winningBidHash,
                'contract_address' => $this->contractAddress,
                'block_number' => $payload['blockNumber'] ?? null,
                'receipt_status' => $payload['status'] ?? null,
                'mode' => 'node+ethers',
            ]);

            $result = [
                'winner' => $winnerAddress ?: '',
                'transactionHash' => $transactionHash,
            ];
            if ($winningAmount !== null) {
                $result['winningAmount'] = $winningAmount;
            }
            if ($winningBidHash !== null) {
                $result['winningBidHash'] = $winningBidHash;
            }

            return $result;
        } catch (Exception $e) {
            Log::error('BlockchainService::selectWinner failed', [
                'error' => $e->getMessage(),
                'project_id' => $projectId,
                'trace' => $e->getTraceAsString(),
            ]);
            throw new Exception('Failed to select winner on blockchain: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Get bid data from blockchain by project ID and bid index
     *
     * @param int $projectId The project ID
     * @param int $bidIndex The bid index (0-based)
     * @return array Bid data including amount, bidder, hashes, etc.
     * @throws Exception
     */
    public function getBid(int $projectId, int $bidIndex): array
    {
        try {
            if (!$this->isConnected) {
                throw new Exception('Blockchain is disabled or not configured.');
            }

            $rpcUrl = $this->getRpcUrl();
            $abiPath = config('blockchain.abi_path');

            if (!$rpcUrl) {
                throw new Exception('BLOCKCHAIN_RPC_URL is not configured.');
            }
            if (!$abiPath || !File::exists($abiPath)) {
                throw new Exception('Contract ABI file not found at: ' . ($abiPath ?: '(null)'));
            }

            $payload = $this->runNodeScript(base_path('scripts/blockchain/getBid.mjs'), [
                '--rpcUrl', $rpcUrl,
                '--contractAddress', $this->contractAddress,
                '--abiPath', $abiPath,
                '--projectId', (string) $projectId,
                '--bidIndex', (string) $bidIndex,
            ]);

            Log::info('BlockchainService::getBid - RETRIEVED', [
                'project_id' => $projectId,
                'bid_index' => $bidIndex,
                'bidder' => $payload['bidder'] ?? null,
                'amount' => $payload['amount'] ?? null,
                'contract_address' => $this->contractAddress,
                'mode' => 'node+ethers',
            ]);

            return $payload;
        } catch (Exception $e) {
            Log::error('BlockchainService::getBid failed', [
                'error' => $e->getMessage(),
                'project_id' => $projectId,
                'bid_index' => $bidIndex,
                'trace' => $e->getTraceAsString(),
            ]);
            throw new Exception('Failed to get bid from blockchain: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Get bids count for a project
     *
     * @param int $projectId The project ID
     * @return int Number of bids
     * @throws Exception
     */
    public function getBidsCount(int $projectId): int
    {
        try {
            if (!$this->isConnected) {
                throw new Exception('Blockchain is disabled or not configured.');
            }

            $rpcUrl = $this->getRpcUrl();
            $abiPath = config('blockchain.abi_path');

            if (!$rpcUrl) {
                throw new Exception('BLOCKCHAIN_RPC_URL is not configured.');
            }
            if (!$abiPath || !File::exists($abiPath)) {
                throw new Exception('Contract ABI file not found at: ' . ($abiPath ?: '(null)'));
            }

            $payload = $this->runNodeScript(base_path('scripts/blockchain/getBidsCount.mjs'), [
                '--rpcUrl', $rpcUrl,
                '--contractAddress', $this->contractAddress,
                '--abiPath', $abiPath,
                '--projectId', (string) $projectId,
            ]);

            $bidsCount = isset($payload['bidsCount']) ? (int) $payload['bidsCount'] : 0;

            Log::info('BlockchainService::getBidsCount - RETRIEVED', [
                'project_id' => $projectId,
                'bids_count' => $bidsCount,
                'contract_address' => $this->contractAddress,
                'mode' => 'node+ethers',
            ]);

            return $bidsCount;
        } catch (Exception $e) {
            Log::error('BlockchainService::getBidsCount failed', [
                'error' => $e->getMessage(),
                'project_id' => $projectId,
                'trace' => $e->getTraceAsString(),
            ]);
            throw new Exception('Failed to get bids count from blockchain: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Verify bid integrity
     *
     * @param int $projectId The project ID
     * @param string $bidderAddress The contractor's wallet address
     * @param string $submittedBidHash The hash to verify
     * @return bool True if hash matches
     * @throws Exception
     */
    public function verifyBidIntegrity(
        int $projectId,
        string $bidderAddress,
        string $submittedBidHash
    ): bool {
        try {
            if ($this->isConnected) {
                // TODO: Implement actual blockchain interaction
                // $web3 = new Web3($this->getRpcUrl());
                // $contract = $web3->contract($this->contractAddress, $this->getABI());
                // $bidHashBytes32 = $this->hexToBytes32($submittedBidHash);
                // $result = $contract->call('verifyBidIntegrity', [
                //     $projectId,
                //     $bidderAddress,
                //     $bidHashBytes32
                // ]);
                // return (bool) $result;
            }

            // Stub: Return true for testing
            Log::info('BlockchainService::verifyBidIntegrity - STUB MODE', [
                'project_id' => $projectId,
                'bidder_address' => $bidderAddress,
                'submitted_bid_hash' => $submittedBidHash,
                'contract_method' => 'verifyBidIntegrity',
                'contract_address' => $this->contractAddress,
                'mode' => 'stub',
            ]);

            return true;
        } catch (Exception $e) {
            Log::error('BlockchainService::verifyBidIntegrity failed', [
                'error' => $e->getMessage(),
                'project_id' => $projectId,
                'bidder_address' => $bidderAddress,
                'submitted_bid_hash' => $submittedBidHash,
                'trace' => $e->getTraceAsString(),
            ]);
            throw new Exception('Failed to verify bid integrity on blockchain: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Generate a fake Ethereum-style transaction hash for stub mode
     *
     * @return string Fake transaction hash (0x followed by 64 hex characters)
     */
    private function generateFakeTransactionHash(): string
    {
        return '0x' . bin2hex(random_bytes(32));
    }

    /**
     * Generate a fake hash for stub mode (SHA-256 hash)
     *
     * @return string Fake hash (64 hex characters)
     */
    private function generateFakeHash(): string
    {
        return hash('sha256', random_bytes(32));
    }

    /**
     * Set the blockchain connection status
     *
     * @param bool $connected
     * @return void
     */
    public function setConnected(bool $connected): void
    {
        $this->isConnected = $connected;
    }

    /**
     * Get the blockchain connection status
     *
     * @return bool
     */
    public function isConnected(): bool
    {
        return $this->isConnected;
    }

    /**
     * Set the contract address
     *
     * @param string $address
     * @return void
     */
    public function setContractAddress(string $address): void
    {
        $this->contractAddress = $address;
    }

    /**
     * Get the contract address
     *
     * @return string
     */
    public function getContractAddress(): string
    {
        return $this->contractAddress;
    }

    /**
     * Get contract ABI from file
     *
     * @return array|null
     */
    public function getABI(): ?array
    {
        if ($this->abi !== null) {
            return $this->abi;
        }

        $abiPath = config('blockchain.abi_path');

        if (!$abiPath || !File::exists($abiPath)) {
            Log::warning('BlockchainService::getABI - ABI file not found', [
                'path' => $abiPath,
            ]);
            return null;
        }

        try {
            $abiContent = File::get($abiPath);
            $this->abi = json_decode($abiContent, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Failed to parse ABI JSON: ' . json_last_error_msg());
            }

            return $this->abi;
        } catch (Exception $e) {
            Log::error('BlockchainService::getABI failed', [
                'error' => $e->getMessage(),
                'path' => $abiPath,
            ]);
            return null;
        }
    }

    /**
     * Get RPC URL from config
     *
     * @return string|null
     */
    public function getRpcUrl(): ?string
    {
        return config('blockchain.rpc_url');
    }

    /**
     * Convert hex string to bytes32 format
     *
     * @param string $hex Hex string (with or without 0x prefix)
     * @return string Bytes32 hex string (0x + 64 hex chars)
     */
    private function hexToBytes32(string $hex): string
    {
        // Remove 0x prefix if present
        $hex = ltrim($hex, '0x');

        // Pad to 64 characters (32 bytes)
        $hex = str_pad($hex, 64, '0', STR_PAD_LEFT);

        // Ensure it's exactly 64 characters
        $hex = substr($hex, 0, 64);

        return '0x' . $hex;
    }

    /**
     * Normalize a hash string to bytes32 format (0x + 64 hex chars, lowercase)
     *
     * @param string $hash Hash string (with or without 0x prefix)
     * @return string Normalized bytes32 hash (0x + 64 hex chars)
     * @throws Exception
     */
    private function normalizeBytes32Hash(string $hash): string
    {
        $hash = trim($hash);
        
        // Remove 0x prefix if present
        $hash = ltrim($hash, '0x');
        
        // Validate it's hex
        if (!preg_match('/^[a-fA-F0-9]+$/', $hash)) {
            throw new Exception('Invalid hash format. Expected hex string, got: ' . substr($hash, 0, 20) . '...');
        }
        
        // Pad to 64 characters (32 bytes) if needed
        $hash = str_pad($hash, 64, '0', STR_PAD_LEFT);
        
        // Ensure it's exactly 64 characters
        $hash = substr($hash, 0, 64);
        
        // Convert to lowercase and add 0x prefix
        return '0x' . strtolower($hash);
    }

    /**
     * Get deployment information
     *
     * @return array|null
     */
    public function getDeploymentInfo(): ?array
    {
        $infoPath = storage_path('app/blockchain/deployment-info.json');

        if (!File::exists($infoPath)) {
            return null;
        }

        try {
            $infoContent = File::get($infoPath);
            $info = json_decode($infoContent, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Failed to parse deployment info JSON: ' . json_last_error_msg());
            }

            return $info;
        } catch (Exception $e) {
            Log::error('BlockchainService::getDeploymentInfo failed', [
                'error' => $e->getMessage(),
                'path' => $infoPath,
            ]);
            return null;
        }
    }

    /**
     * Run a node script and parse JSON output.
     *
     * @param string $scriptPath Absolute path to script.
     * @param array<int, string> $args Flat argv array, e.g. ['--foo', 'bar']
     * @return array<string, mixed>
     * @throws Exception
     */
    private function runNodeScript(string $scriptPath, array $args): array
    {
        if (!File::exists($scriptPath)) {
            throw new Exception('Node script not found: ' . $scriptPath);
        }

        $nodeBin = $this->resolveNodeBin();

        // Build a command string that works reliably on Windows + Linux.
        // On Windows, PHP/Apache may not inherit PATH, so allow full node.exe path via BLOCKCHAIN_NODE_BIN.
        $cmdParts = array_merge([$nodeBin, $scriptPath], $args);
        $cmd = implode(' ', array_map('escapeshellarg', $cmdParts));

        // Use proc_open so this works even without symfony/process.
        $descriptorSpec = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        Log::debug('BlockchainService::runNodeScript start', [
            'node_bin' => $nodeBin,
            'script' => $scriptPath,
            'cmd' => $cmd,
        ]);

        $process = @proc_open($cmd, $descriptorSpec, $pipes, base_path());
        if (!is_resource($process)) {
            $last = error_get_last();
            $msg = $last['message'] ?? 'Unknown error';
            throw new Exception(
                'Failed to start node process. ' .
                'Make sure Node.js is installed and set BLOCKCHAIN_NODE_BIN to node.exe full path. ' .
                'Details: ' . $msg
            );
        }

        // No stdin needed.
        fclose($pipes[0]);

        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);

        if ($exitCode !== 0) {
            throw new Exception('Node script failed (exit ' . $exitCode . '): ' . trim((string) $stderr));
        }

        $decoded = json_decode((string) $stdout, true);
        if (!is_array($decoded) || json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Node script did not return valid JSON. Output: ' . trim((string) $stdout));
        }

        return $decoded;
    }

    /**
     * Resolve Node.js binary path for Windows/Laragon environments.
     */
    private function resolveNodeBin(): string
    {
        $configured = (string) config('blockchain.node_bin', 'node');
        $configured = trim($configured);

        // If user explicitly configured a path, prefer it.
        if ($configured !== '' && strtolower($configured) !== 'node') {
            return $configured;
        }

        // On non-Windows, just rely on PATH.
        if (PHP_OS_FAMILY !== 'Windows') {
            return $configured ?: 'node';
        }

        $candidates = [];

        // nvm-windows
        $nvmSymlink = getenv('NVM_SYMLINK');
        if ($nvmSymlink) {
            $candidates[] = rtrim($nvmSymlink, "\\/") . DIRECTORY_SEPARATOR . 'node.exe';
        }

        // Standard installers
        $pf = getenv('ProgramFiles');
        if ($pf) {
            $candidates[] = rtrim($pf, "\\/") . DIRECTORY_SEPARATOR . 'nodejs' . DIRECTORY_SEPARATOR . 'node.exe';
        }
        $pf86 = getenv('ProgramFiles(x86)');
        if ($pf86) {
            $candidates[] = rtrim($pf86, "\\/") . DIRECTORY_SEPARATOR . 'nodejs' . DIRECTORY_SEPARATOR . 'node.exe';
        }

        // Common Laragon locations (best-effort)
        $laragonRoot = getenv('LARAGON_ROOT') ?: 'C:\\laragon';
        $candidates[] = rtrim($laragonRoot, "\\/") . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'nodejs' . DIRECTORY_SEPARATOR . 'node.exe';
        foreach (glob(rtrim($laragonRoot, "\\/") . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'nodejs' . DIRECTORY_SEPARATOR . 'node-v*' . DIRECTORY_SEPARATOR . 'node.exe') ?: [] as $p) {
            $candidates[] = $p;
        }

        foreach ($candidates as $path) {
            if ($path && is_file($path)) {
                return $path;
            }
        }

        // Fall back to PATH lookup (may fail under Apache service account).
        return $configured ?: 'node';
    }

    private function isValidEvmAddress(?string $address): bool
    {
        if (!$address) {
            return false;
        }
        return (bool) preg_match('/^0x[a-fA-F0-9]{40}$/', $address);
    }

    /**
     * Normalize/validate an EVM private key for ethers (expects 0x + 64 hex chars).
     * Returns normalized key or throws.
     */
    private function normalizeEvmPrivateKey(?string $key): string
    {
        $key = trim((string) $key);

        if ($key === '' || str_contains($key, 'YOUR_PRIVATE_KEY_HERE')) {
            throw new Exception('BLOCKCHAIN_ADMIN_PRIVATE_KEY is not set to a real private key.');
        }

        if (preg_match('/^[a-fA-F0-9]{64}$/', $key)) {
            return '0x' . $key;
        }

        if (preg_match('/^0x[a-fA-F0-9]{64}$/', $key)) {
            return $key;
        }

        throw new Exception('Invalid EVM private key format. Expected 64 hex chars (with or without 0x).');
    }

    /**
     * Generate a new EVM wallet (address + private key) using node+ethers.
     *
     * @return array{address: string, privateKey: string}
     */
    public function generateEvmWallet(): array
    {
        $payload = $this->runNodeScript(base_path('scripts/blockchain/generateWallet.mjs'), []);

        $address = $payload['address'] ?? null;
        $privateKey = $payload['privateKey'] ?? null;

        if (!is_string($address) || !$this->isValidEvmAddress($address)) {
            throw new Exception('Wallet generator did not return a valid address.');
        }

        $privateKey = $this->normalizeEvmPrivateKey((string) $privateKey);

        return [
            'address' => $address,
            'privateKey' => $privateKey,
        ];
    }

    /**
     * Get the admin private key for signing transactions.
     * All blockchain transactions (bids, projects, etc.) are signed with the admin key.
     *
     * @return string Normalized admin private key (0x... format)
     * @throws Exception
     */
    public function getAdminPrivateKey(): string
    {
        $rawPrivateKey = (string) config('blockchain.admin.private_key');
        if (trim($rawPrivateKey) === '') {
            $rawPrivateKey = (string) env('BLOCKCHAIN_ADMIN_PRIVATE_KEY', '');
        }
        
        if (trim($rawPrivateKey) === '' || str_contains($rawPrivateKey, 'YOUR_PRIVATE_KEY_HERE')) {
            throw new Exception('BLOCKCHAIN_ADMIN_PRIVATE_KEY is not configured.');
        }
        
        return $this->normalizeEvmPrivateKey($rawPrivateKey);
    }

    /**
     * Get the current blockchain timestamp (block timestamp).
     *
     * @return int Unix timestamp in seconds
     * @throws Exception
     */
    public function getBlockchainTimestamp(): int
    {
        try {
            if (!$this->isConnected) {
                throw new Exception('Blockchain is disabled or not configured.');
            }

            $rpcUrl = $this->getRpcUrl();
            if (!$rpcUrl) {
                throw new Exception('BLOCKCHAIN_RPC_URL is not configured.');
            }

            $payload = $this->runNodeScript(base_path('scripts/blockchain/getBlockchainTimestamp.mjs'), [
                '--rpcUrl', $rpcUrl,
            ]);

            $timestamp = $payload['timestamp'] ?? null;
            if ($timestamp === null || !is_numeric($timestamp)) {
                throw new Exception('Blockchain script did not return a valid timestamp.');
            }

            return (int) $timestamp;
        } catch (Exception $e) {
            Log::error('BlockchainService::getBlockchainTimestamp failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw new Exception('Failed to get blockchain timestamp: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Fetch blockchain time and compare with server time.
     *
     * This method calls a Node.js script to fetch the latest block timestamp from the configured RPC
     * (e.g., Polygon Amoy). It returns both timestamps and the drift, so callers can:
     * - warn / block when drift is too high
     * - compute deadlines relative to chain time to avoid "deadline too soon" reverts
     *
     * @param int $thresholdSeconds Drift threshold for warning (default: 60 seconds)
     * @return array{blockchain_timestamp:int, server_timestamp:int, drift_seconds:int, block_number:int|null}
     * @throws Exception
     */
    public function syncAndGetBlockchainTime(int $thresholdSeconds = 60): array
    {
        if (!$this->isConnected) {
            throw new Exception('Blockchain is disabled or not configured.');
        }

        $serverTime = time();
        $blockchainTime = null;
        $blockNumber = null;

        try {
            $rpcUrl = $this->getRpcUrl();
            if (!$rpcUrl) {
                throw new Exception('BLOCKCHAIN_RPC_URL is not configured.');
            }

            $payload = $this->runNodeScript(base_path('scripts/blockchain/getBlockchainTimestamp.mjs'), [
                '--rpcUrl', $rpcUrl,
            ]);

            $timestamp = $payload['timestamp'] ?? null;
            if ($timestamp === null || !is_numeric($timestamp)) {
                throw new Exception('Blockchain script did not return a valid timestamp.');
            }

            $blockNumber = $payload['blockNumber'] ?? null;
            $blockNumber = is_numeric($blockNumber) ? (int) $blockNumber : null;

            $blockchainTime = (int) $timestamp;
        } catch (\Throwable $e) {
            // If RPC is temporarily failing, fall back to cached drift (best-effort) instead of crashing.
            $driftSignedCached = $this->getTimeDriftSecondsSigned();
            if ($driftSignedCached !== 0) {
                $blockchainTime = (int) ($serverTime - $driftSignedCached);
                Log::warning('BlockchainService::syncAndGetBlockchainTime using cached drift due to RPC error', [
                    'error' => $e->getMessage(),
                    'server_timestamp' => $serverTime,
                    'drift_seconds_signed_cached' => $driftSignedCached,
                ]);
            } else {
                throw $e;
            }
        }

        $blockchainTime = (int) $blockchainTime;
        $driftSigned = (int) ($serverTime - $blockchainTime); // server - chain
        $driftAbs = abs($driftSigned);

        // Store drift (even if derived via cached fallback) so callers can use adjusted time.
        $this->storeTimeDriftSecondsSigned($driftSigned);

        if ($driftAbs > $thresholdSeconds) {
            Log::warning('Blockchain time synchronization drift detected', [
                'blockchain_timestamp' => $blockchainTime,
                'server_timestamp' => $serverTime,
                'drift_seconds' => $driftAbs,
                'drift_seconds_signed' => $driftSigned,
                'threshold_seconds' => $thresholdSeconds,
                'block_number' => $blockNumber,
            ]);
        }

        return [
            'blockchain_timestamp' => $blockchainTime,
            'server_timestamp' => $serverTime,
            'drift_seconds' => (int) $driftAbs,
            'drift_seconds_signed' => (int) $driftSigned,
            'block_number' => $blockNumber,
        ];
    }

    /**
     * Validate time synchronization between Laravel server and blockchain.
     * Logs a warning if drift exceeds threshold (default 60 seconds).
     *
     * @param int $thresholdSeconds Maximum allowed drift in seconds (default: 60)
     * @return bool True if synchronized, false if drift exceeds threshold
     * @throws Exception
     */
    public function validateTimeSynchronization(int $thresholdSeconds = 60): bool
    {
        try {
            $sync = $this->syncAndGetBlockchainTime($thresholdSeconds);
            return ((int) ($sync['drift_seconds'] ?? 0)) <= $thresholdSeconds;
        } catch (Exception $e) {
            Log::error('BlockchainService::validateTimeSynchronization failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            // Don't throw - allow operation to continue but log the issue
            return false;
        }
    }
}

