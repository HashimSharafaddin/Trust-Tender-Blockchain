<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bid;
use App\Models\Client;
use App\Models\Contractor;
use App\Models\Project;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller{

    public function index()
    {
        $now = Carbon::now();

        // Platform counts
        $clientsCount = Client::count();
        $pendingClientsCount = Client::where('verification_status', 0)->count();

        $contractorsCount = Contractor::count();
        $pendingContractorsCount = Contractor::where('verification_status', 0)->count();

        $projectsCount = Project::count();

        $projectsPendingCount = Project::where('status', Project::STATUS_ACTIVE)

            ->where('deadline', '>', $now)
            ->count();


        // Opening projects: active and deadline still in the future
        $projectsOpeningCount = Project::whereNotNull('deadline')
            ->whereIn('status', [Project::STATUS_TECHNICAL_EVALUATION,Project::STATUS_ACTIVE])
            ->where('deadline', '<=', $now)
            ->count();

        $projectsReadyCount = Project::where('status', Project::STATUS_READY_FOR_OPENING)
            ->whereNotNull('deadline')
            ->where('deadline', '<=', $now)
            ->count();


        $projectsCompletedCount = Project::where('status', Project::STATUS_COMPLETED)->count();

        // Top 10 clients by created projects
        $topClients = Client::query()
            ->select(['id', 'person_name', 'company_name', 'email'])
            ->withCount('projects')
            ->orderByDesc('projects_count')
            ->limit(5)
            ->get();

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
            ->limit(5)
            ->get();

        // Top 10 projects with most bids
        $topProjectsByBids = Project::query()
            ->select(['id', 'title', 'client_id', 'deadline', 'status', 'created_at'])
            ->with(['client:id,person_name,company_name,email'])
            ->withCount('bids')
            ->orderByDesc('bids_count')
            ->limit(5)
            ->get();

        // Latest projects created
        $latestProjects = Project::query()
            ->select(['id', 'title', 'client_id', 'deadline', 'status', 'created_at', 'major'])
            ->with(['client:id,person_name,company_name,email'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        // Nearest deadline projects (upcoming)
        $nearestDeadlineProjects = Project::query()
            ->select(['id', 'title', 'client_id', 'deadline', 'status', 'created_at', 'major'])
            ->with(['client:id,person_name,company_name,email'])
            ->where('status', 1)
            ->whereNotNull('deadline')
            ->where('deadline', '>', $now)
            ->orderBy('deadline')
            ->limit(5)
            ->get();

        // Ready to open projects (deadline passed but still active)
        $readyToOpenProjects = Project::query()
            ->select(['id', 'title', 'client_id', 'deadline', 'status', 'created_at', 'major'])
            ->with(['client:id,person_name,company_name,email'])
            ->whereNotNull('deadline')
            ->where('status', Project::STATUS_READY_FOR_OPENING)
            //            ->whereIn('status', [Project::STATUS_TECHNICAL_EVALUATION,Project::STATUS_ACTIVE])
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
            ->limit(10)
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

        return view('admin-views.pages.dashboard.index', [
            'title' => translate('dashboard') ?: 'Admin Dashboard',

            'clientsCount' => $clientsCount,
            'pendingClientsCount' => $pendingClientsCount,
            'contractorsCount' => $contractorsCount,
            'pendingContractorsCount' => $pendingContractorsCount,

            'projectsCount' => $projectsCount,
            'projectsPendingCount' => $projectsPendingCount,
            'projectsReadyCount' => $projectsReadyCount,
            'projectsOpeningCount' => $projectsOpeningCount,
            'projectsCompletedCount' => $projectsCompletedCount,

            'topClients' => $topClients,
            'topContractors' => $topContractors,
            'topProjectsByBids' => $topProjectsByBids,
            'latestProjects' => $latestProjects,
            'nearestDeadlineProjects' => $nearestDeadlineProjects,
            'readyToOpenProjects' => $readyToOpenProjects,
            'topMajors' => $topMajors,

            'projectsCreatedLabels' => $projectsCreatedLabels,
            'projectsCreatedSeries' => $projectsCreatedSeries,
        ]);
    }
}


