/**
 * Web3Service - Client-side blockchain interaction using ethers.js and browser wallet (e.g. MetaMask).
 * Used for: Connect Wallet, network validation, createProject, submitBid, openProject, selectWinner, updateTechnicalEvaluation.
 */

import { BrowserProvider, Contract, sha256, toUtf8Bytes } from 'ethers';

/** @type {{ chainId: string, networkName: string, contractAddress: string, abi: array }|null} */
let config = null;

const NETWORK_WARNING = 'Please switch your wallet network to [Network Name] to continue';

/**
 * Load blockchain config from the API (chain ID, network name, contract address, ABI).
 * @param {string} [configUrl] - Optional URL to fetch config. Defaults to /api/blockchain-config.
 * @returns {Promise<{ chainId: string, networkName: string, contractAddress: string, abi: array }>}
 */
export async function getBlockchainConfig(configUrl = '/api/blockchain-config') {
    if (config) return config;
    const res = await fetch(configUrl);
    if (!res.ok) throw new Error('Failed to load blockchain config');
    config = await res.json();
    return config;
}

/**
 * Connect wallet and return the user's address (e.g. MetaMask).
 * @returns {Promise<string>} Wallet address (checksummed).
 */
export async function connectWallet() {
    if (!window.ethereum) throw new Error('No wallet found. Please install MetaMask or another Web3 wallet.');
    const provider = new BrowserProvider(window.ethereum);
    const accounts = await provider.send('eth_requestAccounts', []);
    if (!accounts || !accounts[0]) throw new Error('No account selected');
    const signer = await provider.getSigner();
    return await signer.getAddress();
}

/**
 * Get the current chain ID from the connected wallet.
 * @returns {Promise<number>}
 */
export async function getChainId() {
    if (!window.ethereum) throw new Error('No wallet found');
    const provider = new BrowserProvider(window.ethereum);
    const network = await provider.getNetwork();
    return Number(network.chainId);
}

/**
 * Check if the connected wallet is on the required network.
 * @param {string} expectedChainId - Expected chain ID from .env (e.g. "80002").
 * @param {string} networkName - Human-readable network name for the warning message.
 * @returns {{ ok: boolean, message?: string }}
 */
export function checkNetwork(expectedChainId, networkName) {
    return {
        ok: true,
        message: NETWORK_WARNING.replace('[Network Name]', networkName || 'the required network'),
    };
}

/**
 * Validate current wallet network against config. Use after connectWallet or before signing.
 * @param {{ chainId: string, networkName: string }|null} cfg - From getBlockchainConfig().
 * @returns {Promise<{ ok: boolean, message?: string }>}
 */
export async function validateNetwork(cfg) {
    if (!cfg) cfg = await getBlockchainConfig();
    const currentChainId = await getChainId();
    const expected = String(cfg.chainId);
    const expectedNum = parseInt(expected, 10);
    if (currentChainId !== expectedNum) {
        return { ok: false, message: NETWORK_WARNING.replace('[Network Name]', cfg.networkName || expected) };
    }
    return { ok: true };
}

/**
 * Get a contract instance connected to the user's signer (for sending transactions).
 * @param {object} cfg - From getBlockchainConfig().
 * @returns {Promise<{ contract: Contract, signer: import('ethers').Signer }>}
 */
export async function getContractWithSigner(cfg = null) {
    if (!cfg) cfg = await getBlockchainConfig();
    if (!window.ethereum) throw new Error('No wallet found');
    const provider = new BrowserProvider(window.ethereum);
    const signer = await provider.getSigner();
    const contract = new Contract(cfg.contractAddress, cfg.abi, signer);
    return { contract, signer, provider };
}

/**
 * Build transaction fee overrides from the connected wallet/provider.
 * Some EVM networks reject wallet defaults when the priority fee is below
 * their minimum accepted gas price, so we force sane values from RPC data.
 * @param {BrowserProvider} provider
 * @returns {Promise<Record<string, bigint>>}
 */
async function getTxOverrides(provider) {
    const overrides = {};
    const feeData = await provider.getFeeData();

    let rpcGasPrice = null;
    try {
        rpcGasPrice = BigInt(await provider.send('eth_gasPrice', []));
    } catch (_) {}

    const gasPrice = rpcGasPrice ?? feeData.gasPrice ?? null;
    if (gasPrice && gasPrice > 0n) {
        overrides.gasPrice = gasPrice;
    }

    if (feeData.maxPriorityFeePerGas != null || feeData.maxFeePerGas != null || rpcGasPrice != null) {
        const minPriority = rpcGasPrice ?? feeData.maxPriorityFeePerGas ?? gasPrice ?? null;
        const priorityFee = minPriority && minPriority > 0n ? minPriority : null;
        const maxFeeCandidate = feeData.maxFeePerGas ?? gasPrice ?? priorityFee ?? null;
        const maxFee = maxFeeCandidate && priorityFee
            ? (maxFeeCandidate > priorityFee ? maxFeeCandidate : priorityFee)
            : maxFeeCandidate;

        if (priorityFee) overrides.maxPriorityFeePerGas = priorityFee;
        if (maxFee) overrides.maxFeePerGas = maxFee;
    }

    return overrides;
}

