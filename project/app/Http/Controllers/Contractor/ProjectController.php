<?php

namespace App\Http\Controllers\Contractor;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Bid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ProjectController extends Controller{

    /**
     * Display available projects (status = 1 and deadline > now).
     */
    public function available(Request $request){

        $contractor = Auth::guard('contractor')->user();
        $now = Carbon::now();

        $query = Project::with('bids')
            ->where('status', Project::STATUS_ACTIVE)
            ->where('deadline', '>', $now)
            ->whereDoesntHave('bids', function($q) use ($contractor) {
                $q->where('contractor_id',  $contractor->id);
            })

        ;

        // Filter by major
        if ($request->has('major') && $request->major) {
            $query->where('major', $request->major);
        }

        // Filter by category
        if ($request->has('category') && $request->category) {
            $query->where('category', $request->category);
        }

        $projects = $query->with('client')->orderBy('deadline', 'asc')->paginate(12);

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

        return view('contractor-views.pages.projects.available', [
            'title' => translate('available_projects'),
            'projects' => $projects,
            'majors' => $majorsWithTranslation,
            'categories' => $categoriesWithTranslation
        ]);
    }


    public function current(Request $request){

        $contractor = Auth::guard('contractor')->user();
        $now = Carbon::now();

        $projectIds = Bid::where('contractor_id', $contractor->id)
            ->pluck('project_id')
            ->toArray();

//        $query = Project::whereIn('id', $projectIds);



        $query = Project::whereHas('bids', function($query) use ($contractor) {
            $query->where('contractor_id', $contractor->id);
        }
        )
            ->with(['bids' => function($query) use ($contractor) {
                    $query->where('contractor_id', $contractor->id);
                }]
            )
            ->whereIn('status', [Project::STATUS_ACTIVE, Project::STATUS_TECHNICAL_EVALUATION, Project::STATUS_READY_FOR_OPENING])
            ->whereNotNull('deadline');




        // Filter by major
        if ($request->has('major') && $request->major) {
            $query->where('major', $request->major);
        }

        // Filter by category
        if ($request->has('category') && $request->category) {
            $query->where('category', $request->category);
        }

        $projects = $query->with('client')->orderBy('deadline', 'desc')->paginate(12);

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

        return view('contractor-views.pages.projects.current', [
            'title' => translate('bids'),
            'projects' => $projects,
            'majors' => $majorsWithTranslation,
            'categories' => $categoriesWithTranslation
        ]);
    }

    /**
     * Display ongoing projects (status != 0, deadline < now, and contractor has bids).
     */


    public function ongoing(Request $request){
        $contractor = Auth::guard('contractor')->user();
        $now = Carbon::now();

        $projectIds = Bid::where('contractor_id', $contractor->id)
            ->pluck('project_id')
            ->toArray();

        $query = Project::where('status', '!=', 0)
            ->where('deadline', '<', $now)
            ->whereIn('id', $projectIds);

        // Filter by major
        if ($request->has('major') && $request->major) {
            $query->where('major', $request->major);
        }

        // Filter by category
        if ($request->has('category') && $request->category) {
            $query->where('category', $request->category);
        }

        $projects = $query->with('client')->orderBy('deadline', 'desc')->paginate(12);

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

        return view('contractor-views.pages.projects.ongoing', [
            'title' => translate('ongoing_projects'),
            'projects' => $projects,
            'majors' => $majorsWithTranslation,
            'categories' => $categoriesWithTranslation
        ]);
    }

    /**
     * Display completed projects (status = 0 and contractor has bids, show if won).
     */
    public function completed(Request $request){

        $contractor = Auth::guard('contractor')->user();

        $projectIds = Bid::where('contractor_id', $contractor->id)
            ->pluck('project_id')
            ->toArray();

        $query = Project::where('status', Project::STATUS_COMPLETED)->whereIn('id', $projectIds);

        // Filter by major
        if ($request->has('major') && $request->major) {
            $query->where('major', $request->major);
        }

        // Filter by category
        if ($request->has('category') && $request->category) {
            $query->where('category', $request->category);
        }

        $projectsQuery = $query
            ->with(['client',
                    'bids' => function($query) use ($contractor) {$query->where('contractor_id', $contractor->id);}
            ])
            ->orderBy('deadline', 'desc');

        // Get paginated projects
        $projects = $projectsQuery->paginate(12);

        // Add won status to each project
        $projects->getCollection()->transform(function ($project) use ($contractor) {
            // Check if contractor won this project
            $contractorBid = Bid::where('project_id', $project->id)
                ->where('contractor_id', $contractor->id)
                ->where('status', 1) // Assuming status = 1 means accepted/winning bid
                ->first();

            $project->won = $contractorBid ? true : false;
            return $project;
        });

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

        return view('contractor-views.pages.projects.completed', [
            'title' => translate('completed_projects'),
            'projects' => $projects,
            'majors' => $majorsWithTranslation,
            'categories' => $categoriesWithTranslation
        ]);
    }


