<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Rating;
use App\Http\Controllers\DemoStore;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    public function store(Request $request, $projectId)
    {
        // MODE DEMO
        if ($request->session()->has('demo_user')) {
            $data = DemoStore::data($request);

            $projectData = $data['projects'][$projectId] ?? null;

            if (!$projectData) {
                abort(404);
            }

            $user = $request->user();

            // Hanya klien pemilik proyek
            abort_unless(
                (int) $projectData['client_id'] === (int) $user->id,
                403,
                'Kamu tidak memiliki akses untuk memberikan rating.'
            );

            // Proyek harus sudah selesai
            if (empty($projectData['completed_at'])) {
                return back()->withErrors([
                    'rating' => 'Proyek belum diselesaikan.',
                ]);
            }

            // Cari developer pemenang
            $winner = collect($data['bids'])
                ->first(function ($bid) use ($projectId) {
                    return (int) $bid['project_id'] === (int) $projectId
                        && $bid['is_winner'];
                });

            if (!$winner) {
                return back()->withErrors([
                    'rating' => 'Developer pemenang tidak ditemukan.',
                ]);
            }

            // Periksa rating sebelumnya
            $alreadyRated = collect($data['ratings'])
                ->contains(function ($rating) use ($projectId) {
                    return (int) $rating['project_id'] === (int) $projectId;
                });

            if ($alreadyRated) {
                return back()->withErrors([
                    'rating' => 'Rating untuk proyek ini sudah diberikan.',
                ]);
            }

            $validated = $request->validate([
                'score' => 'required|integer|min:1|max:5',
                'review' => 'nullable|string|max:2000',
            ]);

            $data['ratings'][] = [
                'id' => count($data['ratings']) + 1,
                'project_id' => (int) $projectId,
                'client_id' => $user->id,
                'developer_id' => $winner['developer_id'],
                'score' => $validated['score'],
                'review' => $validated['review'] ?? null,
            ];

            DemoStore::save($request, $data);

            return redirect()
                ->route('projects.show', $projectId)
                ->with('success', 'Rating berhasil diberikan kepada developer.');
        }

        // MODE LOKAL
        $project = Project::with(['bids', 'rating'])
            ->findOrFail($projectId);

        abort_unless(
            (int) $project->client_id === (int) $request->user()->id,
            403,
            'Kamu tidak memiliki akses untuk memberikan rating.'
        );

        if (!$project->completed_at) {
            return back()->withErrors([
                'rating' => 'Proyek belum diselesaikan.',
            ]);
        }

        $winner = $project->bids()
            ->where('is_winner', true)
            ->first();

        if (!$winner) {
            return back()->withErrors([
                'rating' => 'Developer pemenang tidak ditemukan.',
            ]);
        }

        if ($project->rating()->exists()) {
            return back()->withErrors([
                'rating' => 'Rating untuk proyek ini sudah diberikan.',
            ]);
        }

        $validated = $request->validate([
            'score' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:2000',
        ]);

        Rating::create([
            'project_id' => $project->id,
            'client_id' => $request->user()->id,
            'developer_id' => $winner->developer_id,
            'score' => $validated['score'],
            'review' => $validated['review'] ?? null,
        ]);

        return redirect()
            ->route('projects.show', $project->id)
            ->with('success', 'Rating berhasil diberikan kepada developer.');
    }
}