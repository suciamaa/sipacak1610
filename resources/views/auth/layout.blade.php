@extends('layouts.app')
@push('styles')
<link href="{{ asset('assets/css/sipacak-auth.css') }}?v={{ @filemtime(public_path('assets/css/sipacak-auth.css')) }}" rel="stylesheet">
@endpush
{{--
    Kerangka halaman auth: identitas di atas, satu kartu di tengah, semuanya rata tengah.
    Section: title, heading, subheading (opsional), auth_body, wide (opsional: 'true' untuk form lebar)
--}}
@section('content')
<div class="auth-page">
    <div class="auth-wrap @hasSection('wide') is-wide @endif">
        <a class="auth-brand" href="{{ route('login') }}">
            <span class="auth-brand-logo"><img src="{{ asset('assets/images/logo-bps.svg') }}" alt="Logo BPS"></span>
            <strong class="brand-wordmark"><span class="brand-si">SI</span><span class="brand-pa">PA</span><span class="brand-cak">CAK</span></strong>
            <span class="auth-brand-desc">Sistem Laporan Lapangan dan Administrasi Cepat Akurat</span>
            <span class="auth-brand-org brand-org-black">BPS Kabupaten Ogan Ilir</span>
        </a>
        <div class="auth-main">
        <section class="auth-card" aria-labelledby="auth-title">
            <header class="auth-head">
                <h1 id="auth-title">@yield('heading')</h1>
                @hasSection('subheading')<p>@yield('subheading')</p>@endif
            </header>
            @include('auth.partials.notice')
            @yield('auth_body')
        </section>
        <p class="auth-foot">© {{ date('Y') }} BPS Kabupaten Ogan Ilir</p>
        </div>
    </div>
</div>
@endsection
