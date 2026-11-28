<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Project;
use App\Models\Bid;
use App\Support\DemoStore;

class DashboardController extends Controller
{
    public function index()
    {
        $user = request()->user();

        // MODE DEMO TANPA DATABASE
        if (request()->session()->has('demo_user')) {
            $data = DemoStore::data(request());

            $allProjects = collect($data['projects']);
            $allBids = collect($data['bids']);
            $allUsers = collect($data['users']);

            if ($user->role === 'klien') {
                $projects = $allProjects
                    ->where('client_id', $user->id)
                    ->map(function ($item) use ($allBids) {
                        $project = new Project();
                        $project->forceFill($item);

                        $projectBids = $allBids
                            ->where('project_id', $item['id']);

                        $project->setAttribute(
                            'bids_count',
                            $projectBids->count()
                        );

                        return $project;
                    })
                    ->values();

                $totalProjects = $projects->count();
                $openProjects = $projects->where('status', 'terbuka')->count();
                $closedProjects = $projects->where('status', 'ditutup')->count();

                return view('dashboard', compact(
                    'projects',
                    'totalProjects',
                    'openProjects',
                    'closedProjects'
                ));
            }

            if ($user->role === 'developer') {
                $bids = $allBids
                    ->where('developer_id', $user->id)
                    ->map(function ($item) use ($allProjects) {
                        $bid = new Bid();
                        $bid->forceFill($item);

                        $projectData = $allProjects->firstWhere(
                            'id',
                            $item['project_id']
                        );

                        if ($projectData) {
                            $project = new Project();
                            $project->forceFill($projectData);

                            $bid->setRelation('project', $project);
                        }

                        return $bid;
                    })
                    ->values();

                $totalBids = $bids->count();
                $winningBids = $bids->where('is_winner', true)->count();
                $openProjects = $allProjects->where('status', 'terbuka')->count();

                return view('dashboard', compact(
                    'bids',
                    'totalBids',
                    'winningBids',
                    'openProjects'
                ));
            }

            $totalUsers = $allUsers->count();
            $totalClients = $allUsers->where('role', 'klien')->count();
            $totalDevelopers = $allUsers->where('role', 'developer')->count();
            $totalProjects = $allProjects->count();
            $totalBids = $allBids->count();
            $openProjects = $allProjects->where('status', 'terbuka')->count();
            $closedProjects = $allProjects->where('status', 'ditutup')->count();

            return view('dashboard', compact(
                'totalUsers',
                'totalClients',
                'totalDevelopers',
                'totalProjects',
                'totalBids',
                'openProjects',
                'closedProjects'
            ));
        }

        // MODE LOKAL DENGAN DATABASE
        if ($user->role === 'klien') {
            $projects = Project::where('client_id', $user->id)
                ->withCount('bids')
                ->latest()
                ->get();

            $totalProjects = $projects->count();
            $openProjects = $projects->where('status', 'terbuka')->count();
            $closedProjects = $projects->where('status', 'ditutup')->count();

            return view('dashboard', compact(
                'projects',
                'totalProjects',
                'openProjects',
                'closedProjects'
            ));
        }

        if ($user->role === 'developer') {
            $bids = Bid::where('developer_id', $user->id)
                ->with('project')
                ->latest()
                ->get();

            $totalBids = $bids->count();
            $winningBids = $bids->where('is_winner', true)->count();

            $openProjects = Project::where('status', 'terbuka')->count();

            return view('dashboard', compact(
                'bids',
                'totalBids',
                'winningBids',
                'openProjects'
            ));
        }

        $totalUsers = User::count();
        $totalClients = User::where('role', 'klien')->count();
        $totalDevelopers = User::where('role', 'developer')->count();
        $totalProjects = Project::count();
        $totalBids = Bid::count();
        $openProjects = Project::where('status', 'terbuka')->count();
        $closedProjects = Project::where('status', 'ditutup')->count();

        return view('dashboard', compact(
            'totalUsers',
            'totalClients',
            'totalDevelopers',
            'totalProjects',
            'totalBids',
            'openProjects',
            'closedProjects'
        ));
    }
}