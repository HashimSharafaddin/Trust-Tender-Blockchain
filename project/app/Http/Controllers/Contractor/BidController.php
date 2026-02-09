<?php

namespace App\Http\Controllers\Contractor;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Bid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use App\Services\CryptoService;
use App\Services\BlockchainService;

class BidController extends Controller{


    public function create($projectId){
        $contractor = Auth::guard('contractor')->user();
        $project = Project::findOrFail($projectId);

        // Check if contractor has already bid on this project
        $hasBid = Bid::where('project_id', $project->id)
            ->where('contractor_id', $contractor->id)
            ->exists();

        if ($hasBid) {
            return redirect()->route('contractor.projects.show', $project->id)
                ->with('error', translate('you_already_submitted_bid'));
        }

        // Check if project is active and deadline hasn't passed
        $now = Carbon::now();
        $isActive = $project->status == 1 && ($project->deadline === null || $project->deadline > $now);

        if (!$isActive) {
            return redirect()->route('contractor.projects.show', $project->id)
                ->with('error', translate('project_not_available_for_bidding'));
        }

        // Get condition fields from project
        $conditionFields = [];
        if ($project->condition_fields) {
            $conditionFields = json_decode($project->condition_fields, true);
            if (!is_array($conditionFields)) {
                $conditionFields = [];
            }
        }

        // Get all conditions from ConfigHelper
        $allConditions = \App\Helpers\ConfigHelper::getConditions();
        $conditionsMap = [];
        foreach ($allConditions as $condition) {
            $conditionsMap[$condition['name']] = $condition;
        }

        // Build conditions array for the view (only conditions that were added to the project)
        $projectConditions = [];
        foreach ($conditionFields as $conditionName) {
            if (isset($conditionsMap[$conditionName])) {
                $condition = $conditionsMap[$conditionName];
                // Add translated names and hints
                $condition['display_name'] = translate($condition['name']);
                $condition['display_hint'] = translate($condition['name'] . '_hint');
                if ($condition['options']) {
                    foreach ($condition['options'] as &$option) {
                        $option['display_name'] = translate($option['name']);
                    }
                }
                // Initialize empty values for contractor to fill
                $condition['value'] = $condition['field_type'] === 'dropdown_multi_select' ? [] : '';
                $condition['description'] = '';
                $condition['multiSelectOpen'] = false;
                $projectConditions[] = $condition;
            }
        }

        // Check if client has public key (for file encryption)
        $clientHasPublicKey = !empty(optional($project->client)->public_key);

        return view('contractor-views.pages.bids.create', [
            'title' => translate('create_bid'),
            'project' => $project,
            'conditions' => $projectConditions,
            'clientHasPublicKey' => $clientHasPublicKey
        ]);
    }

    private const BID_TEMP_CACHE_PREFIX = 'bid_temp_';
    private const BID_TEMP_CACHE_TTL = 3600; // 1 hour

