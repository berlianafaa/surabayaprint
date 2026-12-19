@extends('layouts.admin')

@section('title', 'Kelola Mitra - SurabayaPrint')

@section('content')
    <section class="admin-page">
        <div class="container">
            <header class="admin-page-header">
                <div>
                    <span class="admin-eyebrow">Manajemen akun</span>
                    <h1>Kelola Mitra</h1>
                    <p>Tinjau data usaha dan status pendaftaran mitra.</p>
                </div>
                <span class="admin-count">{{ number_format($partners->total()) }} mitra</span>
            </header>

            @if (session('success'))
                <div class="alert alert-success" role="alert">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
            @endif

            <form class="admin-filter-form" method="GET" action="{{ route('admin.partners.index') }}">
                <label class="visually-hidden" for="partnerSearch">Cari mitra</label>
                <input id="partnerSearch" type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Cari usaha, pemilik, username, atau email">
                <label class="visually-hidden" for="partnerStatus">Filter status</label>
                <select id="partnerStatus" name="status" class="form-select">
                    <option value="">Semua status</option>
                    <option value="pending" @selected($status === 'pending')>Menunggu</option>
                    <option value="approved" @selected($status === 'approved')>Disetujui</option>
                    <option value="rejected" @selected($status === 'rejected')>Ditolak</option>
                </select>
                <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i> Cari</button>
                @if ($search !== '' || $status !== null)
                    <a class="btn btn-outline-secondary" href="{{ route('admin.partners.index') }}">Reset</a>
                @endif
            </form>

            <div class="admin-table-card">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Usaha / Pemilik</th>
                                <th>Akun</th>
                                <th>Lokasi</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($partners as $partner)
                                <tr>
                                    <td>
                                        <strong>{{ $partner->partnerProfile->business_name }}</strong>
                                        <small class="d-block text-muted">{{ $partner->partnerProfile->owner_name }}</small>
                                    </td>
                                    <td>
                                        <span class="d-block">{{ $partner->name }}</span>
                                        <small class="text-muted">{{ $partner->email ?? $partner->username }}</small>
                                    </td>
                                    <td>{{ $partner->partnerProfile->district }}</td>
                                    <td>
                                        <span class="admin-status admin-status-{{ $partner->partnerProfile->approval_status }}">
                                            {{ ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$partner->partnerProfile->approval_status] }}
                                        </span>
                                        @if ($partner->partnerProfile->setup_completed_at === null)
                                            <small class="d-block text-muted mt-1">Pengaturan belum lengkap</small>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="admin-row-actions">
                                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.partners.edit', $partner) }}">Edit</a>
                                            @if ($partner->partnerProfile->approval_status !== 'approved' && $partner->partnerProfile->setup_completed_at !== null)
                                                <form method="POST" action="{{ route('admin.partners.approve', $partner->partnerProfile) }}">
                                                    @csrf
                                                    <button class="btn btn-sm btn-success" type="submit">Setujui</button>
                                                </form>
                                            @elseif ($partner->partnerProfile->approval_status !== 'approved')
                                                <span class="text-muted small">Menunggu pengaturan</span>
                                            @endif
                                            @if ($partner->partnerProfile->approval_status !== 'rejected')
                                                <form method="POST" action="{{ route('admin.partners.reject', $partner->partnerProfile) }}" onsubmit="return confirm('Tolak pendaftaran mitra ini?')">
                                                    @csrf
                                                    <button class="btn btn-sm btn-outline-danger" type="submit">Tolak</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="admin-empty-state" colspan="5">Tidak ada mitra yang cocok dengan filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($partners->hasPages())
                    <div class="admin-pagination">{{ $partners->links() }}</div>
                @endif
            </div>
        </div>
    </section>
@endsection
