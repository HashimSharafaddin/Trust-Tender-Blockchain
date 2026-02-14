<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ArchivedDocument;
use App\Services\BlockchainService;
use App\Services\BidFileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProjectController extends Controller
{
    private const PROJECT_ATTACH_TEMP_PREFIX = 'project_attach_temp_';
    private const PROJECT_ATTACH_TEMP_TTL = 3600;
    /**
     * Display a listing of the client's projects.
     */
    public function index(Request $request)
    {
        $client = Auth::guard('client')->user();
        $query = Project::where('client_id', $client->id);

        // Filter by major
        if ($request->has('major') && $request->major) {
            $query->where('major', $request->major);
        }

        // Filter by category
        if ($request->has('category') && $request->category) {
            $query->where('category', $request->category);
        }

        // Filter by status (only for clients)
        if ($request->has('status') && $request->status !== '') {
            $allowedStatuses = [
                Project::STATUS_ACTIVE,
                Project::STATUS_TECHNICAL_EVALUATION,
                Project::STATUS_READY_FOR_OPENING,
                Project::STATUS_COMPLETED,
            ];
            $status = (int) $request->status;
            if (in_array($status, $allowedStatuses, true)) {
                $query->where('status', $status);
            }
        }

        $projects = $query->orderBy('created_at', 'desc')->get();

        // Get majors with translations
        $majors = \App\Helpers\ConfigHelper::getMajors();
        $majorsWithTranslation = [];
        foreach ($majors as $major) {
            $majorsWithTranslation[] = [
                'name' => $major,
                'display_name' => translate($major)
            ];
        }

        // Get categories with translations
        $categories = \App\Helpers\ConfigHelper::getCategories();
        $categoriesWithTranslation = [];
        foreach ($categories as $category) {
            $categoriesWithTranslation[] = [
                'name' => $category['name'],
                'major' => $category['major'],
                'display_name' => translate($category['name'])
            ];
        }

        return view('client-views.pages.projects.list', [
            'title' => translate('my_projects'),
            'projects' => $projects,
            'majors' => $majorsWithTranslation,
            'categories' => $categoriesWithTranslation,
            'filters' => [
                'major' => $request->major ?? '',
                'category' => $request->category ?? '',
                'status' => $request->status ?? ''
            ]
        ]);
    }

    /**
     * Show the form for creating a new project.
     */
    public function create()
    {
        // Get all conditions (will be filtered by major in the view)
        $conditions = \App\Helpers\ConfigHelper::getConditions();
        // Add translated names and hints to conditions
        foreach ($conditions as &$condition) {
            $condition['display_name'] = translate($condition['name']);
            $condition['display_hint'] = translate($condition['name'] . '_hint');
            if ($condition['options']) {
                foreach ($condition['options'] as &$option) {
                    $option['display_name'] = translate($option['name']);
                }
            }
        }

        // Get majors with translations
        $majors = \App\Helpers\ConfigHelper::getMajors();
        $majorsWithTranslation = [];
        foreach ($majors as $major) {
            $majorsWithTranslation[] = [
                'name' => $major,
                'display_name' => translate($major)
            ];
        }

        // Get categories with translations
        $categories = \App\Helpers\ConfigHelper::getCategories();
        $categoriesWithTranslation = [];
        foreach ($categories as $category) {
            $subCategories = [];
            if (isset($category['sub_cat']) && is_array($category['sub_cat'])) {
                foreach ($category['sub_cat'] as $subCat) {
                    $subCategories[] = [
                        'name' => $subCat['name'],
                        'display_name' => translate($subCat['name'])
                    ];
                }
            }
            $categoriesWithTranslation[] = [
                'name' => $category['name'],
                'major' => $category['major'],
                'display_name' => translate($category['name']),
                'sub_cat' => $subCategories
            ];
        }

        return view('client-views.pages.projects.create', [
            'title' => translate('create_project'),
            'conditions' => $conditions,
            'majors' => $majorsWithTranslation,
            'categories' => $categoriesWithTranslation
        ]);
    }

    /**
     * Prepare project creation (validate only, reserve next project id). No DB project row is created.
     * Frontend uses the returned project_id and chain params to sign createProject in the wallet; then POST to store with tx_hash + form data.
     */
    public function prepareProject(Request $request)
    {
        $client = Auth::guard('client')->user();
        $blockchainEnabled = (bool) config('blockchain.enabled', false);

        if (!$blockchainEnabled) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => translate('error_occurred'), 'errors' => ['blockchain' => [translate('error_occurred') . ': blockchain is disabled.']]], 422);
            }
            return redirect()->back()->withErrors(['blockchain' => translate('error_occurred')])->withInput();
        }

        $requestData = $request->all();
        $nullableStringFields = ['description', 'category', 'sub_category', 'deadline', 'major'];
        foreach ($nullableStringFields as $field) {
            if (isset($requestData[$field]) && $requestData[$field] === '') {
                $requestData[$field] = null;
            }
        }
        $nullableNumericFields = ['min_amount', 'max_amount'];
        foreach ($nullableNumericFields as $field) {
            if (isset($requestData[$field])) {
                if ($requestData[$field] === '' || $requestData[$field] === null) {
                    $requestData[$field] = null;
                } else {
                    $requestData[$field] = is_numeric($requestData[$field]) ? (float)$requestData[$field] : null;
                }
            }
        }

        try {
            $validated = validator($requestData, [
                'title' => 'required|string|max:255',
                'description' => 'nullable|string',
                'category' => 'nullable|string|max:255',
                'sub_category' => 'nullable|string|max:255',
                'deadline' => 'required|date',
                'conditions' => 'required|json',
                'min_amount' => [
                    'required',
                    function ($attribute, $value, $fail) {
                        if ($value !== null && (!is_numeric($value) || $value <= 0)) {
                            $fail(translate('min_amount') . ' must be a positive number greater than 0.');
                        }
                    },
                ],
                'max_amount' => [
                    'required',
                    function ($attribute, $value, $fail) use ($requestData) {
                        if ($value !== null && (!is_numeric($value) || $value <= 0)) {
                            $fail(translate('max_amount') . ' must be a positive number greater than 0.');
                        }
                        if ($value !== null && isset($requestData['min_amount']) && $requestData['min_amount'] !== null && (float)$value < (float)$requestData['min_amount']) {
                            $fail(translate('max_amount') . ' must be greater than or equal to ' . translate('min_amount') . '.');
                        }
                    },
                ],
                'major' => 'nullable|string|max:255',
                'attachments' => 'nullable|array',
                'attachments.*' => 'nullable|file|max:10240',
            ])->validate();
        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => translate('please_fix_errors'), 'errors' => $e->errors()], 422);
            }
            throw $e;
        }

        if (!$client || empty($client->evm_address)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => translate('please_fix_errors'), 'errors' => ['evm_address' => ['Client EVM address is missing.']]], 422);
            }
            return redirect()->back()->withErrors(['evm_address' => ['Client EVM address is missing.']])->withInput();
        }

        $conditions = json_decode($validated['conditions'], true);
        if (!is_array($conditions)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => translate('please_fix_errors'), 'errors' => ['conditions' => [translate('invalid_conditions_format')]]], 422);
            }
            return redirect()->back()->withErrors(['conditions' => translate('invalid_conditions_format')]);
        }
        $conditionFields = array_column($conditions, 'name');
        if (!is_array($conditionFields) || empty($conditionFields)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => translate('please_fix_errors'), 'errors' => ['conditions' => [translate('invalid_conditions_format')]]], 422);
            }
            return redirect()->back()->withErrors(['conditions' => translate('invalid_conditions_format')]);
        }
        if (count($conditions) < 3) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => translate('minimum_three_conditions_required'), 'errors' => ['conditions' => [translate('minimum_three_conditions_required')]]], 422);
            }
            return redirect()->back()->withErrors(['conditions' => translate('minimum_three_conditions_required')]);
        }
        if (count(array_column($conditions, 'name')) !== count(array_unique(array_column($conditions, 'name')))) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => translate('condition_already_added'), 'errors' => ['conditions' => [translate('condition_already_added')]]], 422);
            }
            return redirect()->back()->withErrors(['conditions' => translate('condition_already_added')]);
        }
        foreach ($conditions as $condition) {
            if (empty($condition['name']) || empty($condition['description']) || !isset($condition['value']) || (is_array($condition['value']) && empty($condition['value'])) || (!is_array($condition['value']) && trim((string)$condition['value']) === '')) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => translate('please_fix_errors'), 'errors' => ['conditions' => [translate('all_condition_fields_required')]]], 422);
                }
                return redirect()->back()->withErrors(['conditions' => translate('all_condition_fields_required')]);
            }
        }

        $blockchain = app(BlockchainService::class);
        $blockchain->syncAndGetBlockchainTime();
        $driftSigned = $blockchain->getTimeDriftSecondsSigned();
        $deadlineTs = (int) (\Carbon\Carbon::parse($validated['deadline'])->timestamp - $driftSigned);

        $projectId = DB::transaction(function () {
            $row = DB::table('project_id_sequence')->lockForUpdate()->first();
            $id = (int) $row->next_id;
            DB::table('project_id_sequence')->where('next_id', $id)->update(['next_id' => $id + 1]);
            return $id;
        });

        $attachmentUrls = [];
        $attachmentTempKey = null;
        if ($request->hasFile('attachments')) {
            $files = $request->file('attachments');
            if (!is_array($files)) {
                $files = [$files];
            }
            $files = array_values(array_filter($files, function ($file) {
                return $file !== null
                    && $file instanceof \Illuminate\Http\UploadedFile
                    && $file->isValid()
                    && $file->getError() === UPLOAD_ERR_OK;
            }));
            if (!empty($files)) {
                $attachmentTempKey = \Illuminate\Support\Str::random(32);
                $tempDir = 'projects/temp/' . $attachmentTempKey;
                Storage::disk('local')->makeDirectory($tempDir);
                $finalDir = 'projects/' . $projectId;
                $meta = [];
                foreach ($files as $file) {
                    $originalName = $file->getClientOriginalName();
                    $extension = $file->getClientOriginalExtension();
                    $sanitizedName = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo($originalName, PATHINFO_FILENAME));
                    $filename = 'project_' . $projectId . '_' . time() . '_' . uniqid() . '_' . ($sanitizedName ?: 'file') . '.' . ($extension ?: 'file');
                    $finalPath = $finalDir . '/' . $filename;
                    $tempPath = $tempDir . '/' . $filename;
                    $fileContents = file_get_contents($file->getPathname());
                    if ($fileContents === false) {
                        continue;
                    }
                    Storage::disk('local')->put($tempPath, $fileContents);
                    $attachmentUrls[] = asset('storage/' . ltrim($finalPath, '/'));
                    $meta[] = [
                        'temp_path' => $tempPath,
                        'final_path' => $finalPath,
                        'client_id' => $client->id,
                    ];
                }
                if (!empty($meta)) {
                    Cache::store('file')->put(self::PROJECT_ATTACH_TEMP_PREFIX . $attachmentTempKey, $meta, self::PROJECT_ATTACH_TEMP_TTL);
                }
            }
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'needs_blockchain_signature' => true,
                'project_id' => $projectId,
                'deadline_ts' => $deadlineTs,
                'min_amount' => (int) round((float) $validated['min_amount']),
                'max_amount' => (int) round((float) $validated['max_amount']),
                'client_evm_address' => $client->evm_address,
                'attachment_urls' => $attachmentUrls,
                'attachment_temp_key' => $attachmentTempKey,
                'redirect' => route('client.projects.list'),
            ]);
        }
        return redirect()->back()->withInput();
    }

    /**
     * Store a newly created project in storage. When blockchain is enabled, expects transaction_hash and project_id (from prepare + user sign); creates project only then.
     */
    public function store(Request $request)
    {
        $client = Auth::guard('client')->user();
        $blockchainEnabled = (bool) config('blockchain.enabled', false);

        if (!$blockchainEnabled) {
            $msg = translate('error_occurred');
            $errors = ['blockchain' => [translate('error_occurred') . ': blockchain is disabled.']];
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg, 'errors' => $errors], 422);
            }
            return redirect()->back()->withErrors($errors)->withInput();
        }

        // Blockchain flow: project is created only after user signs. Require transaction_hash and project_id from prepare.
        if (empty($request->input('transaction_hash')) || $request->input('project_id') === null || $request->input('project_id') === '') {
            $msg = translate('please_fix_errors');
            $errors = ['blockchain' => ['Missing transaction confirmation. Please sign the transaction in your wallet first.']];
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg, 'errors' => $errors], 422);
            }
            return redirect()->back()->withErrors($errors)->withInput();
        }

        // Prepare request data - convert empty strings to null for nullable fields
        $requestData = $request->all();

        // Convert empty strings to null for nullable fields
        $nullableStringFields = ['description', 'category', 'sub_category', 'deadline', 'major'];
        foreach ($nullableStringFields as $field) {
            if (isset($requestData[$field]) && $requestData[$field] === '') {
                $requestData[$field] = null;
            }
        }

        // Handle numeric fields - convert empty strings to null, but keep 0 as 0
        $nullableNumericFields = ['min_amount', 'max_amount'];
        foreach ($nullableNumericFields as $field) {
            if (isset($requestData[$field])) {
                if ($requestData[$field] === '' || $requestData[$field] === null) {
                    $requestData[$field] = null;
                } else {
                    // Ensure it's a valid number
                    $requestData[$field] = is_numeric($requestData[$field]) ? (float)$requestData[$field] : null;
                }
            }
        }

        try {
            $validated = validator($requestData, [
                'title' => 'required|string|max:255',
                'description' => 'nullable|string',
                'category' => 'nullable|string|max:255',
                'sub_category' => 'nullable|string|max:255',
                'deadline' => $blockchainEnabled ? 'required|date' : 'nullable|date',
                'conditions' => 'required|json',
                'min_amount' => [
                    $blockchainEnabled ? 'required' : 'nullable',
                    function ($attribute, $value, $fail) {
                        if ($value !== null && (!is_numeric($value) || $value <= 0)) {
                            $fail(translate('min_amount') . ' must be a positive number greater than 0.');
                        }
                    },
                ],
                'max_amount' => [
                    $blockchainEnabled ? 'required' : 'nullable',
                    function ($attribute, $value, $fail) use ($requestData) {
                        if ($value !== null && (!is_numeric($value) || $value <= 0)) {
                            $fail(translate('max_amount') . ' must be a positive number greater than 0.');
                        }
                        // If both min_amount and max_amount are provided, max should be >= min
                        if ($value !== null && isset($requestData['min_amount']) && $requestData['min_amount'] !== null) {
                            if ((float)$value < (float)$requestData['min_amount']) {
                                $fail(translate('max_amount') . ' must be greater than or equal to ' . translate('min_amount') . '.');
                            }
                        }
                    },
                ],
                'major' => 'nullable|string|max:255',
                'attachments' => 'nullable|array',
                'attachments.*' => 'nullable|file|max:10240', // 10MB max - all file types allowed
                'attachment_temp_key' => 'nullable|string|max:64',
                'transaction_hash' => 'required|string|max:255|regex:/^0x[a-fA-F0-9]{64}$/',
                'project_info_hash' => 'nullable|string|max:66|regex:/^0x[a-fA-F0-9]{64}$/',
                'project_id' => 'required|integer|min:1',
            ])->validate();
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::warning('Client project store validation failed', [
                'client_id' => optional($client)->id,
                'blockchain_enabled' => $blockchainEnabled,
                'errors' => $e->errors(),
            ]);
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => translate('please_fix_errors'),
                    'errors' => $e->errors()
                ], 422);
            }
            throw $e;
        }

        // If blockchain is enabled, validate client has EVM address + deadline is at least +1h (contract requirement)
        if ($blockchainEnabled) {
            if (!$client || empty($client->evm_address)) {
                $msg = translate('please_fix_errors');
                $errors = ['wallet_address' => ['Client EVM address is missing. Please re-register or generate an EVM wallet for this account.']];

                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $msg, 'errors' => $errors], 422);
                }

                return redirect()->back()->withErrors($errors)->withInput();
            }

            // Sync drift (cached) and validate deadline using blockchain-aligned time.
            // Add a small buffer (30s) to account for block timestamp latency.
            $timeBufferSeconds = 30;
            $blockchain = app(BlockchainService::class);
            $blockchain->syncAndGetBlockchainTime(); // stores drift in cache/property
            $chainNow = $blockchain->getAdjustedBlockchainTime();
            $driftSigned = $blockchain->getTimeDriftSecondsSigned(); // server - chain

            $deadlineTs = \Carbon\Carbon::parse($validated['deadline'])->timestamp;
            // Convert local deadline to chain-time perspective using signed drift.
            $deadlineTsOnChain = (int) ($deadlineTs - $driftSigned);

