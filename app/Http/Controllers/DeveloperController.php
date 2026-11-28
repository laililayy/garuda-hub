<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DeveloperController extends Controller
{
    public function profile()
    {
        $developer = auth()->user();

        $developer->load([
            'winningBids.project',
            'receivedRatings.client',
            'receivedRatings.project',
        ]);

        $totalProjects = $developer->winningBids->count();

        $averageRating = $developer->receivedRatings->avg('score') ?? 0;

        $totalRatings = $developer->receivedRatings->count();

        return view('developer.profile', compact(
            'developer',
            'totalProjects',
            'averageRating',
            'totalRatings'
        ));
    }
}