    public function show($id){
        $contractor = Auth::guard('contractor')->user();
        $project = Project::with(['client', 'archivedDocuments'])->findOrFail($id);

        // Check if contractor has already bid on this project
        $hasBid = Bid::where('project_id', $project->id)
            ->where('contractor_id', $contractor->id)
            ->exists();


        $bid = Bid::where('project_id', $project->id)
            ->where('contractor_id', $contractor->id)
            ->first();



        // Check if project is active and deadline hasn't passed
        $now = Carbon::now();
        $isActive = $project->status == 1 && ($project->deadline === null || $project->deadline > $now);
        $canBid = $isActive && !$hasBid;
        $attachments = $project->archivedDocuments;
        $isOpened = $project->status == 10;




        $isWinner = false;
        $isLooser = false;
        $technicalStatus = 0;


        if ($bid!=null){
            $isWinner = $bid->status == 1;
            $isLooser = $bid->status == 2;
            $technicalStatus = $bid->technical_status;


        }



        // Format conditions for display
        $formattedConditions = \App\Helpers\ConfigHelper::formatConditionsForDisplay($project->conditions);

        return view('contractor-views.pages.projects.show', [
            'title' => translate('project_details'),
            'project' => $project,
            'attachments' => $attachments,
            'hasBid' => $hasBid,
            'isOpened' => $isOpened,
            'isWinner' => $isWinner,
            'isLooser' => $isLooser,
            'technicalStatus' => $technicalStatus,
            'canBid' => $canBid,
            'formattedConditions' => $formattedConditions
        ]);
    }



    public function bidInfo($projectId){

        $contractor = Auth::guard('contractor')->user();
        $bid = \App\Models\Bid::with('project')
            ->where('project_id', $projectId)
            ->where('contractor_id', $contractor->id)
            ->first();


        // Verify the bid belongs to a project owned by the client
        if ($bid == null) {
            abort(403, translate('unauthorized_access'));
        }

        // Check if project is in Technical Evaluation status
//        if ($bid->project->status !== Project::STATUS_COMPLETED) {
//            return redirect()->route('client.projects.show', $bid->project->id)
//                ->with('error', translate('project_not_in_technical_evaluation'));
//        }

        // Format conditions for display
        $formattedConditions = [];
        if ($bid->conditions) {
            $conditions = is_string($bid->conditions) ? json_decode($bid->conditions, true) : $bid->conditions;
            if (is_array($conditions)) {
                $formattedConditions = \App\Helpers\ConfigHelper::formatConditionsForDisplay(json_encode($conditions));
            }
        }

        return view('contractor-views.pages.projects.bid-details', [
            'title' => translate('bid_information'),
            'bid' => $bid,
            'project' => $bid->project,
            'formattedConditions' => $formattedConditions
        ]);
    }

    /**
     * Download decrypted bid file (available after project is opened; contractor can only download own bid).
     */
    public function downloadBidFile($bidId)
    {
        $contractor = Auth::guard('contractor')->user();
        $bid = \App\Models\Bid::with('project')->findOrFail($bidId);

        if ($bid->contractor_id !== $contractor->id) {
            abort(403, translate('unauthorized_access'));
        }

        if ($bid->project->status < \App\Models\Project::STATUS_COMPLETED) {
            return redirect()->back()->with('error', translate('bid_file_not_available_yet'));
        }

        // If decrypted file path is null, attempt on-demand decryption (fallback)
        if (!$bid->decrypted_file_path || !\Illuminate\Support\Facades\Storage::disk('public')->exists($bid->decrypted_file_path)) {
            $decrypted = app(\App\Services\BidFileService::class)->decryptSingleBid($bid);
            if (!$decrypted) {
                return redirect()->back()->with('error', translate('file_not_found'));
            }
            $bid->refresh();
        }

        $filename = 'bid_' . $bid->bid_code . '.' . ($bid->file_extension ?: 'bin');
        return \Illuminate\Support\Facades\Storage::disk('public')->download($bid->decrypted_file_path, $filename);
    }
}

