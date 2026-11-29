<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Http\Controllers\DemoStore;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');
        $role = $request->query('role');

        // MODE DEMO
        if ($request->session()->has('demo_user')) {
            $data = DemoStore::data($request);

            $allUsers = collect($data['users']);

            $filteredUsers = $allUsers
                ->filter(function ($user) use ($search, $role) {
                    if ($search) {
                        $keyword = strtolower($search);

                        if (
                            !str_contains(strtolower($user['name']), $keyword) &&
                            !str_contains(strtolower($user['email']), $keyword)
                        ) {
                            return false;
                        }
                    }

                    if ($role && $user['role'] !== $role) {
                        return false;
                    }

                    return true;
                })
                ->sortByDesc('id')
                ->map(function ($item) {
                    $user = new User();
                    $user->forceFill($item);

                    return $user;
                })
                ->values();

            $page = LengthAwarePaginator::resolveCurrentPage();
            $perPage = 10;

            $users = new LengthAwarePaginator(
                $filteredUsers->forPage($page, $perPage)->values(),
                $filteredUsers->count(),
                $perPage,
                $page,
                [
                    'path' => $request->url(),
                    'query' => $request->query(),
                ]
            );

            $totalUsers = $allUsers->count();
            $totalClients = $allUsers->where('role', 'klien')->count();
            $totalDevelopers = $allUsers->where('role', 'developer')->count();
            $totalAdmins = $allUsers->where('role', 'admin')->count();

            return view('admin.users.index', compact(
                'users',
                'search',
                'role',
                'totalUsers',
                'totalClients',
                'totalDevelopers',
                'totalAdmins'
            ));
        }

        // MODE LOKAL
        $users = User::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($role, function ($query, $role) {
                $query->where('role', $role);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $totalUsers = User::count();
        $totalClients = User::where('role', 'klien')->count();
        $totalDevelopers = User::where('role', 'developer')->count();
        $totalAdmins = User::where('role', 'admin')->count();

        return view('admin.users.index', compact(
            'users',
            'search',
            'role',
            'totalUsers',
            'totalClients',
            'totalDevelopers',
            'totalAdmins'
        ));
    }

    public function destroy(Request $request, $userId)
    {
        // MODE DEMO
        if ($request->session()->has('demo_user')) {
            $data = DemoStore::data($request);

            $user = $data['users'][$userId] ?? null;

            if (!$user) {
                abort(404);
            }

            if ((int) $userId === (int) $request->user()->id) {
                return back()->withErrors([
                    'user' => 'Kamu tidak dapat menghapus akun sendiri.',
                ]);
            }

            if ($user['role'] === 'admin') {
                return back()->withErrors([
                    'user' => 'Akun admin tidak dapat dihapus melalui panel ini.',
                ]);
            }

            unset($data['users'][$userId]);

            if ($user['role'] === 'developer') {
                $data['bids'] = array_filter(
                    $data['bids'],
                    fn ($bid) => (int) $bid['developer_id'] !== (int) $userId
                );

                $data['ratings'] = array_filter(
                    $data['ratings'],
                    fn ($rating) => (int) $rating['developer_id'] !== (int) $userId
                );
            }

            if ($user['role'] === 'klien') {
                $projectIds = [];

                foreach ($data['projects'] as $projectId => $project) {
                    if ((int) $project['client_id'] === (int) $userId) {
                        $projectIds[] = (int) $projectId;
                        unset($data['projects'][$projectId]);
                    }
                }

                $data['bids'] = array_filter(
                    $data['bids'],
                    fn ($bid) => !in_array(
                        (int) $bid['project_id'],
                        $projectIds,
                        true
                    )
                );

                $data['ratings'] = array_filter(
                    $data['ratings'],
                    fn ($rating) => !in_array(
                        (int) $rating['project_id'],
                        $projectIds,
                        true
                    )
                );
            }

            DemoStore::save($request, $data);

            return redirect()->route('admin.users.index')
                ->with('success', 'Pengguna berhasil dihapus.');
        }

        // MODE LOKAL
        $user = User::findOrFail($userId);

        if ((int) $user->id === (int) $request->user()->id) {
            return back()->withErrors([
                'user' => 'Kamu tidak dapat menghapus akun sendiri.',
            ]);
        }

        if ($user->role === 'admin') {
            return back()->withErrors([
                'user' => 'Akun admin tidak dapat dihapus melalui panel ini.',
            ]);
        }

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }
}