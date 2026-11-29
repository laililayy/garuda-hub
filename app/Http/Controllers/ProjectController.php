<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Models\Bid;
use App\Models\Rating;
use App\Http\Controllers\DemoStore;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Pagination\LengthAwarePaginator;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');
        $user = $request->user();

        // MODE DEMO
        if ($request->session()->has('demo_user')) {
            $data = DemoStore::data($request);

            $items = collect($data['projects'])
                ->filter(function ($item) use ($user, $search) {
                    if (
                        $user->role === 'klien' &&
                        (int) $item['client_id'] !== (int) $user->id
                    ) {
                        return false;
                    }

                    if ($search) {
                        $keyword = strtolower($search);

                        return str_contains(strtolower($item['title']), $keyword)
                            || str_contains(strtolower($item['category']), $keyword)
                            || str_contains(strtolower($item['description']), $keyword);
                    }

                    return true;
                })
                ->sortByDesc('created_at')
                ->map(function ($item) use ($data) {
                    $project = $this->makeProject($item);

                    $client = $data['users'][$item['client_id']] ?? null;

                    if ($client) {
                        $project->setRelation(
                            'client',
                            $this->makeUser($client)
                        );
                    }

                    return $project;
                })
                ->values();

            $page = LengthAwarePaginator::resolveCurrentPage();
            $perPage = 10;

            $projects = new LengthAwarePaginator(
                $items->forPage($page, $perPage)->values(),
                $items->count(),
                $perPage,
                $page,
                [
                    'path' => $request->url(),
                    'query' => $request->query(),
                ]
            );

            return view('projects.index', compact('projects', 'search'));
        }

        // MODE LOKAL
        $projects = Project::with('client')
            ->when($user->role === 'klien', function ($query) use ($user) {
                $query->where('client_id', $user->id);
            })
            ->when($search, function ($query, $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('title', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('projects.index', compact('projects', 'search'));
    }

    public function create(Request $request)
    {
        if ($request->session()->has('demo_user')) {
            $data = DemoStore::data($request);

            $clients = collect($data['users'])
                ->where('role', 'klien')
                ->map(fn ($item) => $this->makeUser($item))
                ->values();
        } else {
            $clients = User::where('role', 'klien')->get();
        }

        return view('projects.create', compact('clients'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'required|string',
            'category' => 'required|string|max:50',
            'budget_min' => 'required|numeric|min:0',
            'budget_max' => 'required|numeric|gte:budget_min',
            'deadline' => 'required|date|after_or_equal:today',
            'status' => ['required', Rule::in(['terbuka', 'ditutup'])],
        ]);

        $user = $request->user();

        // MODE DEMO
        if ($request->session()->has('demo_user')) {
            $data = DemoStore::data($request);

            if ($user->role === 'admin') {
                $request->validate([
                    'client_id' => 'required|integer',
                ]);

                $clientId = (int) $request->client_id;

                if (
                    !isset($data['users'][$clientId]) ||
                    $data['users'][$clientId]['role'] !== 'klien'
                ) {
                    return back()->withErrors([
                        'client_id' => 'Klien tidak ditemukan.',
                    ])->withInput();
                }
            } else {
                $clientId = $user->id;
            }

            $id = $data['next_project_id'];

            $data['projects'][$id] = array_merge($validated, [
                'id' => $id,
                'client_id' => $clientId,
                'completed_at' => null,
                'created_at' => now()->toDateTimeString(),
            ]);

            $data['next_project_id']++;

            DemoStore::save($request, $data);

            return redirect()->route('projects.index')
                ->with('success', 'Proyek berhasil ditambahkan.');
        }

        // MODE LOKAL
        $validated['client_id'] = $user->role === 'admin'
            ? $request->validate([
                'client_id' => [
                    'required',
                    Rule::exists('users', 'id')->where('role', 'klien'),
                ],
            ])['client_id']
            : $user->id;

        Project::create($validated);

        return redirect()->route('projects.index')
            ->with('success', 'Proyek berhasil ditambahkan.');
    }

    public function show(Request $request, $projectId)
    {
        // MODE DEMO
        if ($request->session()->has('demo_user')) {
            $data = DemoStore::data($request);

            $item = $data['projects'][$projectId] ?? abort(404);

            $project = $this->makeProject($item);

            $client = $data['users'][$item['client_id']] ?? null;

            if ($client) {
                $project->setRelation(
                    'client',
                    $this->makeUser($client)
                );
            }

            $bids = collect($data['bids'])
                ->where('project_id', (int) $projectId)
                ->map(function ($bidData) use ($data) {
                    $bid = $this->makeBid($bidData);

                    $developer = $data['users'][$bidData['developer_id']] ?? null;

                    if ($developer) {
                        $bid->setRelation(
                            'developer',
                            $this->makeUser($developer)
                        );
                    }

                    return $bid;
                })
                ->values();

            $project->setRelation('bids', $bids);

            $ratingData = collect($data['ratings'])
                ->firstWhere('project_id', (int) $projectId);

            if ($ratingData) {
                $project->setRelation(
                    'rating',
                    $this->makeRating($ratingData)
                );
            }

            $developers = collect($data['users'])
                ->where('role', 'developer')
                ->map(fn ($item) => $this->makeUser($item))
                ->values();

            return view('projects.show', compact('project', 'developers'));
        }

        // MODE LOKAL
        $project = Project::with(['client', 'bids.developer', 'rating'])
            ->findOrFail($projectId);

        $developers = User::where('role', 'developer')->get();

        return view('projects.show', compact('project', 'developers'));
    }

    public function edit(Request $request, $projectId)
    {
        $project = $this->findProject($request, $projectId);

        $this->authorizeProject($request, $project);

        if ($request->session()->has('demo_user')) {
            $data = DemoStore::data($request);

            $clients = collect($data['users'])
                ->where('role', 'klien')
                ->map(fn ($item) => $this->makeUser($item))
                ->values();
        } else {
            $clients = User::where('role', 'klien')->get();
        }

        return view('projects.edit', compact('project', 'clients'));
    }

    public function update(Request $request, $projectId)
    {
        $project = $this->findProject($request, $projectId);

        $this->authorizeProject($request, $project);

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'required|string',
            'category' => 'required|string|max:50',
            'budget_min' => 'required|numeric|min:0',
            'budget_max' => 'required|numeric|gte:budget_min',
            'deadline' => 'required|date',
            'status' => ['required', Rule::in(['terbuka', 'ditutup'])],
        ]);

        // MODE DEMO
        if ($request->session()->has('demo_user')) {
            $data = DemoStore::data($request);

            if ($request->user()->role === 'admin') {
                $request->validate([
                    'client_id' => 'required|integer',
                ]);

                $clientId = (int) $request->client_id;

                if (
                    !isset($data['users'][$clientId]) ||
                    $data['users'][$clientId]['role'] !== 'klien'
                ) {
                    return back()->withErrors([
                        'client_id' => 'Klien tidak ditemukan.',
                    ])->withInput();
                }

                $validated['client_id'] = $clientId;
            }

            $data['projects'][$projectId] = array_merge(
                $data['projects'][$projectId],
                $validated
            );

            DemoStore::save($request, $data);

            return redirect()->route('projects.index')
                ->with('success', 'Proyek berhasil diperbarui.');
        }

        // MODE LOKAL
        if ($request->user()->role === 'admin') {
            $validated['client_id'] = $request->validate([
                'client_id' => [
                    'required',
                    Rule::exists('users', 'id')->where('role', 'klien'),
                ],
            ])['client_id'];
        }

        $project->update($validated);

        return redirect()->route('projects.index')
            ->with('success', 'Proyek berhasil diperbarui.');
    }

    public function complete(Request $request, $projectId)
    {
        $project = $this->findProject($request, $projectId);

        $this->authorizeProject($request, $project);

        // MODE DEMO
        if ($request->session()->has('demo_user')) {
            $data = DemoStore::data($request);

            $winner = collect($data['bids'])
                ->contains(function ($bid) use ($projectId) {
                    return (int) $bid['project_id'] === (int) $projectId
                        && $bid['is_winner'];
                });

            if ($project->status !== 'ditutup' || !$winner) {
                return back()->withErrors([
                    'project' => 'Proyek harus ditutup dan memiliki developer terpilih.',
                ]);
            }

            if ($project->completed_at) {
                return back()->withErrors([
                    'project' => 'Proyek ini sudah diselesaikan.',
                ]);
            }

            $data['projects'][$projectId]['completed_at'] =
                now()->toDateTimeString();

            DemoStore::save($request, $data);

            return redirect()
                ->route('projects.show', $projectId)
                ->with('success', 'Proyek berhasil ditandai selesai.');
        }

        // MODE LOKAL
        if ($project->status !== 'ditutup') {
            return back()->withErrors([
                'project' => 'Proyek harus ditutup dan memiliki developer terpilih.',
            ]);
        }

        $winner = $project->bids()
            ->where('is_winner', true)
            ->exists();

        if (!$winner) {
            return back()->withErrors([
                'project' => 'Belum ada developer yang dipilih sebagai pemenang.',
            ]);
        }

        if ($project->completed_at) {
            return back()->withErrors([
                'project' => 'Proyek ini sudah diselesaikan.',
            ]);
        }

        $project->update([
            'completed_at' => now(),
        ]);

        return redirect()
            ->route('projects.show', $project->id)
            ->with('success', 'Proyek berhasil ditandai selesai.');
    }

    public function destroy(Request $request, $projectId)
    {
        $project = $this->findProject($request, $projectId);

        $this->authorizeProject($request, $project);

        // MODE DEMO
        if ($request->session()->has('demo_user')) {
            $data = DemoStore::data($request);

            unset($data['projects'][$projectId]);

            $data['bids'] = array_filter(
                $data['bids'],
                fn ($bid) => (int) $bid['project_id'] !== (int) $projectId
            );

            $data['ratings'] = array_filter(
                $data['ratings'],
                fn ($rating) => (int) $rating['project_id'] !== (int) $projectId
            );

            DemoStore::save($request, $data);

            return redirect()->route('projects.index')
                ->with('success', 'Proyek berhasil dihapus.');
        }

        // MODE LOKAL
        $project->delete();

        return redirect()->route('projects.index')
            ->with('success', 'Proyek berhasil dihapus.');
    }

    private function findProject(Request $request, $projectId): Project
    {
        if ($request->session()->has('demo_user')) {
            $data = DemoStore::data($request);

            if (!isset($data['projects'][$projectId])) {
                abort(404);
            }

            return $this->makeProject($data['projects'][$projectId]);
        }

        return Project::findOrFail($projectId);
    }

    private function authorizeProject(
        Request $request,
        Project $project
    ): void {
        $user = $request->user();

        if (
            $user->role !== 'admin' &&
            (int) $project->client_id !== (int) $user->id
        ) {
            abort(403, 'Kamu tidak memiliki akses ke proyek ini.');
        }
    }

    // Membuat model sementara tanpa kehilangan atribut ID
    private function makeProject(array $data): Project
    {
        $project = new Project();
        $project->forceFill($data);

        return $project;
    }

    private function makeUser(array $data): User
    {
        $user = new User();
        $user->forceFill($data);

        return $user;
    }

    private function makeBid(array $data): Bid
    {
        $bid = new Bid();
        $bid->forceFill($data);

        return $bid;
    }

    private function makeRating(array $data): Rating
    {
        $rating = new Rating();
        $rating->forceFill($data);

        return $rating;
    }
}