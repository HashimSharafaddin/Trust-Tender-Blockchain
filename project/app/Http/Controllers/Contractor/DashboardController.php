<?php

namespace App\Http\Controllers\Contractor;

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


        $contractor_id = Auth::guard('contractor')->id();

        $now = Carbon::now();

        // Platform counts


        $projectsPendingCount = Project::whereHas('bids', function($query) use ($contractor_id) {
            $query->where('contractor_id', $contractor_id)
                ->where('technical_status','!=', Bid::TECHNICAL_STATUS_NOT_MATCHED);
        }
        )
            ->with(['client', 'bids' => function($query) use ($contractor_id) {
                $query
                    ->where('contractor_id', $contractor_id)
                    ->where('technical_status','!=', Bid::TECHNICAL_STATUS_NOT_MATCHED);
            }]
            )
            ->where('status','!=', Project::STATUS_COMPLETED)
            ->whereNotNull('deadline')
//            ->where('deadline', '<=', $now)
            ->count();


        $notMatchedBidsCount = Bid::with(['contractor'])
            ->where('contractor_id', $contractor_id)
//            ->where('status', 0)
            ->where('technical_status', Bid::TECHNICAL_STATUS_NOT_MATCHED)
            ->whereNotNull('project_id')
            ->count();


        $winnerBidsCount = Project::whereHas('bids', function($query) use ($contractor_id) {
            $query->where('contractor_id', $contractor_id)
                ->where('technical_status', Bid::TECHNICAL_STATUS_MATCHED)
                ->where('status', 1);
        })
            ->with(['client', 'bids' => function($query) use ($contractor_id) {
            $query->where('contractor_id', $contractor_id)
                ->where('technical_status', Bid::TECHNICAL_STATUS_MATCHED)
                ->where('status', 1);
            }])
            ->where('status', Project::STATUS_COMPLETED)
            ->whereNotNull('deadline')
            ->where('deadline', '<=', $now)
            ->count();



        $loserBidsCount = Bid::with(['contractor'])
            ->where('contractor_id', $contractor_id)
            ->where('technical_status', Bid::TECHNICAL_STATUS_MATCHED)
            ->where('status', 2)
            ->whereNotNull('project_id')
//            ->whereNotNull('deadline')
//            ->where('deadline', '<=', $now)
            ->count();


        // Top 10 projects with most bids
        $topProjectsByBids = Project::query()
            ->select(['id', 'title', 'client_id', 'deadline', 'status', 'created_at'])
            ->whereHas('bids')
            ->with(['client:id,person_name,company_name,email'])
            ->where('status', Project::STATUS_ACTIVE)
            ->withCount('bids')
            ->orderByDesc('bids_count')
            ->limit(5)
            ->get();

        // Latest projects created
        $latestProjects = Project::query()
            ->select(['id', 'title', 'client_id', 'deadline', 'status', 'created_at', 'major'])
            ->with(['client:id,person_name,company_name,email'])
            ->where('status', Project::STATUS_ACTIVE)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        // Nearest deadline projects (upcoming)
        $nearestDeadlineProjects = Project::query()
            ->select(['id', 'title', 'client_id', 'deadline', 'status', 'created_at', 'major'])
            ->whereHas('bids', function($query) use ($contractor_id) {
                $query->where('contractor_id', $contractor_id);
            })->with(['client', 'bids' => function($query) use ($contractor_id) {
                $query->where('contractor_id', $contractor_id);
            }])
            ->with(['client:id,person_name,company_name,email'])
            ->where('status', Project::STATUS_ACTIVE)
            ->whereNotNull('deadline')
            ->where('deadline', '>', $now)
            ->orderBy('deadline')
            ->limit(5)
            ->get();

        // Ready to open projects (deadline passed but still active)
        $readyToOpenProjects = Project::query()
            ->select(['id', 'title', 'client_id', 'deadline', 'status', 'created_at', 'major'])
            ->with(['client:id,person_name,company_name,email',
                'bids' => function($query) use ($contractor_id) {
                    $query->where('contractor_id', $contractor_id)
                        ->where('technical_status', '!=',Bid::TECHNICAL_STATUS_NOT_MATCHED);
                }
                ]
            )
            ->whereHas('bids', function($query) use ($contractor_id) {
                $query->where('contractor_id', $contractor_id)
                    ->where('technical_status', '!=',Bid::TECHNICAL_STATUS_NOT_MATCHED);

            })
            ->whereNotNull('deadline')
            ->where('deadline', '<=', $now)
            ->where('status', '!=', Project::STATUS_COMPLETED)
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


        return view('contractor-views.pages.dashboard.index', [
            'title' => translate('dashboard') ?: 'Contractor Dashboard',
            'projectsPendingCount' => $projectsPendingCount,
            'winnerBidsCount' => $winnerBidsCount,
            'loserBidsCount' => $loserBidsCount,
            'notMatchedBidsCount' => $notMatchedBidsCount,

            'readyToOpenProjects' => $readyToOpenProjects,
            'topProjectsByBids' => $topProjectsByBids,
            'latestProjects' => $latestProjects,
            'nearestDeadlineProjects' => $nearestDeadlineProjects,
            'topMajors' => $topMajors,


        ]);
    }
}


