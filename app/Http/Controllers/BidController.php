<?php

namespace App\Http\Controllers;

use App\Models\Bid;
use App\Models\Project;
use App\Http\Controllers\DemoStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BidController extends Controller
{
    public function store(Request $request, $projectId)
    {
        $project = $this->findProject($request, $projectId);
        $developerId = $request->user()->id;

        if ($project->status !== 'terbuka') {
            return back()->withErrors([
                'project' => 'Proyek ini sudah tidak menerima penawaran.',
            ]);
        }

        $validated = $request->validate([
            'price' => 'required|numeric|gt:0',
            'duration' => 'required|integer|min:1',
            'proposal' => 'required|string',
        ]);

        if ($request->session()->has('demo_user')) {
            $data = DemoStore::data($request);

            $alreadyBid = collect($data['bids'])
                ->contains(function ($bid) use ($projectId, $developerId) {
                    return (int) $bid['project_id'] === (int) $projectId
                        && (int) $bid['developer_id'] === (int) $developerId;
                });

            if ($alreadyBid) {
                return back()->withErrors([
                    'project' => 'Kamu sudah mengirim penawaran untuk proyek ini.',
                ]);
            }

            $id = $data['next_bid_id'];

            $data['bids'][$id] = [
                'id' => $id,
                'project_id' => (int) $projectId,
                'developer_id' => (int) $developerId,
                'price' => $validated['price'],
                'duration' => $validated['duration'],
                'proposal' => $validated['proposal'],
                'is_winner' => false,
            ];

            $data['next_bid_id']++;

            DemoStore::save($request, $data);

            return redirect()
                ->route('projects.show', $projectId)
                ->with('success', 'Penawaran berhasil dikirim.');
        }

        $alreadyBid = Bid::where('project_id', $project->id)
            ->where('developer_id', $developerId)
            ->exists();

        if ($alreadyBid) {
            return back()->withErrors([
                'project' => 'Kamu sudah mengirim penawaran untuk proyek ini.',
            ]);
        }

        Bid::create([
            'project_id' => $project->id,
            'developer_id' => $developerId,
            'price' => $validated['price'],
            'duration' => $validated['duration'],
            'proposal' => $validated['proposal'],
        ]);

        return redirect()
            ->route('projects.show', $project->id)
            ->with('success', 'Penawaran berhasil dikirim.');
    }

    public function update(Request $request, $bidId)
    {
        $bid = $this->findBid($request, $bidId);

        abort_unless(
            (int) $bid->developer_id === (int) $request->user()->id,
            403
        );

        $validated = $request->validate([
            'price' => 'required|numeric|gt:0',
            'duration' => 'required|integer|min:1',
            'proposal' => 'required|string',
        ]);

        if ($request->session()->has('demo_user')) {
            $data = DemoStore::data($request);

            $data['bids'][$bidId] = array_merge(
                $data['bids'][$bidId],
                $validated
            );

            DemoStore::save($request, $data);
        } else {
            $bid->update($validated);
        }

        return redirect()
            ->route('projects.show', $bid->project_id)
            ->with('success', 'Penawaran berhasil diperbarui.');
    }

    public function destroy(Request $request, $bidId)
    {
        $bid = $this->findBid($request, $bidId);

        abort_unless(
            (int) $bid->developer_id === (int) $request->user()->id,
            403
        );

        $projectId = $bid->project_id;

        if ($request->session()->has('demo_user')) {
            $data = DemoStore::data($request);

            unset($data['bids'][$bidId]);

            DemoStore::save($request, $data);
        } else {
            $bid->delete();
        }

        return redirect()
            ->route('projects.show', $projectId)
            ->with('success', 'Penawaran berhasil dihapus.');
    }

    public function selectWinner(Request $request, $projectId, $bidId)
    {
        $project = $this->findProject($request, $projectId);
        $bid = $this->findBid($request, $bidId);

        if (
            $request->user()->role !== 'admin' &&
            (int) $project->client_id !== (int) $request->user()->id
        ) {
            abort(403, 'Kamu tidak memiliki akses ke proyek ini.');
        }

        if ((int) $bid->project_id !== (int) $project->id) {
            abort(404, 'Penawaran tidak ditemukan pada proyek ini.');
        }

        if ($project->status !== 'terbuka') {
            return back()->withErrors([
                'project' => 'Proyek ini sudah ditutup.',
            ]);
        }

        if ($request->session()->has('demo_user')) {
            $data = DemoStore::data($request);

            foreach ($data['bids'] as $id => $item) {
                if ((int) $item['project_id'] === (int) $projectId) {
                    $data['bids'][$id]['is_winner'] =
                        (int) $id === (int) $bidId;
                }
            }

            $data['projects'][$projectId]['status'] = 'ditutup';

            DemoStore::save($request, $data);
        } else {
            DB::transaction(function () use ($project, $bid) {
                Bid::where('project_id', $project->id)
                    ->update(['is_winner' => false]);

                $bid->update(['is_winner' => true]);

                $project->update(['status' => 'ditutup']);
            });
        }

        return redirect()
            ->route('projects.show', $project->id)
            ->with('success', 'Pemenang berhasil dipilih. Proyek sekarang ditutup.');
    }

    private function findProject(Request $request, $projectId): Project
    {
        if ($request->session()->has('demo_user')) {
            $data = DemoStore::data($request);

            if (!isset($data['projects'][$projectId])) {
                abort(404);
            }

            $project = new Project();
            $project->forceFill($data['projects'][$projectId]);

            return $project;
        }

        return Project::findOrFail($projectId);
    }

    private function findBid(Request $request, $bidId): Bid
    {
        if ($request->session()->has('demo_user')) {
            $data = DemoStore::data($request);

            if (!isset($data['bids'][$bidId])) {
                abort(404);
            }

            $bid = new Bid();
            $bid->forceFill($data['bids'][$bidId]);

            return $bid;
        }

        return Bid::findOrFail($bidId);
    }
}