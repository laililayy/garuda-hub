<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DemoStore
{
    public static function initialize(Request $request): void
    {
        if ($request->session()->has('demo_data')) {
            return;
        }

        $request->session()->put('demo_data', [
            'users' => [
                1 => [
                    'id' => 1,
                    'name' => 'Admin Garuda Hub',
                    'email' => 'admin@garudahub.demo',
                    'role' => 'admin',
                ],
                2 => [
                    'id' => 2,
                    'name' => 'Klien Demo',
                    'email' => 'klien@garudahub.demo',
                    'role' => 'klien',
                ],
                3 => [
                    'id' => 3,
                    'name' => 'Developer Demo',
                    'email' => 'developer@garudahub.demo',
                    'role' => 'developer',
                ],
            ],
            'projects' => [
                1 => [
                    'id' => 1,
                    'client_id' => 2,
                    'title' => 'Pembuatan Website UMKM',
                    'description' => 'Pembuatan website profil dan katalog produk UMKM.',
                    'category' => 'Web Development',
                    'budget_min' => 2000000,
                    'budget_max' => 5000000,
                    'deadline' => now()->addDays(30)->toDateString(),
                    'status' => 'terbuka',
                    'completed_at' => null,
                    'created_at' => now()->toDateTimeString(),
                ],
            ],
            'bids' => [],
            'ratings' => [],
            'next_project_id' => 2,
            'next_bid_id' => 1,
        ]);
    }

    public static function data(Request $request): array
    {
        self::initialize($request);

        return $request->session()->get('demo_data');
    }

    public static function save(Request $request, array $data): void
    {
        $request->session()->put('demo_data', $data);
    }

    public static function user(Request $request): ?array
    {
        return $request->session()->get('demo_user');
    }

    public static function isActive(Request $request): bool
    {
        return $request->session()->has('demo_user');
    }
}