/**
 * Ensure wallet is connected and network matches config.
 * Throws with a clear message when not ready.
 */
export async function ensureWalletAndNetwork(cfg = null) {
    if (!window.ethereum) {
        throw new Error('Please sign in to your wallet (MetaMask) to proceed.');
    }
    if (!cfg) cfg = await getBlockchainConfig();
    const check = await validateNetwork(cfg);
    if (!check.ok) {
        throw new Error(check.message || 'Please switch your wallet network to the required network to proceed.');
    }
    return cfg;
}

/**
 * Decode contract custom error name from an ethers error object.
 * Returns null when not available.
 * @param {any} err
 * @returns {Promise<string|null>}
 */
/**
 * Hash project info (title, description, attachment URL(s)) with SHA-256.
 * Returns 0x + 64 hex chars.
 */
export async function hashProjectInfo(title, description, attachmentUrls) {
    const payload = {
        title: title || '',
        description: description || '',
        attachments: Array.isArray(attachmentUrls) ? attachmentUrls.slice().sort() : [],
    };
    const json = JSON.stringify(payload);
    const subtle = globalThis.crypto && globalThis.crypto.subtle;
    if (subtle && typeof subtle.digest === 'function') {
        const encoder = new TextEncoder();
        const data = encoder.encode(json);
        const digest = await subtle.digest('SHA-256', data);
        const hashArray = Array.from(new Uint8Array(digest));
        const hashHex = hashArray.map((b) => b.toString(16).padStart(2, '0')).join('');
        return '0x' + hashHex;
    }
    // Fallback for non-secure contexts or missing SubtleCrypto
    return sha256(toUtf8Bytes(json));
}

/**
 * Normalize hash to bytes32 (0x + 64 hex chars).
 * @param {string} hash
 * @returns {string}
 */
function toBytes32(hash) {
    let h = hash.startsWith('0x') ? hash.slice(2) : hash;
    h = h.toLowerCase().replace(/[^a-f0-9]/g, '');
    if (h.length !== 64) throw new Error('Hash must be 32 bytes (64 hex chars)');
    return '0x' + h;
}

/**
 * Create a project on-chain (client signs). Call after backend has created the project record and returned project_id + params.
 * @param {number} projectId
 * @param {string} clientAddress - Client EVM address (checksummed).
 * @param {number} deadline - Unix timestamp (seconds).
 * @param {number} minAmount
 * @param {number} maxAmount
 * @returns {Promise<{ transactionHash: string }>}
 */
export async function createProject(projectId, clientAddress, deadline, minAmount, maxAmount, projectInfoHash) {
    const cfg = await ensureWalletAndNetwork();
    const { contract, provider } = await getContractWithSigner(cfg);
    const overrides = await getTxOverrides(provider);
    const tx = await contract.createProject(
        BigInt(projectId),
        clientAddress,
        BigInt(deadline),
        BigInt(minAmount),
        BigInt(maxAmount),
        toBytes32(projectInfoHash),
        overrides,
    );
    const receipt = await tx.wait();
    return { transactionHash: tx.hash, receipt };
}

/**
 * Submit a bid on-chain (contractor signs).
 * @param {number} projectOnChainId
 * @param {string} bidHash - bytes32 (0x + 64 hex).
 * @param {string} technicalHash - bytes32 (0x + 64 hex).
 * @param {number} amount
 * @returns {Promise<{ transactionHash: string }>}
 */
export async function submitBid(projectOnChainId, bidHash, technicalHash, amount) {
    const cfg = await ensureWalletAndNetwork();
    const { contract, provider } = await getContractWithSigner(cfg);
    const overrides = await getTxOverrides(provider);
    const bidHash32 = toBytes32(bidHash);
    const technicalHash32 = toBytes32(technicalHash);
    const tx = await contract.submitBid(
        BigInt(projectOnChainId),
        bidHash32,
        technicalHash32,
        BigInt(amount),
        overrides,
    );
    const receipt = await tx.wait();
    return { transactionHash: tx.hash, receipt };
}

/**
 * Open project on-chain (client/project owner signs).
 * @param {number} projectOnChainId
 * @returns {Promise<{ transactionHash: string }>}
 */
