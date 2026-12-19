@extends('layouts.admin')

@section('title', 'Edit Pelanggan - SurabayaPrint')

@section('content')
    <section class="admin-page">
        <div class="container admin-form-container">
            <header class="admin-page-header">
                <div>
                    <span class="admin-eyebrow">Manajemen akun</span>
                    <h1>Edit Pelanggan</h1>
                    <p>Perbarui informasi akun {{ $customer->name ?? $customer->username }}.</p>
                </div>
                <a class="btn btn-outline-secondary" href="{{ route('admin.customers.index') }}">Kembali</a>
            </header>

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form class="admin-form-card" method="POST" action="{{ route('admin.customers.update', $customer) }}">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="name">Nama pelanggan</label>
                        <input class="form-control" id="name" name="name" value="{{ old('name', $customer->name) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="username">Username</label>
                        <input class="form-control" id="username" name="username" value="{{ old('username', $customer->username) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control" id="email" name="email" type="email" value="{{ old('email', $customer->email) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="phone">Nomor HP</label>
                        <input class="form-control" id="phone" name="phone" value="{{ old('phone', $customer->phone) }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="address">Alamat lengkap</label>
                        <textarea class="form-control" id="address" name="address" rows="3">{{ old('address', $customer->address) }}</textarea>
                    </div>
                </div>

                <div class="admin-form-actions">
                    <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </section>
@endsection
