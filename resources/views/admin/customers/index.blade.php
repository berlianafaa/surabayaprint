@extends('layouts.admin')

@section('title', 'Kelola Pelanggan - SurabayaPrint')

@section('content')
    <section class="admin-page">
        <div class="container">
            <header class="admin-page-header">
                <div>
                    <span class="admin-eyebrow">Manajemen akun</span>
                    <h1>Kelola Pelanggan</h1>
                    <p>Cari dan perbarui data akun pelanggan.</p>
                </div>
                <span class="admin-count">{{ number_format($customers->total()) }} akun</span>
            </header>

            @if (session('success'))
                <div class="alert alert-success" role="alert">{{ session('success') }}</div>
            @endif

            <form class="admin-filter-form" method="GET" action="{{ route('admin.customers.index') }}">
                <label class="visually-hidden" for="customerSearch">Cari pelanggan</label>
                <input id="customerSearch" type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Cari nama, username, atau email">
                <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i> Cari</button>
                @if ($search !== '')
                    <a class="btn btn-outline-secondary" href="{{ route('admin.customers.index') }}">Hapus pencarian</a>
                @endif
            </form>

            <div class="admin-table-card">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Pelanggan</th>
                                <th>Kontak</th>
                                <th>Terdaftar</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($customers as $customer)
                                <tr>
                                    <td>
                                        <strong>{{ $customer->name ?? 'Nama belum diisi' }}</strong>
                                        <small class="d-block text-muted">{{ $customer->username ?? 'Tanpa username' }}</small>
                                    </td>
                                    <td>
                                        <span class="d-block">{{ $customer->email ?? 'Tanpa email' }}</span>
                                        <small class="text-muted">{{ $customer->phone ?? 'Tanpa nomor HP' }}</small>
                                    </td>
                                    <td>{{ $customer->created_at?->format('d M Y') ?? '—' }}</td>
                                    <td>
                                        <div class="admin-row-actions">
                                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.customers.edit', $customer) }}">Edit</a>
                                            <form method="POST" action="{{ route('admin.customers.destroy', $customer) }}" onsubmit="return confirm('Nonaktifkan akun ini? Riwayat pesanan tetap disimpan.')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" type="submit">Nonaktifkan</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="admin-empty-state" colspan="4">Tidak ada pelanggan yang cocok dengan pencarian.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($customers->hasPages())
                    <div class="admin-pagination">{{ $customers->links() }}</div>
                @endif
            </div>
        </div>
    </section>
@endsection