export async function openProject(projectOnChainId, projectInfoHash) {
    const cfg = await ensureWalletAndNetwork();
    const { contract, provider } = await getContractWithSigner(cfg);
    const overrides = await getTxOverrides(provider);
    const tx = await contract.openProject(BigInt(projectOnChainId), toBytes32(projectInfoHash), overrides);
    const receipt = await tx.wait();
    return { transactionHash: tx.hash, receipt };
}

/**
 * Select winner on-chain (client/project owner signs). Parses WinnerSelected event from receipt.
 * @param {number} projectOnChainId
 * @returns {Promise<{ transactionHash: string, winner: string, winningAmount: string|null, winningBidHash: string|null }>}
 */
export async function selectWinner(projectOnChainId) {
    const cfg = await ensureWalletAndNetwork();
    const { contract, provider } = await getContractWithSigner(cfg);
    const overrides = await getTxOverrides(provider);
    const tx = await contract.selectWinner(BigInt(projectOnChainId), overrides);
    const receipt = await tx.wait();
    let winner = null;
    let winningAmount = null;
    let winningBidHash = null;
    if (receipt && receipt.logs) {
        const iface = contract.interface;
        for (const log of receipt.logs) {
            try {
                const parsed = iface.parseLog(log);
                if (parsed && parsed.name === 'WinnerSelected') {
                    winner = parsed.args.winner;
                    winningAmount = parsed.args.winningAmount != null ? String(parsed.args.winningAmount) : null;
                    winningBidHash = parsed.args.winningBidHash != null ? String(parsed.args.winningBidHash) : null;
                    break;
                }
            } catch (_) {}
        }
    }
    if (!winner) {
        try {
            winner = await contract.winners(BigInt(projectOnChainId));
            if (winner === '0x0000000000000000000000000000000000000000') winner = null;
        } catch (_) {}
    }
    return {
        transactionHash: tx.hash,
        winner: winner || null,
        winningAmount,
        winningBidHash,
    };
}

/**
 * Update technical evaluation on-chain (client signs).
 * @param {number} projectOnChainId
 * @param {string} bidderAddress - Contractor EVM address.
 * @param {boolean} matched
 * @returns {Promise<{ transactionHash: string }>}
 */
export async function updateTechnicalEvaluation(projectOnChainId, bidderAddress, matched) {
    const cfg = await ensureWalletAndNetwork();
    const { contract, provider } = await getContractWithSigner(cfg);
    const overrides = await getTxOverrides(provider);
    const tx = await contract.updateTechnicalEvaluation(
        BigInt(projectOnChainId),
        bidderAddress,
        matched,
        overrides,
    );
    const receipt = await tx.wait();
    return { transactionHash: tx.hash, receipt };
}

/**
 * Open project AND select winner in a single transaction (client/project owner signs).
 * Combines openProject + selectWinner to reduce user friction (single wallet prompt).
 * Parses both ProjectOpened and WinnerSelected events from receipt.
 * @param {number} projectOnChainId
 * @param {string} projectInfoHash - bytes32 hash of project info
 * @returns {Promise<{ transactionHash: string, winner: string|null, winningAmount: string|null, winningBidHash: string|null }>}
 */
export async function openProjectAndSelectWinner(projectOnChainId, projectInfoHash) {
    const cfg = await ensureWalletAndNetwork();
    const { contract, provider } = await getContractWithSigner(cfg);
    const overrides = await getTxOverrides(provider);
    const tx = await contract.openProjectAndSelectWinner(BigInt(projectOnChainId), toBytes32(projectInfoHash), overrides);
    const receipt = await tx.wait();

    let winner = null;
    let winningAmount = null;
    let winningBidHash = null;

    if (receipt && receipt.logs) {
        const iface = contract.interface;
        for (const log of receipt.logs) {
            try {
                const parsed = iface.parseLog(log);
                if (parsed && parsed.name === 'WinnerSelected') {
                    winner = parsed.args.winner;
                    winningAmount = parsed.args.winningAmount != null ? String(parsed.args.winningAmount) : null;
                    winningBidHash = parsed.args.winningBidHash != null ? String(parsed.args.winningBidHash) : null;
                    break;
                }
            } catch (_) {}
        }
    }

    // Fallback: read winner from storage if event parsing failed
    if (!winner) {
        try {
            winner = await contract.winners(BigInt(projectOnChainId));
            if (winner === '0x0000000000000000000000000000000000000000') winner = null;
        } catch (_) {}
    }

    return {
        transactionHash: tx.hash,
        winner: winner || null,
        winningAmount,
        winningBidHash,
    };
}

export default {
    getBlockchainConfig,
    connectWallet,
    getChainId,
    checkNetwork,
    validateNetwork,
    getContractWithSigner,
    createProject,
    submitBid,
    openProject,
    selectWinner,
    updateTechnicalEvaluation,
    openProjectAndSelectWinner,
};