    /**
     * Store a newly created bid in storage.
     * When blockchain is enabled: first call (no transaction_hash) = prepare (return hashes + temp_key, no DB write).
     * Second call (with transaction_hash + temp_key) = verify tx on chain, then create bid in DB.
     */
    public function store(Request $request){
        $contractor = Auth::guard('contractor')->user();
        $blockchainEnabled = (bool) config('blockchain.enabled', false);

        $rules = [
            'project_id' => 'required|exists:projects,id',
            'details' => 'required|string|min:10',
            'amount' => $blockchainEnabled ? 'required|numeric|gt:0' : 'nullable|numeric|gt:0',
            'conditions' => 'required|json',
            'bid_file' => 'nullable|file|mimes:pdf,doc,docx|max:10240', // 10MB max
        ];
        if ($blockchainEnabled && $request->filled('transaction_hash')) {
            $rules['transaction_hash'] = 'required|string|max:255|regex:/^0x[a-fA-F0-9]{64}$/';
            $rules['temp_key'] = 'required|string|max:64';
        }
        $validated = $request->validate($rules);

        $project = Project::findOrFail($validated['project_id']);

        // Validate amount is within project's allowed range (for blockchain, amount must be an integer)
        if ($blockchainEnabled && isset($validated['amount'])) {
            $amount = (int) round((float) $validated['amount']);
            $minAmount = $project->min_amount ? (int) $project->min_amount : null;
            $maxAmount = $project->max_amount ? (int) $project->max_amount : null;

            if ($minAmount !== null && $amount < $minAmount) {
                $msg = translate('amount_below_minimum') . ' (' . number_format($minAmount) . ')';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $msg, 'errors' => ['amount' => [$msg]]], 422);
                }
                return redirect()->back()->withErrors(['amount' => $msg])->withInput();
            }
            if ($maxAmount !== null && $amount > $maxAmount) {
                $msg = translate('amount_above_maximum') . ' (' . number_format($maxAmount) . ')';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $msg, 'errors' => ['amount' => [$msg]]], 422);
                }
                return redirect()->back()->withErrors(['amount' => $msg])->withInput();
            }
        }

        // CONFIRM flow: transaction_hash + temp_key present -> verify tx on chain, then create bid in DB only after confirmation
        if ($blockchainEnabled && !empty($validated['transaction_hash']) && !empty($validated['temp_key'])) {
            $result = $this->confirmBidAfterTxVerified($request, $contractor, $project, $validated);
            if ($result !== null) {
                return $result;
            }
        }

        // Before any bid is saved/submitted, compare server time with blockchain time.
        if ($blockchainEnabled) {
            try {
                $blockchain = app(BlockchainService::class);
                $blockchain->syncAndGetBlockchainTime();
            } catch (\Throwable $e) {
                $msg = translate('error_occurred');
                $errors = ['blockchain_time' => [$e->getMessage()]];
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $msg, 'errors' => $errors], 422);
                }
                return redirect()->back()->withErrors($errors)->withInput();
            }
        }

        // Decode and validate conditions
        $conditions = json_decode($validated['conditions'], true);

        if (!is_array($conditions)) {
            return redirect()->back()->withErrors(['conditions' => translate('invalid_conditions_format')]);
        }

        // Get project condition_fields to validate that all required conditions are provided
        $projectConditionFields = [];
        if ($project->condition_fields) {
            $projectConditionFields = json_decode($project->condition_fields, true);
            if (!is_array($projectConditionFields)) {
                $projectConditionFields = [];
            }
        }

        // Validate that all project conditions are provided
        if (count($conditions) !== count($projectConditionFields)) {
            return redirect()->back()->withErrors(['conditions' => translate('all_condition_fields_required')]);
        }

        $conditionNames = array_column($conditions, 'name');
        $projectConditionNames = $projectConditionFields;
        sort($conditionNames);
        sort($projectConditionNames);

        if ($conditionNames !== $projectConditionNames) {
            return redirect()->back()->withErrors(['conditions' => translate('all_condition_fields_required')]);
        }

        // Validate all condition fields are filled
        foreach ($conditions as $condition) {
            if (!isset($condition['description']) || trim($condition['description']) === '') {
                return redirect()->back()->withErrors(['conditions' => translate('all_condition_fields_required')]);
            }
            if (!isset($condition['value']) || (is_array($condition['value']) && empty($condition['value'])) || (!is_array($condition['value']) && trim($condition['value']) === '')) {
                return redirect()->back()->withErrors(['conditions' => translate('all_condition_fields_required')]);
            }
        }

        // Check if contractor has already bid on this project
        $hasBid = Bid::where('project_id', $project->id)
            ->where('contractor_id', $contractor->id)
            ->exists();

        if ($hasBid) {
            return redirect()->back()->withErrors(['error' => translate('you_already_submitted_bid')]);
        }

        // Check if project is active and deadline hasn't passed
        $now = Carbon::now();
        $isActive = $project->status == 1 && ($project->deadline === null || $project->deadline > $now);

        // If blockchain is enabled, use adjusted blockchain time (with a small buffer) for "tender still open" checks.
        if ($blockchainEnabled && $project->deadline) {
            $timeBufferSeconds = 30;
            $blockchain = app(BlockchainService::class);
            $chainNow = $blockchain->getAdjustedBlockchainTime();
            $driftSigned = $blockchain->getTimeDriftSecondsSigned(); // server - chain

            $deadlineTsLocal = Carbon::parse($project->deadline)->timestamp;
            $deadlineTsOnChain = (int) ($deadlineTsLocal - $driftSigned);

            // Treat the tender as "closed" slightly earlier to avoid borderline reverts due to block timestamp latency.
            if (($chainNow + $timeBufferSeconds) >= $deadlineTsOnChain) {
                $isActive = false;
            }
        }

        if (!$isActive) {
            return redirect()->back()->withErrors(['error' => translate('project_not_available_for_bidding')]);
        }

        $encryptedFilePath = null;
        $fileExtension = null;
        $encryptionIv = null;
        $encryptedKey = null;
        $bidHash = null;
        $tmpPath = null;

        $conditionsForHash = $conditions;
        ksort($conditionsForHash);
        $technicalHash = hash('sha256', json_encode($conditionsForHash));

        // PREPARE flow (blockchain enabled, no transaction_hash): validate, store file in temp, return hashes + temp_key. Do NOT create bid in DB.
        if ($blockchainEnabled && empty($validated['transaction_hash']) && !empty($project->on_chain_id)) {
            if (!$request->hasFile('bid_file') || !$request->file('bid_file')->isValid()) {
                $msg = 'Bid file is required for blockchain submission. Please upload a bid file.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $msg, 'errors' => ['bid_file' => [$msg]]], 422);
                }
                return redirect()->back()->withErrors(['bid_file' => $msg])->withInput();
            }
            $tempKey = \Illuminate\Support\Str::random(32);
            try {
                $file = $request->file('bid_file');
                $tmpPath = method_exists($file, 'getPathname') ? $file->getPathname() : null;
                if (!$tmpPath || !is_file($tmpPath)) {
                    throw new \Exception(translate('file_upload_failed'));
                }
                $fileContents = @file_get_contents($tmpPath);
                if ($fileContents === false) {
                    throw new \Exception(translate('file_upload_failed'));
                }
                $clientPublicKey = optional($project->client)->public_key;
                if (!$clientPublicKey) {
                    throw new \Exception(translate('client_public_key_missing') . '. ' . translate('please_submit_bid_without_file_or_contact_client'));
                }
                $cryptoService = app(CryptoService::class);
                $encryptedPayload = $cryptoService->encryptData($fileContents, $clientPublicKey);
                $encryptedContentRaw = base64_decode($encryptedPayload['encrypted_content'], true);
                if ($encryptedContentRaw === false) {
                    throw new \Exception(translate('file_upload_failed'));
                }
                $encryptedKey = $encryptedPayload['encrypted_key'];
                $encryptionIv = $encryptedPayload['iv'];
                $bidHash = $cryptoService->hashData($encryptedContentRaw);
                $tempDir = 'bids/temp';
                if (!Storage::disk('local')->exists($tempDir)) {
                    Storage::disk('local')->makeDirectory($tempDir);
                }
                $tempPath = $tempDir . '/' . $tempKey . '.bin';
                Storage::disk('local')->put($tempPath, $encryptedContentRaw);
                $onChainHash = '0x' . str_pad(ltrim($bidHash, '0x'), 64, '0', STR_PAD_LEFT);
                $technicalHash32 = '0x' . str_pad(ltrim($technicalHash, '0x'), 64, '0', STR_PAD_LEFT);
                Cache::store('file')->put(self::BID_TEMP_CACHE_PREFIX . $tempKey, [
                    'temp_path' => $tempPath,
                    'file_extension' => $file->getClientOriginalExtension() ?: 'bin',
                    'encrypted_key' => $encryptedKey,
                    'encryption_iv' => $encryptionIv,
                    'bid_hash' => $bidHash,
                    'project_id' => $project->id,
                    'contractor_id' => $contractor->id,
                ], self::BID_TEMP_CACHE_TTL);
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => true,
                        'needs_blockchain_signature' => true,
                        'project_on_chain_id' => (int) $project->on_chain_id,
                        'bid_hash' => $onChainHash,
                        'technical_hash' => $technicalHash32,
                        'amount' => (int) round((float) $validated['amount']),
                        'temp_key' => $tempKey,
                        'redirect' => route('contractor.projects.show', $project->id),
                    ]);
                }
            } catch (\Exception $e) {
                if (isset($tempPath) && Storage::disk('local')->exists($tempPath)) {
                    Storage::disk('local')->delete($tempPath);
                }
                Log::error('Bid prepare failed: ' . $e->getMessage(), ['project_id' => $project->id, 'contractor_id' => $contractor->id]);
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => translate('error_occurred'), 'errors' => ['error' => [$e->getMessage()]]], 422);
                }
                return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
            } finally {
                if ($tmpPath && is_file($tmpPath)) {
                    @unlink($tmpPath);
                }
            }
        }

        // Non-blockchain or blockchain confirm already handled above: create bid in DB (blockchain disabled only)
        DB::beginTransaction();
        try {
            if ($request->hasFile('bid_file') && $request->file('bid_file')->isValid()) {
                $file = $request->file('bid_file');
                $originalName = $file->getClientOriginalName();
                $extension = $file->getClientOriginalExtension();
                $tmpPath = method_exists($file, 'getPathname') ? $file->getPathname() : null;
                if (!$tmpPath || !is_file($tmpPath)) {
                    throw new \Exception(translate('file_upload_failed'));
                }
                $fileContents = @file_get_contents($tmpPath);
                if ($fileContents === false) {
                    throw new \Exception(translate('file_upload_failed'));
                }
                $clientPublicKey = optional($project->client)->public_key;
                if (!$clientPublicKey) {
                    throw new \Exception(
                        translate('client_public_key_missing') . '. ' .
                        translate('cannot_upload_file_without_client_public_key') . '. ' .
                        translate('please_submit_bid_without_file_or_contact_client')
                    );
                }
                $cryptoService = app(CryptoService::class);
                $encryptedPayload = $cryptoService->encryptData($fileContents, $clientPublicKey);
                $encryptedContentRaw = base64_decode($encryptedPayload['encrypted_content'], true);
                if ($encryptedContentRaw === false) {
                    throw new \Exception(translate('file_upload_failed'));
                }
                $encryptedKey = $encryptedPayload['encrypted_key'];
                $encryptionIv = $encryptedPayload['iv'];
                $bidHash = $cryptoService->hashData($encryptedContentRaw);
                $directory = 'bids/' . $project->id;
                if (!Storage::disk('public')->exists($directory)) {
                    Storage::disk('public')->makeDirectory($directory);
                }
                $safeBase = $originalName ? preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo($originalName, PATHINFO_FILENAME)) : 'bid';
                $safeExt = $extension ?: ($file->guessExtension() ?? 'file');
                $fileExtension = $safeExt;
                $filename = 'encrypted_bid_' . $project->id . '_' . $contractor->id . '_' . time() . '_' . uniqid() . '_' . $safeBase . '.bin';
                $encryptedFilePath = trim($directory, '/') . '/' . $filename;
                $stored = Storage::disk('public')->put($encryptedFilePath, $encryptedContentRaw);
                if (!$stored) {
                    throw new \Exception(translate('file_upload_failed'));
                }
            }

            $bidCode = 'BID-' . strtoupper(uniqid());
            $onChainHash = null;
            if ($blockchainEnabled && !empty($project->on_chain_id) && !empty($bidHash)) {
                $onChainHash = '0x' . str_pad(ltrim($bidHash, '0x'), 64, '0', STR_PAD_LEFT);
            }

            $bid = Bid::create([
                'project_id' => $project->id,
                'contractor_id' => $contractor->id,
                'details' => $validated['details'],
                'amount' => null, // Amount is stored only on blockchain, not in DB during bid creation
                'conditions' => json_encode($conditions),
                'technical_hash' => $technicalHash,
                'on_chain_hash' => $onChainHash,
                'transaction_hash' => null,
                'chain_block_number' => null,
                'encrypted_file_path' => $encryptedFilePath,
                'file_extension' => $fileExtension,
                'bid_code' => $bidCode,
                'bid_hash' => $bidHash,
                'encrypted_key' => $encryptedKey,
                'encryption_iv' => $encryptionIv,
                'technical_status' => Bid::TECHNICAL_STATUS_PENDING,
                'status' => 0,
            ]);

            $data = [
                'title' => 'new_bid',
                'description' => 'new bid is presented',
                'client_id' => $project->client_id,
                'project_title' => $project->title,
                'company_name' => null,
                'type' => 'new_bid',
                'project_id' => $project->id,
                'contractor_id' => null,
            ];
            DB::table('notifications')->insert([
                'for_admin' => 0,
                'data' => json_encode($data),
                'client_id' => $project->client_id,
                'status' => 0,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            if (!empty($encryptedFilePath) && Storage::disk('public')->exists($encryptedFilePath)) {
                Storage::disk('public')->delete($encryptedFilePath);
            }
            Log::error('Bid submission failed: ' . $e->getMessage(), ['project_id' => $project->id, 'contractor_id' => $contractor->id]);
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => translate('error_occurred'), 'errors' => ['error' => [$e->getMessage()]]], 422);
            }
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        } finally {
            if (!empty($tmpPath) && is_file($tmpPath)) {
                @unlink($tmpPath);
            }
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => translate('bid_submitted_successfully'),
                'redirect' => route('contractor.projects.show', $project->id)
            ]);
        }
        return redirect()->route('contractor.projects.show', $project->id)
            ->with('success', translate('bid_submitted_successfully'));
    }

    /**
     * Confirm bid after tx verified on chain: load temp data, verify tx, create bid in DB, move file.
     * Returns response or null if not the confirm flow.
     */
    private function confirmBidAfterTxVerified(Request $request, $contractor, Project $project, array $validated)
    {
        $tempKey = $validated['temp_key'];
        $cacheKey = self::BID_TEMP_CACHE_PREFIX . $tempKey;
        $tempData = Cache::store('file')->get($cacheKey);
        if (!$tempData || !is_array($tempData) || (int) ($tempData['project_id'] ?? 0) !== (int) $project->id || (int) ($tempData['contractor_id'] ?? 0) !== (int) $contractor->id) {
            $msg = translate('error_occurred') . ': invalid or expired temp key. Please submit the bid again.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg, 'errors' => ['temp_key' => [$msg]]], 422);
            }
            return redirect()->back()->withErrors(['temp_key' => $msg])->withInput();
        }

        $blockchain = app(BlockchainService::class);
        $bidderEvm = $contractor->evm_address ? trim($contractor->evm_address) : null;
        $verify = $blockchain->verifyBidSubmissionTransaction(
            (int) $project->on_chain_id,
            $validated['transaction_hash'],
            $bidderEvm ?: null
        );
        if (empty($verify['success'])) {
            $msg = translate('error_occurred') . ': transaction could not be verified on chain.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg, 'errors' => ['transaction_hash' => [$msg]]], 422);
            }
            return redirect()->back()->withErrors(['transaction_hash' => $msg])->withInput();
        }

        $tempPath = $tempData['temp_path'];
        if (!Storage::disk('local')->exists($tempPath)) {
            Cache::store('file')->forget($cacheKey);
            $msg = translate('error_occurred') . ': temporary file expired. Please submit the bid again.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->back()->withErrors(['error' => $msg])->withInput();
        }

        $conditions = json_decode($validated['conditions'], true);
        $conditionsForHash = is_array($conditions) ? $conditions : [];
        ksort($conditionsForHash);
        $technicalHash = hash('sha256', json_encode($conditionsForHash));
        $encryptedContentRaw = Storage::disk('local')->get($tempPath);
        $directory = 'bids/' . $project->id;
        if (!Storage::disk('public')->exists($directory)) {
            Storage::disk('public')->makeDirectory($directory);
        }
        $filename = 'encrypted_bid_' . $project->id . '_' . $contractor->id . '_' . time() . '_' . uniqid() . '.bin';
        $encryptedFilePath = trim($directory, '/') . '/' . $filename;
        Storage::disk('public')->put($encryptedFilePath, $encryptedContentRaw);
        Storage::disk('local')->delete($tempPath);
        Cache::store('file')->forget($cacheKey);

        $bidCode = 'BID-' . strtoupper(uniqid());
        $onChainHash = '0x' . str_pad(ltrim($tempData['bid_hash'] ?? '', '0x'), 64, '0', STR_PAD_LEFT);

        DB::beginTransaction();
        try {
        Bid::create([
            'project_id' => $project->id,
            'contractor_id' => $contractor->id,
            'details' => $validated['details'],
            'amount' => null, // Amount is stored only on blockchain, not in DB during bid creation
            'conditions' => $validated['conditions'],
            'technical_hash' => $technicalHash,
            'on_chain_hash' => $onChainHash,
            'transaction_hash' => $validated['transaction_hash'],
            'chain_block_number' => $verify['blockNumber'] ?? null,
            'encrypted_file_path' => $encryptedFilePath,
            'file_extension' => $tempData['file_extension'] ?? 'bin',
            'bid_code' => $bidCode,
            'bid_hash' => $tempData['bid_hash'] ?? null,
            'encrypted_key' => $tempData['encrypted_key'] ?? null,
            'encryption_iv' => $tempData['encryption_iv'] ?? null,
            'technical_status' => Bid::TECHNICAL_STATUS_PENDING,
            'status' => 0,
        ]);

        $data = [
            'title' => 'new_bid',
            'description' => 'new bid is presented',
            'client_id' => $project->client_id,
            'project_title' => $project->title,
            'company_name' => $contractor->company_name,
            'type' => 'new_bid',
            'project_id' => $project->id,
            'contractor_id' => $contractor->id,
        ];
        DB::table('notifications')->insert([
            'for_admin' => 0,
            'data' => json_encode($data),
            'client_id' => $project->client_id,
            'status' => 0,
            'created_at' => now(),
            'updated_at' => now()
        ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            if (Storage::disk('public')->exists($encryptedFilePath)) {
                Storage::disk('public')->delete($encryptedFilePath);
            }
            Log::error('Bid confirm (after tx) failed: ' . $e->getMessage(), ['project_id' => $project->id, 'contractor_id' => $contractor->id]);
            $msg = translate('error_occurred') . ': ' . $e->getMessage();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg, 'errors' => ['error' => [$e->getMessage()]]], 422);
            }
            return redirect()->back()->withErrors(['error' => $e->getMessage()])->withInput();
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => translate('bid_submitted_successfully'),
                'redirect' => route('contractor.projects.show', $project->id),
            ]);
        }
        return redirect()->route('contractor.projects.show', $project->id)
            ->with('success', translate('bid_submitted_successfully'));
    }

    /**
     * Confirm bid on blockchain (contractor signed in browser). Legacy: when bid_id is sent, only updates transaction_hash.
     * New flow: use store() with transaction_hash + temp_key for full verify-then-save.
     */
    public function confirmBidBlockchainTx(Request $request)
    {
        $contractor = Auth::guard('contractor')->user();
        $validated = $request->validate([
            'bid_id' => 'required_without:temp_key|nullable|integer|exists:bids,id',
            'transaction_hash' => 'required|string|max:255|regex:/^0x[a-fA-F0-9]{64}$/',
            'temp_key' => 'nullable|string|max:64',
        ]);
        $redirectUrl = route('contractor.projects.show', $contractor->id);
        if (!empty($validated['bid_id'])) {
            $bid = Bid::where('id', $validated['bid_id'])->where('contractor_id', $contractor->id)->firstOrFail();
            $bid->update(['transaction_hash' => $validated['transaction_hash']]);
            $redirectUrl = route('contractor.projects.show', $bid->project_id);
        }
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'redirect' => $redirectUrl]);
        }
        return redirect()->to($redirectUrl)->with('success', translate('bid_submitted_successfully'));
    }
}

