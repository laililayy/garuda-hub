<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\DemoStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showRegister(Request $request)
    {
        if ($request->session()->has('demo_user')) {
            return redirect()->route('dashboard');
        }

        if (!app()->environment('local')) {
            return redirect()->route('login');
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        if (!app()->environment('local')) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:100|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:klien,developer',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('projects.index')
            ->with('success', 'Pendaftaran berhasil. Selamat datang di Garuda Hub!');
    }

    public function showLogin(Request $request)
    {
        if ($request->session()->has('demo_user')) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $data = DemoStore::data($request);

        $demoUser = collect($data['users'])->firstWhere(
            'email',
            $credentials['email']
        );

        if ($demoUser && $credentials['password'] === 'demo123') {
            $request->session()->put('demo_user', $demoUser);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        if (
            app()->environment('local') &&
            Auth::attempt($credentials)
        ) {
            $request->session()->regenerate();

            return redirect()->intended(route('projects.index'));
        }

        return back()->withErrors([
            'email' => 'Email atau password yang dimasukkan salah.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        if (!$request->session()->has('demo_user')) {
            Auth::logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Kamu berhasil logout.');
    }
}