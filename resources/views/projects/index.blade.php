@extends('layouts.app')

@section('title', 'Daftar Proyek - Garuda Hub')

@section('content')
@php
    $currentUser = request()->user();
@endphp

<div style="display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; margin-bottom: 24px;">
    <div>
        <h1 style="margin: 0 0 8px;">Daftar Proyek</h1>
        <p style="margin: 0; color: #64748b;">
            Temukan proyek dan peluang kolaborasi di Garuda Hub.
        </p>
    </div>

    @if($currentUser && in_array($currentUser->role, ['klien', 'admin']))
        <a href="{{ route('projects.create') }}" class="btn btn-primary">
            + Tambah Proyek
        </a>
    @endif
</div>

@if(session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif

<div class="project-card" style="margin-bottom: 20px;">
    <form action="{{ route('projects.index') }}" method="GET"
          style="display: flex; gap: 10px; flex-wrap: wrap;">
        <input
            type="text"
            name="search"
            value="{{ $search ?? request('search') }}"
            placeholder="Cari berdasarkan nama atau kategori proyek..."
            style="flex: 1; min-width: 220px; padding: 11px 14px; border: 1px solid #dbe2ea; border-radius: 8px;"
        >

        <button type="submit" class="btn btn-primary">Cari</button>
        <a href="{{ route('projects.index') }}" class="btn btn-secondary">Reset</a>
    </form>
</div>

<div class="project-card" style="padding: 0; overflow: hidden;">
    <div style="padding: 20px 22px; border-bottom: 1px solid #e2e8f0;">
        <h3 style="margin: 0 0 5px;">Data Proyek</h3>
        <p style="margin: 0; color: #64748b; font-size: 14px;">
            Menampilkan {{ $projects->count() }} dari {{ $projects->total() }} proyek
        </p>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; min-width: 850px;">
            <thead>
                <tr style="background: #f8fafc; text-align: left;">
                    <th style="padding: 14px 18px;">No.</th>
                    <th style="padding: 14px 18px;">Nama Proyek</th>
                    <th style="padding: 14px 18px;">Kategori</th>
                    <th style="padding: 14px 18px;">Klien</th>
                    <th style="padding: 14px 18px;">Anggaran</th>
                    <th style="padding: 14px 18px;">Deadline</th>
                    <th style="padding: 14px 18px;">Status</th>
                    <th style="padding: 14px 18px;">Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($projects as $index => $project)
                    <tr style="border-top: 1px solid #e2e8f0;">
                        <td style="padding: 15px 18px;">
                            {{ $projects->firstItem() + $index }}
                        </td>

                        <td style="padding: 15px 18px; min-width: 190px;">
                            <strong>{{ $project->title }}</strong>
                            <div style="font-size: 12px; color: #64748b; margin-top: 5px;">
                                Proyek #{{ $project->id }}
                            </div>
                        </td>

                        <td style="padding: 15px 18px;">
                            {{ $project->category ?? '-' }}
                        </td>

                        <td style="padding: 15px 18px;">
                            {{ $project->client->name ?? '-' }}
                        </td>

                        <td style="padding: 15px 18px; white-space: nowrap;">
                            Rp{{ number_format((float) $project->budget_min, 0, ',', '.') }}
                            <br>
                            <span style="color: #64748b;">s.d.</span>
                            Rp{{ number_format((float) $project->budget_max, 0, ',', '.') }}
                        </td>

                        <td style="padding: 15px 18px; white-space: nowrap;">
                            {{ $project->deadline
                                ? \Carbon\Carbon::parse($project->deadline)->format('d M Y')
                                : '-' }}
                        </td>

                        <td style="padding: 15px 18px;">
                            @php
                                $status = $project->status ?? 'tidak diketahui';

                                $statusColor = match($status) {
                                    'terbuka' => ['#dcfce7', '#166534'],
                                    'dikerjakan' => ['#dbeafe', '#1d4ed8'],
                                    'selesai' => ['#f1f5f9', '#475569'],
                                    default => ['#fef3c7', '#92400e'],
                                };
                            @endphp

                            <span style="
                                display: inline-block;
                                padding: 5px 10px;
                                border-radius: 20px;
                                background: {{ $statusColor[0] }};
                                color: {{ $statusColor[1] }};
                                font-size: 12px;
                                font-weight: 600;
                                white-space: nowrap;
                            ">
                                {{ ucfirst($status) }}
                            </span>
                        </td>

                        <td style="padding: 15px 18px; white-space: nowrap;">
                            <a href="{{ route('projects.show', $project->id) }}"
                               style="color: #2563eb; text-decoration: none; font-weight: 600;">
                                Detail
                            </a>

                            @if($currentUser && (
                                $currentUser->role === 'admin' ||
                                ($currentUser->role === 'klien' && $currentUser->id == $project->client_id)
                            ))
                                <span style="color: #cbd5e1;">|</span>

                                <a href="{{ route('projects.edit', $project->id) }}"
                                   style="color: #d97706; text-decoration: none; font-weight: 600;">
                                    Edit
                                </a>

                                <form action="{{ route('projects.destroy', $project->id) }}"
                                      method="POST"
                                      style="display: inline;"
                                      onsubmit="return confirm('Yakin ingin menghapus proyek ini?')">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                            style="border: none; background: none; color: #dc2626; cursor: pointer; font-weight: 600; padding: 0;">
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="padding: 35px; text-align: center; color: #64748b;">
                            <strong>Belum ada proyek.</strong>
                            <p style="margin: 6px 0 0;">
                                Coba ubah kata kunci pencarian atau tambahkan proyek baru.
                            </p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($projects->hasPages())
        <div style="padding: 18px 22px; border-top: 1px solid #e2e8f0;">
            {{ $projects->links() }}
        </div>
    @endif
</div>
@endsection