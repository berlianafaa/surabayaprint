@extends('layouts.admin')

@section('title', 'Edit Mitra - SurabayaPrint')

@section('content')
    <section class="admin-page">
        <div class="container admin-form-container">
            <header class="admin-page-header">
                <div>
                    <span class="admin-eyebrow">Manajemen akun</span>
                    <h1>Edit Mitra</h1>
                    <p>Perbarui informasi akun dan usaha {{ $partner->partnerProfile->business_name }}.</p>
                </div>
                <a class="btn btn-outline-secondary" href="{{ route('admin.partners.index') }}">Kembali</a>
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

            <form class="admin-form-card" method="POST" action="{{ route('admin.partners.update', $partner) }}">
                @csrf
                @method('PUT')

                <h2 class="admin-form-section-title">Akun Mitra</h2>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="name">Nama pemilik</label>
                        <input class="form-control" id="name" name="name" value="{{ old('name', $partner->name) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="username">Username</label>
                        <input class="form-control" id="username" name="username" value="{{ old('username', $partner->username) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control" id="email" name="email" type="email" value="{{ old('email', $partner->email) }}">
                    </div>
                </div>

                <div class="admin-form-divider"></div>
                <h2 class="admin-form-section-title">Informasi Usaha</h2>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="business_name">Nama usaha</label>
                        <input class="form-control" id="business_name" name="business_name" value="{{ old('business_name', $partner->partnerProfile->business_name) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="owner_name">Nama pemilik / pengelola</label>
                        <input class="form-control" id="owner_name" name="owner_name" value="{{ old('owner_name', $partner->partnerProfile->owner_name) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="phone">Nomor HP / WhatsApp</label>
                        <input class="form-control" id="phone" name="phone" value="{{ old('phone', $partner->partnerProfile->phone) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="district">Kecamatan</label>
                        <input class="form-control" id="district" name="district" value="{{ old('district', $partner->partnerProfile->district) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="operating_hours">Jam operasional</label>
                        <input class="form-control" id="operating_hours" name="operating_hours" value="{{ old('operating_hours', $partner->partnerProfile->operating_hours) }}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="business_address">Alamat usaha</label>
                        <textarea class="form-control" id="business_address" name="business_address" rows="3" required>{{ old('business_address', $partner->partnerProfile->business_address) }}</textarea>
                    </div>
                </div>

                <div class="admin-form-actions">
                    <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </section>
@endsection
