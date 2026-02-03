<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Bid;
use App\Models\Client;
use App\Models\Contractor;
use App\Models\Project;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller{

    public function index(){
        $client_id = Auth::guard('client')->id();
        $now = Carbon::now();

        $projectsCount = Project::where('client_id', Auth::guard('client')->id())->count();

        $projectsPendingCount = Project::where('client_id', $client_id)
            ->where('status', Project::STATUS_ACTIVE)
            ->whereNotNull('deadline')
            ->where('deadline', '>', $now)
            ->count();

        $projectsOpeningCount = Project::where('client_id', $client_id)
            ->whereIn('status', [Project::STATUS_TECHNICAL_EVALUATION,Project::STATUS_ACTIVE])
            ->whereNotNull('deadline')
            ->where('deadline', '<=', $now)
//            ->where('deadline', '>', $now)
            ->count();


        $projectsReadyCount = Project::where('client_id', $client_id)
            ->where('status', Project::STATUS_READY_FOR_OPENING)
            ->whereNotNull('deadline')
            ->where('deadline', '<=', $now)
            ->count();


        $projectsCompletedCount = Project::where('client_id', $client_id)->where('status', 10)->count();



        // Top 10 contractors by won projects (best-effort: distinct projects where bid.status = 1)
        $topContractors = Contractor::query()
            ->select(['id', 'person_name', 'company_name', 'email'])
            ->withCount([
                'bids as won_projects_count' => function ($q) {
                    $q->select(DB::raw('COUNT(DISTINCT project_id)'))
                        ->where('status', 1);
                },
            ])
            ->orderByDesc('won_projects_count')
            ->limit(10)
            ->get();

        // Top 10 projects with most bids
        $topProjectsByBids = Project::query()
            ->select(['id', 'title', 'client_id', 'deadline', 'status', 'created_at', 'major'])
            ->with(['client:id,person_name,company_name,email'])
            ->where('client_id', $client_id)
            ->withCount('bids')
            ->orderByDesc('bids_count')
            ->limit(5)
            ->get();

        // Latest projects created
        $latestProjects = Project::query()
            ->select(['id', 'title', 'client_id', 'deadline', 'status', 'created_at', 'major'])
            ->with(['client:id,person_name,company_name,email'])
            ->where('client_id', $client_id)
            ->withCount('bids')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        // Nearest deadline projects (upcoming)
        $nearestDeadlineProjects = Project::query()
            ->select(['id', 'title', 'client_id', 'deadline', 'status', 'created_at', 'major'])
            ->with(['client:id,person_name,company_name,email'])
            ->where('status', 1)
            ->where('status', Project::STATUS_ACTIVE)
            ->where('client_id', $client_id)
            ->whereNotNull('deadline')
            ->where('deadline', '>', $now)
            ->orderBy('deadline')
            ->limit(5)
            ->get();

        // Ready to open projects (deadline passed but still active)
        $readyToOpenProjects = Project::query()
            ->select(['id', 'title', 'client_id', 'deadline', 'status', 'created_at', 'major'])
            ->with(['client:id,person_name,company_name,email'])
            ->where('status', Project::STATUS_READY_FOR_OPENING)
            ->whereNotNull('deadline')
            ->where('client_id', $client_id)
            ->where('deadline', '<=', $now)
            ->orderByDesc('deadline')
            ->limit(5)
            ->get();

        $openingProjects = Project::query()
            ->select(['id', 'title', 'client_id', 'deadline', 'status', 'created_at', 'major'])
            ->with(['client:id,person_name,company_name,email'])
            ->whereIn('status', [Project::STATUS_TECHNICAL_EVALUATION,Project::STATUS_ACTIVE])
            //            ->where('status', Project::STATUS_TECHNICAL_EVALUATION)
            ->whereNotNull('deadline')
            ->where('client_id', $client_id)
            ->where('deadline', '<=', $now)
            ->orderByDesc('deadline')
            ->limit(5)
            ->get();



        $completedProjects = Project::query()
            ->select(['id', 'title', 'client_id', 'deadline', 'status', 'created_at', 'major'])
            ->with(['client:id,person_name,company_name,email'])
            ->where('status', Project::STATUS_COMPLETED)
            ->whereNotNull('deadline')
            ->where('client_id', $client_id)
            ->where('deadline', '<=', $now)
            ->orderByDesc('deadline')
            ->limit(5)
            ->get();




        // Top 10 majors by projects count
        $topMajors = Project::query()
            ->select(['major', DB::raw('COUNT(*) as projects_count')])
            ->whereNotNull('major')
            ->where('major', '!=', '')
            ->groupBy('major')
            ->orderByDesc('projects_count')
            ->limit(5)
            ->get();

        // Projects creation movement (last 12 months)
        $start = $now->copy()->startOfMonth()->subMonths(11);
        $end = $now->copy()->endOfMonth();

        $rawSeries = Project::query()
            ->select([
                DB::raw("DATE_FORMAT(created_at, '%Y-%m') as ym"),
                DB::raw('COUNT(*) as c'),
            ])
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('ym')
            ->orderBy('ym')
            ->pluck('c', 'ym')
            ->toArray();

        $projectsCreatedLabels = [];
        $projectsCreatedSeries = [];
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $key = $cursor->format('Y-m');
            $projectsCreatedLabels[] = $cursor->format('M Y');
            $projectsCreatedSeries[] = (int) ($rawSeries[$key] ?? 0);
            $cursor->addMonth();
        }

        return view('client-views.pages.dashboard.index', [
            'title' => translate('dashboard') ?: 'Client Dashboard',



            'projectsCount' => $projectsCount,
            'projectsPendingCount' => $projectsPendingCount,
            'projectsReadyCount' => $projectsReadyCount,
            'projectsOpeningCount' => $projectsOpeningCount,
            'projectsCompletedCount' => $projectsCompletedCount,

            'topContractors' => $topContractors,

            'topProjectsByBids' => $topProjectsByBids,

            'latestProjects' => $latestProjects,

            'nearestDeadlineProjects' => $nearestDeadlineProjects,

            'readyToOpenProjects' => $readyToOpenProjects,

            'openingProjects' => $openingProjects,

            'completedProjects' => $completedProjects,

            'topMajors' => $topMajors,

            'projectsCreatedLabels' => $projectsCreatedLabels,

            'projectsCreatedSeries' => $projectsCreatedSeries,
        ]);
    }
}


