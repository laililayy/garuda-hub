
@extends('layouts.app')

@section('title', 'Manajemen Pengguna - Garuda Hub')

@section('content')
<div style="margin-bottom: 24px;">
    <h1 style="margin: 0 0 8px;">Manajemen Pengguna</h1>
    <p style="margin: 0; color: #64748b;">
        Kelola seluruh pengguna yang terdaftar di Garuda Hub.
    </p>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 24px;">
    <div class="project-card">
        <p style="color: #64748b; margin: 0 0 8px;">Total Pengguna</p>
        <h2 style="margin: 0;">{{ $totalUsers }}</h2>
    </div>
    <div class="project-card">
        <p style="color: #64748b; margin: 0 0 8px;">Total Klien</p>
        <h2 style="margin: 0;">{{ $totalClients }}</h2>
    </div>
    <div class="project-card">
        <p style="color: #64748b; margin: 0 0 8px;">Total Developer</p>
        <h2 style="margin: 0;">{{ $totalDevelopers }}</h2>
    </div>
    <div class="project-card">
        <p style="color: #64748b; margin: 0 0 8px;">Total Admin</p>
        <h2 style="margin: 0;">{{ $totalAdmins }}</h2>
    </div>
</div>

<div class="project-card" style="margin-bottom: 20px;">
    <form action="{{ route('admin.users.index') }}" method="GET"
          style="display: flex; gap: 10px; flex-wrap: wrap;">
        <input
            type="text"
            name="search"
            value="{{ $search }}"
            placeholder="Cari nama atau email pengguna..."
            style="flex: 1; min-width: 220px; padding: 11px 14px; border: 1px solid #dbe2ea; border-radius: 8px;"
        >

        <select name="role"
                style="padding: 11px 14px; border: 1px solid #dbe2ea; border-radius: 8px;">
            <option value="">Semua Role</option>
            <option value="klien" {{ $role === 'klien' ? 'selected' : '' }}>Klien</option>
            <option value="developer" {{ $role === 'developer' ? 'selected' : '' }}>Developer</option>
            <option value="admin" {{ $role === 'admin' ? 'selected' : '' }}>Admin</option>
        </select>

        <button type="submit" class="btn btn-primary">Cari</button>
        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Reset</a>
    </form>
</div>

<div class="project-card" style="padding: 0; overflow: hidden;">
    <div style="padding: 20px; border-bottom: 1px solid #e2e8f0;">
        <h3 style="margin: 0;">Data Pengguna</h3>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; min-width: 650px;">
            <thead>
                <tr style="background: #f8fafc; text-align: left;">
                    <th style="padding: 14px 18px;">No.</th>
                    <th style="padding: 14px 18px;">Nama</th>
                    <th style="padding: 14px 18px;">Email</th>
                    <th style="padding: 14px 18px;">Role</th>
                    <th style="padding: 14px 18px;">Tanggal Daftar</th>
                    <th style="padding: 14px 18px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $index => $user)
                    <tr style="border-top: 1px solid #e2e8f0;">
                        <td style="padding: 14px 18px;">
                            {{ $users->firstItem() + $index }}
                        </td>
                        <td style="padding: 14px 18px;">
                            <strong>{{ $user->name }}</strong>
                        </td>
                        <td style="padding: 14px 18px;">{{ $user->email }}</td>
                        <td style="padding: 14px 18px;">
                            {{ ucfirst($user->role) }}
                        </td>
                        <td style="padding: 14px 18px; white-space: nowrap;">
                            {{ $user->created_at ? \Carbon\Carbon::parse($user->created_at)->format('d-m-Y') : '-' }}
                        </td>
                        <td style="padding: 14px 18px;">
                            @if($user->role !== 'admin')
                                <form action="{{ route('admin.users.destroy', $user->id) }}"
                                      method="POST"
                                      onsubmit="return confirm('Yakin ingin menghapus pengguna ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            style="border: none; background: none; color: #dc2626; cursor: pointer; font-weight: 600;">
                                        Hapus
                                    </button>
                                </form>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="padding: 30px; text-align: center; color: #64748b;">
                            Tidak ada pengguna ditemukan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($users->hasPages())
        <div style="padding: 18px 20px; border-top: 1px solid #e2e8f0;">
            {{ $users->links() }}
        </div>
    @endif
</div>
@endsection