//            if ($deadlineTsOnChain <= ($chainNow + 3600 + $timeBufferSeconds)) {
//                $msg = translate('please_fix_errors');
//                $errors = ['deadline' => [translate('deadline') . ' must be at least 1 hour from now.']];
//
//                if ($request->ajax() || $request->wantsJson()) {
//                    return response()->json(['success' => false, 'message' => $msg, 'errors' => $errors], 422);
//                }
//
//                return redirect()->back()->withErrors($errors)->withInput();
//            }
        }

        // Decode and validate conditions
        $conditions = json_decode($validated['conditions'], true);

        if (!is_array($conditions)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => translate('please_fix_errors'),
                    'errors' => ['conditions' => [translate('invalid_conditions_format')]]
                ], 422);
            }
            return redirect()->back()->withErrors(['conditions' => translate('invalid_conditions_format')]);
        }

        // Extract condition names from the actual conditions data
        $conditionFields = array_column($conditions, 'name');

        if (!is_array($conditionFields) || empty($conditionFields)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => translate('please_fix_errors'),
                    'errors' => ['conditions' => [translate('invalid_conditions_format')]]
                ], 422);
            }
            return redirect()->back()->withErrors(['conditions' => translate('invalid_conditions_format')]);
        }

        // Validate minimum 3 conditions
        if (count($conditions) < 3) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => translate('minimum_three_conditions_required'),
                    'errors' => ['conditions' => [translate('minimum_three_conditions_required')]]
                ], 422);
            }
            return redirect()->back()->withErrors(['conditions' => translate('minimum_three_conditions_required')]);
        }

        // Validate no duplicate conditions
        $conditionNames = array_column($conditions, 'name');
        if (count($conditionNames) !== count(array_unique($conditionNames))) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => translate('condition_already_added'),
                    'errors' => ['conditions' => [translate('condition_already_added')]]
                ], 422);
            }
            return redirect()->back()->withErrors(['conditions' => translate('condition_already_added')]);
        }

        // Validate all condition fields are filled
        foreach ($conditions as $condition) {
            if (empty($condition['name']) || empty($condition['description'])) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => translate('please_fix_errors'),
                        'errors' => ['conditions' => [translate('all_condition_fields_required')]]
                    ], 422);
                }
                return redirect()->back()->withErrors(['conditions' => translate('all_condition_fields_required')]);
            }
            if (!isset($condition['value']) || (is_array($condition['value']) && empty($condition['value'])) || (!is_array($condition['value']) && trim($condition['value']) === '')) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => translate('please_fix_errors'),
                        'errors' => ['conditions' => [translate('all_condition_fields_required')]]
                    ], 422);
                }
                return redirect()->back()->withErrors(['conditions' => translate('all_condition_fields_required')]);
            }
        }

        $reservedProjectId = (int) $validated['project_id'];
        $transactionHash = $validated['transaction_hash'];

        DB::beginTransaction();
        try {
            // Create the project with reserved id (from prepare) and blockchain tx data
            $project = new Project();
            $project->incrementing = false;
            $project->setAttribute('id', $reservedProjectId);
            $project->title = $validated['title'];
            $project->description = isset($validated['description']) ? $validated['description'] : null;
            $project->category = isset($validated['category']) ? $validated['category'] : null;
            $project->sub_category = isset($validated['sub_category']) ? $validated['sub_category'] : null;
            $project->deadline = isset($validated['deadline']) ? $validated['deadline'] : null;
            $project->conditions = json_encode($conditions);
            $project->condition_fields = json_encode($conditionFields);
            $project->min_amount = isset($validated['min_amount']) && $validated['min_amount'] !== null ? $validated['min_amount'] : null;
            $project->max_amount = isset($validated['max_amount']) && $validated['max_amount'] !== null ? $validated['max_amount'] : null;
            $project->major = isset($validated['major']) && !empty($validated['major']) ? $validated['major'] : null;
            $project->client_id = $client->id;
            $project->status = true;
            $project->on_chain_id = $reservedProjectId;
            $project->transaction_hash = $transactionHash;
            $project->project_info_hash = $validated['project_info_hash'] ?? null;
            $project->save();
            $project->incrementing = true;

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Project create failed', [
                'project_id' => isset($project) ? $project->id : null,
                'client_id' => $client->id,
                'error' => $e->getMessage(),
            ]);
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                    'errors' => ['project' => [$e->getMessage()]],
                ], 500);
            }
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }

        $tempKey = $validated['attachment_temp_key'] ?? null;
        if ($tempKey) {
            $meta = Cache::store('file')->get(self::PROJECT_ATTACH_TEMP_PREFIX . $tempKey);
            if (is_array($meta) && !empty($meta)) {
                foreach ($meta as $item) {
                    $tempPath = $item['temp_path'] ?? null;
                    $finalPath = $item['final_path'] ?? null;
                    if (!$tempPath || !$finalPath) continue;
                    if (!Storage::disk('local')->exists($tempPath)) continue;
                    if (!Storage::disk('public')->exists(dirname($finalPath))) {
                        Storage::disk('public')->makeDirectory(dirname($finalPath), 0755, true);
                    }
                    $contents = Storage::disk('local')->get($tempPath);
                    Storage::disk('public')->put($finalPath, $contents);
                    Storage::disk('local')->delete($tempPath);
                    ArchivedDocument::create([
                        'type' => 'project_attachment',
                        'file_path' => $finalPath,
                        'client_id' => $client->id,
                        'contractor_id' => null,
                        'admin_id' => null,
                        'project_id' => $project->id,
                    ]);
                }
                Cache::store('file')->forget(self::PROJECT_ATTACH_TEMP_PREFIX . $tempKey);
            }
        }

        // Handle file uploads (fallback when temp key not used)
        if (!$tempKey && $request->hasFile('attachments')) {
            // Get all files - Laravel handles attachments[] as array automatically
            $files = $request->file('attachments');

            // Ensure we have an array (handle both single file and array)
            if (!is_array($files)) {
                $files = [$files];
            }

            // Filter out null and invalid files, then re-index array
            $files = array_values(array_filter($files, function($file) {
                return $file !== null
                    && $file instanceof \Illuminate\Http\UploadedFile
                    && $file->isValid()
                    && $file->getError() === UPLOAD_ERR_OK;
            }));

            Log::info('Project file upload - Total files received: ' . count($files));

            if (!empty($files)) {
                $directory = 'projects/' . $project->id;

                // Ensure directory exists
                if (!Storage::disk('public')->exists($directory)) {
                    Storage::disk('public')->makeDirectory($directory, 0755, true);
                }

                $uploadedFiles = 0;
                foreach ($files as $file) {
                    try {
                        // Verify file is valid before processing
                        if (!$file->isValid() || $file->getError() !== UPLOAD_ERR_OK) {
                            Log::warning('Invalid file upload: ' . ($file->getClientOriginalName() ?: 'unknown') . ' | Error: ' . $file->getError());
                            continue;
                        }

                        $originalName = $file->getClientOriginalName();
                        $extension = $file->getClientOriginalExtension();

                        // Generate safe filename
                        if (empty($originalName)) {
                            $filename = 'project_' . $project->id . '_' . time() . '_' . uniqid() . '.' . ($extension ?: 'file');
                        } else {
                            // Sanitize filename - keep only safe characters
                            $sanitizedName = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo($originalName, PATHINFO_FILENAME));
                            $filename = 'project_' . $project->id . '_' . time() . '_' . uniqid() . '_' . $sanitizedName . '.' . ($extension ?: 'file');
                        }

                        // Ensure filename is not empty
                        if (empty($filename)) {
                            $filename = 'project_' . $project->id . '_' . time() . '_' . uniqid() . '.file';
                        }

                        // Build full path
                        $fullPath = $directory . '/' . $filename;

                        // Read file contents and store directly (same method as profile logo update)
                        $fileContents = file_get_contents($file->getPathname());

                        if ($fileContents === false) {
                            Log::warning('Could not read file contents: ' . ($originalName ?: 'unknown'));
                            continue;
                        }

                        $stored = Storage::disk('public')->put($fullPath, $fileContents);

                        // Verify the file was actually stored
                        if ($stored && !empty($stored)) {
                            // Double check file exists
                            if (Storage::disk('public')->exists($fullPath)) {
                                ArchivedDocument::create([
                                    'type' => 'project_attachment',
                                    'file_path' => $fullPath,
                                    'client_id' => $client->id,
                                    'contractor_id' => null,
                                    'admin_id' => null,
                                    'project_id' => $project->id,
                                ]);
                                $uploadedFiles++;
                                Log::info('File uploaded and saved to database: ' . $fullPath . ' | Original: ' . ($originalName ?: 'unknown'));
                            } else {
                                Log::warning('File stored but does not exist: ' . $fullPath);
                            }
                        } else {
                            Log::warning('File storage returned false for: ' . ($originalName ?: 'unknown'));
                        }
                    } catch (\Exception $e) {
                        // Log error but continue with other files
                        Log::error('File upload error: ' . $e->getMessage() . ' | File: ' . ($file->getClientOriginalName() ?: 'unknown') . ' | Trace: ' . $e->getTraceAsString());
                        continue;
                    }
                }

                Log::info('Project ' . $project->id . ' - Total files uploaded: ' . $uploadedFiles . ' out of ' . count($files));

                if ($uploadedFiles === 0 && !empty($files)) {
                    // Project created but files failed to upload
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json([
                            'success' => true,
                            'message' => translate('project_created_successfully') . ' However, files could not be uploaded. Please check file size and format.',
                            'redirect' => route('client.projects.list')
                        ]);
                    }
                    return redirect()->route('client.projects.list')
                        ->with('warning', translate('project_created_successfully') . ' However, files could not be uploaded. Please check file size and format.');
                }
            }
        }

        // Notify admin when client creates new project
        $data = [
            'title' =>  'new_project',
            'description' => 'new project is created',
            'client_id' => $client->id,
            'company_name' => $client->company_name ?? $client->person_name,
            'project_title' => $project->title,
            'type' => 'new_project',
            'project_id' => $project->id,
        ];

        DB::table('notifications')->insert([
            'for_admin' => true,
            'data' => json_encode($data),
            'client_id' => $client->id,
            'status' => 0,
            'created_at' => now(),
            'updated_at' => now()
        ]);


        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => translate('project_created_successfully'),
                'redirect' => route('client.projects.list')
            ]);
        }

        return redirect()->route('client.projects.list')->with('success', translate('project_created_successfully'));
    }

    /**
     * Confirm project creation on blockchain (client signed in browser). Updates project with transaction_hash and on_chain_id.
     */
    public function confirmProjectBlockchainTx(Request $request)
    {
        $client = Auth::guard('client')->user();
        $validated = $request->validate([
            'project_id' => 'required|integer|exists:projects,id',
            'transaction_hash' => 'required|string|max:255|regex:/^0x[a-fA-F0-9]{64}$/',
        ]);
        $project = Project::where('id', $validated['project_id'])->where('client_id', $client->id)->firstOrFail();
        $project->update([
            'on_chain_id' => $project->id,
            'transaction_hash' => $validated['transaction_hash'],
        ]);
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'redirect' => route('client.projects.list')]);
        }
        return redirect()->route('client.projects.list')->with('success', translate('project_created_successfully'));
    }

    /**
     * Show the form for editing the project (deadline extension only).
     */
    public function edit($id)
    {
        $client = Auth::guard('client')->user();
        $project = Project::where('id', $id)
            ->where('client_id', $client->id)
            ->firstOrFail();

        // Project must have a deadline to be editable
        if (!$project->deadline) {
            return redirect()->route('client.projects.show', $project->id)
                ->with('error', translate('cannot_edit_project_no_deadline'));
        }

        // Check if deadline has passed - if yes, editing is not allowed
        $now = \Carbon\Carbon::now();
        if ($project->deadline <= $now) {
            return redirect()->route('client.projects.show', $project->id)
                ->with('error', translate('cannot_edit_project_deadline_passed'));
        }

        return view('client-views.pages.projects.edit', [
            'title' => translate('extend_deadline'),
            'project' => $project
        ]);
    }

    /**
     * Update the project deadline (extension only).
     */
    public function update(Request $request, $id)
    {
        $client = Auth::guard('client')->user();
        $project = Project::where('id', $id)
            ->where('client_id', $client->id)
            ->firstOrFail();

        // Project must have a deadline to be editable
        if (!$project->deadline) {
            return redirect()->route('client.projects.show', $project->id)
                ->with('error', translate('cannot_edit_project_no_deadline'));
        }

        // Check if deadline has passed - if yes, updating is not allowed
        $now = \Carbon\Carbon::now();
        if ($project->deadline <= $now) {
            return redirect()->route('client.projects.show', $project->id)
                ->with('error', translate('cannot_edit_project_deadline_passed'));
        }

        // Validate the new deadline
        $validated = $request->validate([
            'deadline' => [
                'required',
                'date',
                function ($attribute, $value, $fail) use ($project, $now) {
                    $newDeadline = \Carbon\Carbon::parse($value);
                    $currentDeadline = $project->deadline ? \Carbon\Carbon::parse($project->deadline) : null;

                    // New deadline must be after current date
                    if ($newDeadline <= $now) {
                        $fail(translate('new_deadline_must_be_after_current_date'));
                    }

                    // New deadline must be after current deadline
                    if ($currentDeadline && $newDeadline <= $currentDeadline) {
                        $fail(translate('new_deadline_must_be_after_current_deadline'));
                    }
                },
            ],
        ], [
            'deadline.required' => translate('deadline_is_required'),
            'deadline.date' => translate('deadline_must_be_valid_date'),
        ]);

        // Update only the deadline
        $project->update([
            'deadline' => $validated['deadline']
        ]);

        return redirect()->route('client.projects.show', $project->id)
            ->with('success', translate('deadline_extended_successfully'));
    }

    /**
     * Display the specified project.
     */
    public function show($id)
    {
        $client = Auth::guard('client')->user();
        $project = Project::where('id', $id)
            ->where('client_id', $client->id)
            ->firstOrFail();

        $attachments = ArchivedDocument::where('project_id', $project->id)
            ->orderBy('created_at', 'desc')
            ->get();

        // Check if deadline has passed
        $now = \Carbon\Carbon::now();
        $deadlinePassed = $project->deadline && $project->deadline <= $now;
        $blockchainDeadlineTs = null;
        $blockchainNowTs = null;
        $projectOnChainId = $project->on_chain_id ? (int) $project->on_chain_id : (int) $project->id;
        if ((bool) config('blockchain.enabled', false)) {
            // Use blockchain-aligned time with a small buffer to account for block timestamp latency.
            $timeBufferSeconds = 30;
            try {
                $blockchain = app(BlockchainService::class);
                $blockchain->syncAndGetBlockchainTime();
                $blockchainNowTs = $blockchain->getAdjustedBlockchainTime();
                $chainState = $blockchain->getProjectState($projectOnChainId);
                $blockchainDeadlineTs = (int) ($chainState['deadline'] ?? 0) ?: null;
                if ($blockchainDeadlineTs) {
                    $deadlinePassed = (($blockchainNowTs - $timeBufferSeconds) >= $blockchainDeadlineTs);
                }
            } catch (\Throwable $e) {
                // If RPC is unstable, fall back to DB deadline.
            }
        }

        // Get bid count
        $bidCount = \App\Models\Bid::where('project_id', $project->id)->count();

        // Get bids if deadline has passed
        // Hide contractor info if project is NOT opened (status < 3)
        $bids = null;
        if ($deadlinePassed) {
            $query = \App\Models\Bid::where('project_id', $project->id);

            // Only load contractor relationship if project is opened (status >= 3)
            if ($project->status >= Project::STATUS_READY_FOR_OPENING) {
                $query->with('contractor');
            }

            $bids = $query->orderBy('created_at', 'desc')->get();
        }

        // Format conditions for display
        $formattedConditions = \App\Helpers\ConfigHelper::formatConditionsForDisplay($project->conditions);

        return view('client-views.pages.projects.show', [
            'title' => translate('project_details'),
            'project' => $project,
            'attachments' => $attachments,
            'bidCount' => $bidCount,
            'deadlinePassed' => $deadlinePassed,
            'bids' => $bids,
            'formattedConditions' => $formattedConditions,
            'blockchainDeadlineTs' => $blockchainDeadlineTs,
            'blockchainNowTs' => $blockchainNowTs,
        ]);
    }

    /**
     * Download decrypted bid file (available after project is opened).
     */
    public function downloadBidFile($bidId)
    {
        $client = Auth::guard('client')->user();
        $bid = \App\Models\Bid::with('project')->findOrFail($bidId);

        if ($bid->project->client_id !== $client->id) {
            abort(403, translate('unauthorized_access'));
        }

        if ($bid->project->status < Project::STATUS_COMPLETED) {
            return redirect()->back()->with('error', translate('bid_file_not_available_yet'));
        }

        // If decrypted file path is null, attempt on-demand decryption (fallback when initial decrypt failed or was skipped)
        if (!$bid->decrypted_file_path || !Storage::disk('public')->exists($bid->decrypted_file_path)) {
            $decrypted = app(BidFileService::class)->decryptSingleBid($bid);
            if (!$decrypted) {
                return redirect()->back()->with('error', translate('file_not_found'));
            }
            $bid->refresh();
        }

        $filename = 'bid_' . $bid->bid_code . '.' . ($bid->file_extension ?: 'bin');
        return Storage::disk('public')->download($bid->decrypted_file_path, $filename);
    }

    /**
     * Download an attachment file.
     */
    public function downloadAttachment($id)
    {
        $client = Auth::guard('client')->user();
        $attachment = ArchivedDocument::where('id', $id)
            ->where('client_id', $client->id)
            ->firstOrFail();

        if (!Storage::disk('public')->exists($attachment->file_path)) {
            return redirect()->back()->with('error', translate('file_not_found'));
        }

        return Storage::disk('public')->download($attachment->file_path, basename($attachment->file_path));
    }

    /**
     * Start technical evaluation for a project.
     */
    public function startTechnicalEvaluation($id)
    {
        $client = Auth::guard('client')->user();
        $project = Project::where('id', $id)
            ->where('client_id', $client->id)
            ->firstOrFail();

        // Check if project is in Active status
        if ($project->status !== Project::STATUS_ACTIVE) {
            return redirect()->route('client.projects.show', $project->id)
                ->with('error', translate('project_not_in_active_status'));
        }

        // Check if deadline has passed
        if (!$project->deadlineHasPassed()) {
            return redirect()->route('client.projects.show', $project->id)
                ->with('error', translate('deadline_not_passed'));
        }

        // Update project status to Technical Evaluation
        $project->update([
            'status' => Project::STATUS_TECHNICAL_EVALUATION
        ]);

        // Notify admin when client starts evaluation
        $data = [
            'title' => 'evaluation_started',
            'description' => 'client started evaluation process',
            'client_id' => $client->id,
            'company_name' => $client->company_name ?? $client->person_name,
            'project_title' => $project->title,
            'type' => 'evaluation_started',
            'project_id' => $project->id,
        ];

        DB::table('notifications')->insert([
            'for_admin' => true,
            'data' => json_encode($data),
            'client_id' => $client->id,
            'status' => 0,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        return redirect()->route('client.projects.bids-for-evaluation', $project->id)
            ->with('success', translate('technical_evaluation_started'));
    }

    /**
     * Display bids for technical evaluation (State 2).
     */
    public function bidsForEvaluation($id)
    {
        $client = Auth::guard('client')->user();
        $project = Project::where('id', $id)
            ->where('client_id', $client->id)
            ->firstOrFail();

        // Check if project is in Technical Evaluation status
        if ($project->status !== Project::STATUS_TECHNICAL_EVALUATION) {
            return redirect()->route('client.projects.show', $project->id)
                ->with('error', translate('project_not_in_technical_evaluation'));
        }

        // Get all bids for this project (anonymous - no contractor info)
        $bids = \App\Models\Bid::where('project_id', $project->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('client-views.pages.projects.bids-for-evaluation', [
            'title' => translate('technical_evaluation'),
            'project' => $project,
            'bids' => $bids
        ]);
    }



    public function bidInfo($bidId){

        $client = Auth::guard('client')->user();
        $bid = \App\Models\Bid::with('project')->findOrFail($bidId);

        // Verify the bid belongs to a project owned by the client
        if ($bid->project->client_id !== $client->id) {
            abort(403, translate('unauthorized_access'));
        }

        // Check if project is in Technical Evaluation status
        if ($bid->project->status !== Project::STATUS_COMPLETED) {
            return redirect()->route('client.projects.show', $bid->project->id)
                ->with('error', translate('project_not_in_technical_evaluation'));
        }

        // Format conditions for display
        $formattedConditions = [];
        if ($bid->conditions) {
            $conditions = is_string($bid->conditions) ? json_decode($bid->conditions, true) : $bid->conditions;
            if (is_array($conditions)) {
                $formattedConditions = \App\Helpers\ConfigHelper::formatConditionsForDisplay(json_encode($conditions));
            }
        }

        return view('client-views.pages.projects.bid-details', [
            'title' => translate('bid_information'),
            'bid' => $bid,
            'project' => $bid->project,
            'formattedConditions' => $formattedConditions
        ]);
    }


    /**
     * Show bid evaluation page.
     */
    public function evaluateBid($bidId)
    {
        $client = Auth::guard('client')->user();


        $bid = \App\Models\Bid::with('project')->findOrFail($bidId);



        // Verify the bid belongs to a project owned by the client
        if ($bid->project->client_id !== $client->id) {
            abort(403, translate('unauthorized_access'));
        }



        $project = Project::where('id', $bid->project_id)
            ->where('client_id', $client->id)
            ->firstOrFail();

        // Check if project is in Technical Evaluation status
        if ($bid->project->status !== Project::STATUS_TECHNICAL_EVALUATION) {
            return redirect()->route('client.projects.bids-for-evaluation', $bid->project->id)
                ->with('error', translate('project_not_in_technical_evaluation'));
        }

        // Format conditions for display
        $formattedConditions = [];
        if ($bid->conditions) {
            $conditions = is_string($bid->conditions) ? json_decode($bid->conditions, true) : $bid->conditions;
            if (is_array($conditions)) {
                $formattedConditions = \App\Helpers\ConfigHelper::formatConditionsForDisplay(json_encode($conditions));
            }
        }

        return view('client-views.pages.projects.evaluate-bid', [
            'title' => translate('evaluate_bid'),
            'bid' => $bid,
            'project' => $project,
            'formattedConditions' => $formattedConditions
        ]);
    }

    /**
     * Compare bid conditions with project requirements.
     * Returns true if all required conditions match, false otherwise.
     */
    private function checkConditionsMatch($project, $bid)
    {
        // Get project required conditions
        $projectConditions = [];
        if ($project->conditions) {
            $projectConditionsData = is_string($project->conditions)
                ? json_decode($project->conditions, true)
                : $project->conditions;

            if (is_array($projectConditionsData)) {
                // Create a map of condition name => condition data
                foreach ($projectConditionsData as $condition) {
                    if (isset($condition['name'])) {
                        $projectConditions[$condition['name']] = $condition;
                    }
                }
            }
        }

        // Get bid provided conditions
        $bidConditions = [];
        if ($bid->conditions) {
            $bidConditionsData = is_string($bid->conditions)
                ? json_decode($bid->conditions, true)
                : $bid->conditions;

            if (is_array($bidConditionsData)) {
                // Create a map of condition name => condition data
                foreach ($bidConditionsData as $condition) {
                    if (isset($condition['name'])) {
                        $bidConditions[$condition['name']] = $condition;
                    }
                }
            }
        }

        // Check if bid has all required conditions
        if (empty($projectConditions)) {
            // If project has no conditions, consider it a match
            return true;
        }

        // Check each required condition
        foreach ($projectConditions as $conditionName => $projectCondition) {
            // Check if bid has this condition
            if (!isset($bidConditions[$conditionName])) {
                // Required condition missing in bid
                return false;
            }

            $bidCondition = $bidConditions[$conditionName];
            $projectValue = $projectCondition['value'] ?? null;
            $bidValue = $bidCondition['value'] ?? null;

            // Normalize values for comparison
            $projectValue = $this->normalizeConditionValue($projectValue);
            $bidValue = $this->normalizeConditionValue($bidValue);

            // Compare values
            if (!$this->compareConditionValues($projectValue, $bidValue)) {
                // Values don't match
                return false;
            }
        }

        // All conditions match
        return true;
    }

    /**
     * Normalize condition value for comparison.
     */
    private function normalizeConditionValue($value)
    {
        if (is_array($value)) {
            // Sort arrays to ensure consistent comparison
            sort($value);
            return array_map('strtolower', array_map('trim', $value));
        }
        if (is_string($value)) {
            return strtolower(trim($value));
        }
        if (is_numeric($value)) {
            return (float)$value;
        }
        return $value;
    }

    /**
     * Compare two condition values.
     */
    private function compareConditionValues($projectValue, $bidValue)
    {
        // If both are arrays, compare arrays
        if (is_array($projectValue) && is_array($bidValue)) {
            // For multi-select, check if all required values are present in bid
            $projectArray = $projectValue;
            $bidArray = $bidValue;

            // Check if all project values exist in bid values
            foreach ($projectArray as $requiredValue) {
                if (!in_array($requiredValue, $bidArray)) {
                    return false;
                }
            }
            return true;
        }

        // For numeric values, compare with tolerance for floating point
        if (is_numeric($projectValue) && is_numeric($bidValue)) {
            return abs((float)$projectValue - (float)$bidValue) < 0.0001;
        }

        // Direct comparison for string and other values
        return $projectValue === $bidValue;
    }

    /**
     * Update bid technical status.
     */
    public function updateBidTechnicalStatus(Request $request, $bidId)
    {
        $client = Auth::guard('client')->user();
        $bid = \App\Models\Bid::with(['project', 'contractor'])->findOrFail($bidId);
        $project = $bid->project;
        $blockchainEnabled = (bool) config('blockchain.enabled', false);

        // Verify the bid belongs to a project owned by the client
        if ($project->client_id !== $client->id) {
            abort(403, translate('unauthorized_access'));
        }

        // Check if project is in Technical Evaluation status
        if ($project->status !== Project::STATUS_TECHNICAL_EVALUATION) {
            return redirect()->route('client.projects.bids-for-evaluation', $project->id)
                ->with('error', translate('project_not_in_technical_evaluation'));
        }

        // Validate the technical status (manual selection by client)
        $validated = $request->validate([
            'technical_status' => 'required|integer|in:1,2', // 1=Matched, 2=Not Matched
            'transaction_hash' => 'required|string|max:255|regex:/^0x[a-fA-F0-9]{64}$/',
        ]);

        // Contract uses database project ID as on-chain ID
        $projectOnChainId = $project->on_chain_id ? (int) $project->on_chain_id : (int) $project->id;
        if (!$blockchainEnabled) {
            return redirect()->route('client.projects.bids-for-evaluation', $project->id)
                ->with('error', translate('error_occurred') . ': blockchain is disabled.');
        }
        if (!$project->on_chain_id) {
            $project->update(['on_chain_id' => $project->id]);
        }

        $bidderEvm = $bid->contractor ? $bid->contractor->evm_address : null;
        if (!$bidderEvm) {
            return redirect()->route('client.projects.bids-for-evaluation', $project->id)
                ->with('error', translate('error_occurred') . ': contractor wallet address missing.');
        }

        $matched = ((int) $validated['technical_status'] === \App\Models\Bid::TECHNICAL_STATUS_MATCHED);
        $blockchain = app(BlockchainService::class);
        $verify = $blockchain->verifyTechnicalEvaluationTransaction(
            $projectOnChainId,
            $validated['transaction_hash'],
            $bidderEvm,
            $matched
        );
        if (empty($verify['success'])) {
            return redirect()->route('client.projects.bids-for-evaluation', $project->id)
                ->with('error', translate('error_occurred') . ': transaction could not be verified on-chain.');
        }

        DB::beginTransaction();
        try {
            // Update bid technical status (manual evaluation by client)
            $updateData = [
                'technical_status' => $validated['technical_status'],
                'transaction_hash' => $validated['transaction_hash'],
            ];
            $bid->update($updateData);

            // Backend no longer signs: client signs in browser; transaction_hash comes from request when present
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update bid technical status', [
                'bid_id' => $bidId,
                'error' => $e->getMessage(),
            ]);
            return redirect()->route('client.projects.bids-for-evaluation', $project->id)
                ->with('error', translate('error_occurred') . ': ' . $e->getMessage());
        }

        // Notify contractor if bid is marked as not matched
        if ($validated['technical_status'] === \App\Models\Bid::TECHNICAL_STATUS_NOT_MATCHED) {
            $contractor = $bid->contractor;
            if ($contractor) {
                $data = [
                    'title' => 'bid_rejected',
                    'description' => 'your bid was rejected during technical evaluation',
                    'contractor_id' => $contractor->id,
                    'company_name' => $contractor->company_name ?? $contractor->person_name,
                    'project_title' => $project->title,
                    'type' => 'bid_rejected',
                    'project_id' => $project->id,
                ];

                DB::table('notifications')->insert([
                    'for_admin' => 0,
                    'data' => json_encode($data),
                    'contractor_id' => $contractor->id,
                    'status' => 0,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }
        }

        // Check if all bids are evaluated and auto-transition to State 3
        $project = $project->fresh();
        $pendingBids = \App\Models\Bid::where('project_id', $project->id)
            ->where('technical_status', \App\Models\Bid::TECHNICAL_STATUS_PENDING)
            ->count();

        if ($pendingBids === 0 && $project->status === Project::STATUS_TECHNICAL_EVALUATION) {
            $project->update([
                'status' => Project::STATUS_READY_FOR_OPENING
            ]);
        }

        return redirect()->route('client.projects.bids-for-evaluation', $project->id)
            ->with('success', translate('bid_status_updated'));
    }

    /**
     * GET fallback for opening a project.
     *
     * Some legacy/cached pages may still hit the open URL via GET. We do NOT
     * execute the blockchain action on GET. Instead, we render a small page
     * that auto-submits the proper POST request (with CSRF).
     */
    public function openViaGet($id)
    {
        $client = Auth::guard('client')->user();
        $project = Project::where('id', $id)
            ->where('client_id', $client->id)
            ->firstOrFail();
        $blockchainEnabled = (bool) config('blockchain.enabled', false);

        // Check if project is in Ready for Opening status
        if ($project->status !== Project::STATUS_READY_FOR_OPENING) {
            return redirect()->route('client.projects.show', $project->id)
                ->with('error', translate('project_not_ready_for_opening'));
        }

        // Must not allow local opening without blockchain prerequisites
        if (!$blockchainEnabled) {
            return redirect()->route('client.projects.show', $project->id)
                ->with('error', translate('error_occurred') . ': blockchain is disabled.');
        }
        // Contract uses database project ID as on-chain ID
        $projectOnChainId = $project->on_chain_id ? (int) $project->on_chain_id : (int) $project->id;
        if (!$project->on_chain_id) {
            $project->update(['on_chain_id' => $project->id]);
        }

        $blockchainDeadlineTs = null;
        $blockchainNowTs = null;
        try {
            $blockchain = app(BlockchainService::class);
            $blockchain->syncAndGetBlockchainTime();
            $blockchainNowTs = $blockchain->getAdjustedBlockchainTime();
            $chainState = $blockchain->getProjectState($projectOnChainId);
            $blockchainDeadlineTs = (int) ($chainState['deadline'] ?? 0) ?: null;
        } catch (\Throwable $e) {
            // If RPC is unstable, still allow showing the page (backend open() will validate).
        }

        $attachmentUrls = ArchivedDocument::where('project_id', $project->id)
            ->where('type', 'project_attachment')
            ->pluck('file_path')
            ->map(function ($path) {
                return asset('storage/' . ltrim($path, '/'));
            })
            ->values()
            ->all();

        return view('client-views.pages.projects.open', [
            'title' => translate('open_tender'),
            'project' => $project,
            'blockchainDeadlineTs' => $blockchainDeadlineTs,
            'blockchainNowTs' => $blockchainNowTs,
            'projectAttachmentUrls' => $attachmentUrls,
        ]);
    }

    /**
     * Open the project (Status 3 - Ready for Opening).
     */
    public function open(Request $request, $id)
    {
        $client = Auth::guard('client')->user();
        $project = Project::where('id', $id)
            ->where('client_id', $client->id)
            ->firstOrFail();
        $blockchainEnabled = (bool) config('blockchain.enabled', false);
        $wantsJson = $request->ajax() || $request->wantsJson();

        // Check if project is in Ready for Opening status
        if ($project->status !== Project::STATUS_READY_FOR_OPENING) {
            if ($wantsJson) {
                return response()->json([
                    'success' => false,
                    'message' => translate('project_not_ready_for_opening'),
                ], 422);
            }
            return redirect()->route('client.projects.show', $project->id)
                ->with('error', translate('project_not_ready_for_opening'));
        }

        // Enforce: blockchain must succeed BEFORE any DB "opened" status change
        if (!$blockchainEnabled) {
            if ($wantsJson) {
                return response()->json([
                    'success' => false,
                    'message' => translate('error_occurred') . ': blockchain is disabled.',
                ], 422);
            }
            return redirect()->route('client.projects.show', $project->id)
                ->with('error', translate('error_occurred') . ': blockchain is disabled.');
        }
        // Contract uses database project ID as on-chain ID
        $projectOnChainId = $project->on_chain_id ? (int) $project->on_chain_id : (int) $project->id;
        if (!$project->on_chain_id) {
            $project->update(['on_chain_id' => $project->id]);
        }

        $chainState = null;

        // Pre-flight checks BEFORE sending any blockchain transaction:
        // - Read on-chain project state (projects(id)) so we don't send redundant txs
        // - Ensure server time is synchronized with blockchain time (to avoid deadline-related reverts)
        // - Ensure project deadline has passed according to *on-chain* deadline
        // - Ensure there are bids on the project (contract reverts if none)
        try {
            $blockchain = app(BlockchainService::class);
            $blockchain->syncAndGetBlockchainTime(); // store drift
            $timeBufferSeconds = 30;
            $chainNowBuffered = $blockchain->getAdjustedBlockchainTime() - $timeBufferSeconds;

            // Read on-chain project state (projects mapping) before any transaction
            $chainState = $blockchain->getProjectState($projectOnChainId);
            $deadlineTsOnChain = (int) ($chainState['deadline'] ?? 0);
            if ($deadlineTsOnChain <= 0) {
                $msg = translate('error_occurred') . ': invalid on-chain deadline.';
                if ($wantsJson) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return redirect()->route('client.projects.show', $project->id)->with('error', $msg);
            }

            if ($chainNowBuffered < $deadlineTsOnChain) {
                $msg = translate('deadline_not_passed');
                if ($wantsJson) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return redirect()->route('client.projects.show', $project->id)->with('error', $msg);
            }

            $bidsCountOnChain = (int) ($chainState['bidsCount'] ?? 0);
            if ($bidsCountOnChain <= 0) {
                $msg = translate('no_bids_received');
                if ($wantsJson) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return redirect()->route('client.projects.show', $project->id)->with('error', $msg);
            }
        } catch (\Throwable $e) {
            $msg = translate('error_occurred') . ': ' . $e->getMessage();
            if ($wantsJson) {
                return response()->json(['success' => false, 'message' => $msg], 500);
            }
            return redirect()->route('client.projects.show', $project->id)->with('error', $msg);
        }

        // Decentralized: winner info must come from client-signed tx (combined openProjectAndSelectWinner). No admin key for user-initiated open/selectWinner.
        $winnerAddress = null;
        $winningAmount = null;
        $winningBidHash = null;

        if (!$request->filled('transaction_hash')) {
            $msg = 'Please sign in to your wallet (MetaMask) to proceed. Open and select winner must be signed by the project client.';
            if ($wantsJson) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->route('client.projects.show', $project->id)->with('error', $msg);
        }

        // Verify receipt and derive winner info from blockchain events (do NOT trust posted winner fields).
        // Uses the combined openProjectAndSelectWinner function which emits both ProjectOpened and WinnerSelected in a single tx.
        try {
            $blockchain = app(BlockchainService::class);
            $transactionHash = (string) $request->input('transaction_hash');

            $verifyResult = $blockchain->verifyOpenAndSelectWinnerTransaction($projectOnChainId, $transactionHash);
            if (empty($verifyResult['success'])) {
                $reason = $verifyResult['reason'] ?? 'verification_failed';
                $msg = translate('error_occurred') . ": openProjectAndSelectWinner transaction could not be verified on-chain ({$reason}).";
                if ($wantsJson) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return redirect()->route('client.projects.show', $project->id)->with('error', $msg);
            }

            $winnerAddress = $verifyResult['winner'] ?? null;
            $winningAmount = $verifyResult['winningAmount'] ?? null;
            $winningBidHash = $verifyResult['winningBidHash'] ?? null;
        } catch (\Throwable $e) {
            $msg = translate('error_occurred') . ': ' . $e->getMessage();
            if ($wantsJson) {
                return response()->json(['success' => false, 'message' => $msg], 500);
            }
            return redirect()->route('client.projects.show', $project->id)->with('error', $msg);
        }

        if (!$winnerAddress && !$winningBidHash) {
            $msg = translate('error_occurred') . ': winner could not be derived from blockchain receipt.';
            if ($wantsJson) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->route('client.projects.show', $project->id)->with('error', $msg);
        }

        // DB updates ONLY after on-chain winner info is known.
        DB::beginTransaction();
        try {
            $winnerBid = null;

            // Prefer mapping by winner contractor EVM address
            if ($winnerAddress) {
                $winnerBid = \App\Models\Bid::where('project_id', $project->id)
                    ->whereHas('contractor', function ($q) use ($winnerAddress) {
                        $q->where('evm_address', $winnerAddress);
                    })
                    ->first();
            }

            // Fallback: map by on-chain winning bid hash (bytes32) stored in bids.on_chain_hash
            if (!$winnerBid && $winningBidHash) {
                $winnerBid = \App\Models\Bid::where('project_id', $project->id)
                    ->whereRaw('LOWER(on_chain_hash) = ?', [strtolower($winningBidHash)])
                    ->first();
            }

            // Final fallback: match against raw bid_hash (without 0x)
            if (!$winnerBid && $winningBidHash) {
                $normalized = ltrim(strtolower($winningBidHash), '0x');
                $winnerBid = \App\Models\Bid::where('project_id', $project->id)
                    ->whereRaw('LOWER(REPLACE(bid_hash, \"0x\", \"\")) = ?', [$normalized])
                    ->first();
            }

            if (!$winnerBid) {
                throw new \Exception('Could not map blockchain winner to a bid in the database.');
            }

            // Fetch winner bid amount from blockchain
            $winnerBidAmount = null;
            try {
                $bidsCount = $blockchain->getBidsCount($projectOnChainId);
                // Iterate through bids to find the winner bid index
                for ($bidIndex = 0; $bidIndex < $bidsCount; $bidIndex++) {
                    $bidData = $blockchain->getBid($projectOnChainId, $bidIndex);
                    $bidderAddress = strtolower(trim($bidData['bidder'] ?? ''));
                    $bidHash = strtolower(trim($bidData['bidHash'] ?? ''));

                    // Match by bidder address or bid hash
                    if ($winnerAddress && $bidderAddress === strtolower(trim($winnerAddress))) {
                        $winnerBidAmount = $bidData['amount'] ?? null;
                        break;
                    } elseif ($winningBidHash && $bidHash === strtolower(trim($winningBidHash))) {
                        $winnerBidAmount = $bidData['amount'] ?? null;
                        break;
                    }
                }

                if ($winnerBidAmount === null) {
                    Log::warning('Could not find winner bid amount from blockchain', [
                        'project_id' => $project->id,
                        'winner_address' => $winnerAddress,
                        'winning_bid_hash' => $winningBidHash,
                        'bids_count' => $bidsCount,
                    ]);
                    // Fallback to winningAmount from transaction receipt if available
                    if ($winningAmount !== null && $winningAmount !== '') {
                        $winnerBidAmount = $winningAmount;
                    }
                }
            } catch (\Throwable $e) {
                Log::error('Failed to fetch winner bid amount from blockchain', [
                    'project_id' => $project->id,
                    'error' => $e->getMessage(),
                ]);
                // Fallback to winningAmount from transaction receipt if available
                if ($winningAmount !== null && $winningAmount !== '') {
                    $winnerBidAmount = $winningAmount;
                }
            }

            // Update bids outcome:
            // - status=1 => winner (with amount from blockchain)
            // - status=2 => loser (all non-winners)
            $bidsToUpdate = \App\Models\Bid::where('project_id', $project->id)->get();
            foreach ($bidsToUpdate as $bid) {
                if ($bid->id === $winnerBid->id) {
                    $bid->status = 1;
                    // Save the bid amount retrieved from blockchain
                    if ($winnerBidAmount !== null) {
                        $bid->amount = (float) $winnerBidAmount;
                    }
                } else {
                    $bid->status = 2;
                }
                $bid->save();
            }

            // Mark project completed (opened)
            // Store the single combined transaction hash in open_tx_hash (used for both open + winner selection)
            $project->update([
                'status' => Project::STATUS_COMPLETED,
                'open_tx_hash' => $request->input('transaction_hash'),
                'winner_tx_hash' => $request->input('transaction_hash'), // Same tx for combined function
            ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update DB after blockchain winner selection', [
                'project_id' => $id,
                'error' => $e->getMessage(),
            ]);
            if ($wantsJson) {
                return response()->json([
                    'success' => false,
                    'message' => translate('error_occurred') . ': ' . $e->getMessage(),
                ], 500);
            }
            return redirect()->route('client.projects.show', $project->id)
                ->with('error', translate('error_occurred') . ': ' . $e->getMessage());
        }

        // Decrypt bid files and save to storage (after project opened)
        $project = $project->fresh(['client']);
        app(BidFileService::class)->decryptBidFilesForProject($project);

        // Notify admin when client opens project
        $data = [
            'title' => 'project_opened',
            'description' => 'client opened the project',
            'client_id' => $client->id,
            'company_name' => $client->company_name ?? $client->person_name,
            'project_title' => $project->title,
            'type' => 'project_opened',
            'project_id' => $project->id,
        ];

        DB::table('notifications')->insert([
            'for_admin' => 1,
            'data' => json_encode($data),
            'client_id' => $client->id,
            'status' => 0,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // Notify contractors based on final outcome (bids.status updated above).
        // Only notify matched bids: winner (1) / matched loser (2).
        $bids = \App\Models\Bid::where('project_id', $project->id)->with('contractor')->get();
        foreach ($bids as $bid) {
            if (!$bid->contractor) {
                continue;
            }

            if ((int) $bid->status === 1) {
                $title = 'bid_won';
                $desc = 'you won the bid';
            } elseif ((int) $bid->status === 2) {
                $title = 'bid_loose';
                $desc = 'you did not win the bid';
            } else {
                continue;
            }

            $data = [
                'title' => $title,
                'description' => $desc,
                'contractor_id' => $bid->contractor->id,
                'company_name' => $bid->contractor->company_name ?? $bid->contractor->person_name,
                'project_title' => $project->title,
                'type' => $title,
                'project_id' => $project->id,
            ];

            DB::table('notifications')->insert([
                'for_admin' => 0,
                'data' => json_encode($data),
                'contractor_id' => $bid->contractor->id,
                'status' => 0,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }

        if ($wantsJson) {
            return response()->json([
                'success' => true,
                'message' => translate('project_opened_successfully'),
                'redirect' => route('client.projects.show', $project->id),
            ]);
        }

        return redirect()->route('client.projects.show', $project->id)
            ->with('success', translate('project_opened_successfully'));
    }
}

