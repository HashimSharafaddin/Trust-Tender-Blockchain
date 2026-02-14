<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Bid;
use App\Services\BlockchainService;
use App\Services\BidFileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class ProjectController extends Controller{

    /**
     * Display a listing of all projects.
     */
    public function index(Request $request){

        $query = Project::with(['client', 'bids']);

        // Filter by major
        if ($request->has('major') && $request->major) {
            $query->where('major', $request->major);
        }

        // Filter by category
        if ($request->has('category') && $request->category) {
            $query->where('category', $request->category);
        }

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhere('sub_category', 'like', "%{$search}%")
                  ->orWhereHas('client', function($clientQuery) use ($search) {
                      $clientQuery->where('company_name', 'like', "%{$search}%")
                                  ->orWhere('person_name', 'like', "%{$search}%");
                  });
            });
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

        return view('admin-views.projects.list', [
            'title' => translate('projects'),
            'projects' => $projects,
            'search' => $request->search ?? '',
            'majors' => $majorsWithTranslation,
            'categories' => $categoriesWithTranslation
        ]);
    }

    /**
     * Display active projects (status = 1 and deadline > now).
     */
    public function active(Request $request){

        $query = Project::with(['client', 'bids'])
            ->where('status', 1)
            ->whereNotNull('deadline')
            ->where('deadline', '>', Carbon::now());

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhere('sub_category', 'like', "%{$search}%")
                  ->orWhereHas('client', function($clientQuery) use ($search) {
                      $clientQuery->where('company_name', 'like', "%{$search}%")
                                  ->orWhere('person_name', 'like', "%{$search}%");
                  });
            });
        }

        $projects = $query->orderBy('deadline', 'asc')->get();

        return view('admin-views.projects.active', [
            'title' => translate('running_projects'),
            'projects' => $projects,
            'search' => $request->search ?? ''
        ]);
    }

    /**
     * Display projects in technical evaluation (status = 2).
     */
    public function evaluation(Request $request){


        $now = Carbon::now();


        $query = Project::with(['client', 'bids'])
            ->whereIn('status', [Project::STATUS_TECHNICAL_EVALUATION, Project::STATUS_ACTIVE])
            ->whereNotNull('deadline')
            ->where('deadline', '<=', $now)
        ;


        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhere('sub_category', 'like', "%{$search}%")
                  ->orWhereHas('client', function($clientQuery) use ($search) {
                      $clientQuery->where('company_name', 'like', "%{$search}%")
                                  ->orWhere('person_name', 'like', "%{$search}%");
                  });
            });
        }

        $projects = $query->orderBy('created_at', 'desc')->get();

        return view('admin-views.projects.evaluation', [
            'title' => translate('in_evaluation_projects'),
            'projects' => $projects,
            'search' => $request->search ?? ''
        ]);
    }

    /**
     * Display ready projects (status = 1 and deadline <= now).
     */
    public function ready(Request $request)    {

        $query = Project::with(['client', 'bids'])
            ->where('status', Project::STATUS_READY_FOR_OPENING)
            ->where('deadline', '<=', Carbon::now());

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhere('sub_category', 'like', "%{$search}%")
                  ->orWhereHas('client', function($clientQuery) use ($search) {
                      $clientQuery
                      ->where('company_name', 'like', "%{$search}%")
                    ->orWhere('person_name', 'like', "%{$search}%");
                  });
            });
        }

        $projects = $query->orderBy('deadline', 'desc')->get();

        return view('admin-views.projects.ready', [
            'title' => translate('ready_projects'),
            'projects' => $projects,
            'search' => $request->search ?? ''
        ]);
    }

    /**
     * Display completed projects (status = 0).
     */
    public function completed(Request $request)
    {
        $query = Project::with(['client', 'bids'])->where('status', Project::STATUS_COMPLETED);

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhere('sub_category', 'like', "%{$search}%")
                  ->orWhereHas('client', function($clientQuery) use ($search) {
                      $clientQuery->where('company_name', 'like', "%{$search}%")
                                  ->orWhere('person_name', 'like', "%{$search}%");
                  });
            });
        }

        $projects = $query->orderBy('deadline', 'desc')->get();

        return view('admin-views.projects.completed', [
            'title' => translate('completed_projects'),
            'projects' => $projects,
            'search' => $request->search ?? ''
        ]);
    }

    /**
     * Display the specified project with bids.
     */
    public function show($id)
    {
        $project = Project::with(['client', 'archivedDocuments', 'bids.contractor'])->findOrFail($id);
        $bids = $project->bids()->with('contractor')->orderBy('created_at', 'desc')->get();

        // Get project attachments (not registration documents)
        $attachments = \App\Models\ArchivedDocument::where('project_id', $project->id)
            ->orderBy('created_at', 'desc')
            ->get();

        // Format conditions for display
        $formattedConditions = \App\Helpers\ConfigHelper::formatConditionsForDisplay($project->conditions);

        return view('admin-views.projects.show', [
            'title' => translate('project_details'),
            'project' => $project,
            'bids' => $bids,
            'attachments' => $attachments,
            'formattedConditions' => $formattedConditions
        ]);
    }

    /**
     * Download decrypted bid file (available after project is opened).
     */
    public function downloadBidFile($bidId)
    {
        $bid = Bid::with('project')->findOrFail($bidId);

        if ($bid->project->status < Project::STATUS_COMPLETED) {
            return redirect()->back()->with('error', translate('bid_file_not_available_yet'));
        }

        // If decrypted file path is null, attempt on-demand decryption (fallback)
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
     * Select winner for a project (after it has been opened).
     * This calls the blockchain contract which automatically selects the lowest compliant bid.
     */
    public function selectWinner($id)
    {
        $project = Project::with(['bids.contractor'])->findOrFail($id);
        $blockchainEnabled = (bool) config('blockchain.enabled', false);

        // Check if project is opened (status = 10/COMPLETED) or ready for opening
        if ($project->status !== Project::STATUS_COMPLETED && $project->status !== Project::STATUS_READY_FOR_OPENING) {
            return redirect()->route('admin.projects.show', $project->id)
                ->with('error', translate('project_must_be_opened_before_selecting_winner'));
        }

        if (!$blockchainEnabled || !$project->on_chain_id) {
            return redirect()->route('admin.projects.show', $project->id)
                ->with('error', translate('blockchain_not_enabled_or_project_not_on_chain'));
        }

        DB::beginTransaction();
        try {
            // First, ensure project is opened on blockchain if not already opened
            if ($project->status === Project::STATUS_READY_FOR_OPENING) {
                $blockchain = app(BlockchainService::class);
                $attachmentUrls = \App\Models\ArchivedDocument::where('project_id', $project->id)
                    ->where('type', 'project_attachment')
                    ->pluck('file_path')
                    ->map(function ($path) {
                        return asset('storage/' . ltrim($path, '/'));
                    })
                    ->values()
                    ->all();
                $payload = [
                    'title' => $project->title ?? '',
                    'description' => $project->description ?? '',
                    'attachments' => $attachmentUrls,
                ];
                $projectInfoHash = '0x' . hash('sha256', json_encode($payload));
                $openTxHash = $blockchain->openProject((int) $project->on_chain_id, $projectInfoHash);
                $project->update([
                    'opening_transaction_hash' => $openTxHash,
                    'status' => Project::STATUS_COMPLETED
                ]);
            }

            // Select winner on blockchain (contract automatically selects lowest compliant bid)
            $blockchain = app(BlockchainService::class);
            $result = $blockchain->selectWinner((int) $project->on_chain_id);

            $winnerAddress = $result['winner'] ?? null;
            $txHash = $result['transactionHash'] ?? null;

            if (!$txHash) {
                throw new \Exception('Blockchain did not return a transaction hash.');
            }

            // Find the bidder with matching EVM address
            $winnerBid = null;
            if ($winnerAddress) {
                $winnerBid = Bid::where('project_id', $project->id)
                    ->whereHas('contractor', function($q) use ($winnerAddress) {
                        $q->where('evm_address', $winnerAddress);
                    })
                    ->first();
            }

            // Update project with winner transaction hash
            $project->update([
                'winner_transaction_hash' => $txHash,
                'winner_address' => $winnerAddress
            ]);

            // If we found the winner bid, mark it as winner in the database
            if ($winnerBid) {
                // You might want to add a 'is_winner' field to the bids table
                // For now, we'll just log it
                Log::info('Winner selected on blockchain', [
                    'project_id' => $project->id,
                    'bid_id' => $winnerBid->id,
                    'contractor_id' => $winnerBid->contractor_id,
                    'winner_address' => $winnerAddress,
                    'transaction_hash' => $txHash,
                ]);
            }

            DB::commit();

            // Decrypt bid files and save to storage (after project opened)
            app(BidFileService::class)->decryptBidFilesForProject($project);

            return redirect()->route('admin.projects.show', $project->id)
                ->with('success', translate('winner_selected_successfully') . ($winnerAddress ? ' (Address: ' . substr($winnerAddress, 0, 10) . '...)' : ''));
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to select winner', [
                'project_id' => $id,
                'error' => $e->getMessage(),
            ]);
            return redirect()->route('admin.projects.show', $project->id)
                ->with('error', translate('error_occurred') . ': ' . $e->getMessage());
        }
    }




    public function bidInfo($bidId){

//        $client = Auth::guard('client')->user();
        $bid = \App\Models\Bid::with('project')->findOrFail($bidId);

        // Verify the bid belongs to a project owned by the client
//        if ($bid->project->client_id !== $client->id) {
//            abort(403, translate('unauthorized_access'));
//        }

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

        return view('admin-views.projects.bid-details', [
            'title' => translate('bid_information'),
            'bid' => $bid,
            'project' => $bid->project,
            'formattedConditions' => $formattedConditions
        ]);
    }






}

