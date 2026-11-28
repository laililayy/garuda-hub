
@extends('layouts.app')

@section('title', 'Dashboard - Garuda Hub')

@section('content')

@php
    $user = request()->user();
    $role = $user->role;
@endphp

<style>
    .dashboard-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 28px;
    }

    .dashboard-header h1 {
        margin: 0 0 8px;
        font-size: 27px;
        color: #172b4d;
    }

    .dashboard-header p {
        margin: 0;
        color: #64748b;
    }

    .role-badge {
        padding: 8px 16px;
        border-radius: 20px;
        background: #e0e7ff;
        color: #3730a3;
        font-weight: 600;
        font-size: 13px;
    }

    .dashboard-intro {
        margin-bottom: 22px;
    }

    .dashboard-intro h2 {
        margin: 0 0 6px;
        font-size: 20px;
        color: #172b4d;
    }

    .dashboard-intro p {
        margin: 0;
        color: #64748b;
        font-size: 14px;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 16px;
        margin: 22px 0 26px;
    }

    .stat-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }

    .stat-card p {
        margin: 0 0 12px;
        color: #64748b;
        font-size: 13px;
    }

    .stat-card h3 {
        margin: 0;
        color: #172b4d;
        font-size: 27px;
    }

    .section-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin: 30px 0 16px;
    }

    .section-heading h3 {
        margin: 0;
        color: #172b4d;
        font-size: 18px;
    }

    .dashboard-list {
        display: grid;
        gap: 14px;
    }

    .dashboard-item {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }

    .dashboard-item h4 {
        margin: 0 0 12px;
        color: #172b4d;
        font-size: 16px;
    }

    .item-details {
        display: flex;
        flex-wrap: wrap;
        gap: 10px 24px;
        margin-bottom: 16px;
        color: #64748b;
        font-size: 13px;
    }

    .item-details strong {
        color: #334155;
    }

    .status-badge {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 20px;
        background: #dcfce7;
        color: #166534;
        font-size: 12px;
        font-weight: 600;
    }

    .status-badge.blue {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .status-badge.gray {
        background: #f1f5f9;
        color: #475569;
    }

    .empty-state {
        padding: 32px 20px;
        background: #fff;
        border: 1px dashed #cbd5e1;
        border-radius: 12px;
        text-align: center;
        color: #64748b;
    }

    .empty-state strong {
        display: block;
        margin-bottom: 6px;
        color: #334155;
    }

    .dashboard-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin: 20px 0;
    }

    .admin-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 16px;
        margin-top: 24px;
    }

    .admin-action-card {
        display: block;
        padding: 20px;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        color: #172b4d;
        text-decoration: none;
        transition: 0.2s;
    }

    .admin-action-card:hover {
        border-color: #94a3b8;
        transform: translateY(-2px);
    }

    .admin-action-card h4 {
        margin: 0 0 8px;
    }

    .admin-action-card p {
        margin: 0;
        color: #64748b;
        font-size: 13px;
    }
</style>

<div class="dashboard-header">
    <div>
        <h1>Dashboard Garuda Hub</h1>
        <p>Selamat datang kembali, <strong>{{ $user->name }}</strong>!</p>
    </div>

    <span class="role-badge">{{ ucfirst($role) }}</span>
</div>

@if ($role === 'klien')

    <div class="dashboard-intro">
        <h2>Dashboard Klien</h2>
        <p>Pantau proyek yang kamu buat dan penawaran dari developer.</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <p>Total Proyek</p>
            <h3>{{ $totalProjects }}</h3>
        </div>

        <div class="stat-card">
            <p>Proyek Terbuka</p>
            <h3>{{ $openProjects }}</h3>
        </div>

        <div class="stat-card">
            <p>Proyek Ditutup</p>
            <h3>{{ $closedProjects }}</h3>
        </div>
    </div>

    <div class="dashboard-actions">
        <a href="{{ route('projects.create') }}" class="btn btn-primary">
            + Buat Proyek Baru
        </a>

        <a href="{{ route('projects.index') }}" class="btn btn-secondary">
            Lihat Semua Proyek
        </a>
    </div>

    <div class="section-heading">
        <h3>Proyek Saya</h3>
    </div>

    <div class="dashboard-list">
        @forelse ($projects as $project)
            <div class="dashboard-item">
                <h4>{{ $project->title }}</h4>

                <div class="item-details">
                    <span>Kategori: <strong>{{ $project->category }}</strong></span>

                    <span>
                        Penawaran masuk:
                        <strong>{{ $project->bids_count }}</strong>
                    </span>

                    <span>
                        Status:
                        <span class="status-badge {{ $project->status === 'selesai' ? 'gray' : ($project->status === 'dikerjakan' ? 'blue' : '') }}">
                            {{ ucfirst($project->status) }}
                        </span>
                    </span>
                </div>

                <a href="{{ route('projects.show', $project->id) }}"
                   class="btn btn-primary">
                    Lihat Detail
                </a>
            </div>
        @empty
            <div class="empty-state">
                <strong>Belum ada proyek</strong>
                Proyek yang kamu buat akan ditampilkan di sini.
            </div>
        @endforelse
    </div>

@elseif ($role === 'developer')

    <div class="dashboard-intro">
        <h2>Dashboard Developer</h2>
        <p>Pantau penawaran yang kamu kirim dan peluang proyek yang tersedia.</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <p>Total Penawaran</p>
            <h3>{{ $totalBids }}</h3>
        </div>

        <div class="stat-card">
            <p>Penawaran Menang</p>
            <h3>{{ $winningBids }}</h3>
        </div>

        <div class="stat-card">
            <p>Proyek Terbuka</p>
            <h3>{{ $openProjects }}</h3>
        </div>
    </div>

    <div class="dashboard-actions">
        <a href="{{ route('projects.index') }}" class="btn btn-primary">
            Cari Proyek
        </a>
    </div>

    <div class="section-heading">
        <h3>Penawaran Saya</h3>
    </div>

    <div class="dashboard-list">
        @forelse ($bids as $bid)
            <div class="dashboard-item">
                <h4>{{ $bid->project->title ?? 'Proyek tidak ditemukan' }}</h4>

                <div class="item-details">
                    <span>
                        Harga:
                        <strong>Rp{{ number_format((float) $bid->price, 0, ',', '.') }}</strong>
                    </span>

                    <span>
                        Durasi:
                        <strong>{{ $bid->duration }} hari</strong>
                    </span>

                    <span>
                        Status:
                        @if($bid->is_winner)
                            <span class="status-badge">Pemenang</span>
                        @else
                            <span class="status-badge gray">Belum dipilih</span>
                        @endif
                    </span>
                </div>

                @if($bid->project)
                    <a href="{{ route('projects.show', $bid->project_id) }}"
                       class="btn btn-primary">
                        Lihat Proyek
                    </a>
                @endif
            </div>
        @empty
            <div class="empty-state">
                <strong>Belum ada penawaran</strong>
                Penawaran yang kamu kirim akan ditampilkan di sini.
            </div>
        @endforelse
    </div>

@else

    <div class="dashboard-intro">
        <h2>Dashboard Admin</h2>
        <p>Pantau ringkasan pengguna, proyek, dan aktivitas Garuda Hub.</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <p>Total Pengguna</p>
            <h3>{{ $totalUsers }}</h3>
        </div>

        <div class="stat-card">
            <p>Total Klien</p>
            <h3>{{ $totalClients }}</h3>
        </div>

        <div class="stat-card">
            <p>Total Developer</p>
            <h3>{{ $totalDevelopers }}</h3>
        </div>

        <div class="stat-card">
            <p>Total Proyek</p>
            <h3>{{ $totalProjects }}</h3>
        </div>

        <div class="stat-card">
            <p>Proyek Terbuka</p>
            <h3>{{ $openProjects }}</h3>
        </div>

        <div class="stat-card">
            <p>Proyek Ditutup</p>
            <h3>{{ $closedProjects }}</h3>
        </div>

        <div class="stat-card">
            <p>Total Penawaran</p>
            <h3>{{ $totalBids }}</h3>
        </div>
    </div>

    <div class="section-heading">
        <h3>Manajemen Garuda Hub</h3>
    </div>

    <div class="admin-actions">
        <a href="{{ route('projects.index') }}" class="admin-action-card">
            <h4>Manajemen Proyek</h4>
            <p>Lihat dan kelola seluruh proyek yang tersedia di Garuda Hub.</p>
        </a>

        <a href="{{ route('admin.users.index') }}" class="admin-action-card">
            <h4>Manajemen Pengguna</h4>
            <p>Lihat data pengguna dan kelola akun yang terdaftar.</p>
        </a>
    </div>

@endif

@endsection