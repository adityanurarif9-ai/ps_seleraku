<!doctype html>
<html lang="{{ app()->getLocale() }}"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="theme-color" content="#0a0d25"><meta name="robots" content="noindex,nofollow">
<title>{{ __('Verifikasi email · PS Seleraku') }}</title>
@include('partials.performance-head', ['authPage'=>true])
@include('partials.pwa-head', ['authPage'=>true])
</head><body>@include('partials.pwa-loading')
<main class="login-page"><section class="intro" aria-labelledby="intro-title"><div class="intro-content">
<a class="brand" href="{{ route('login') }}"><img src="{{ \App\Support\SiteAsset::url('logo-ps-seleraku-transparent.png') }}" alt="PS Seleraku" width="2172" height="724"></a>
<h1 id="intro-title">{{ __('Satu langkah lagi.') }}<br><span>{{ __('Verifikasi emailmu.') }}</span></h1>
<p>{{ __('Konfirmasikan email sebelum memesan konsol dan memakai akunmu.') }}</p></div></section>
<section class="form-side" aria-labelledby="verify-title"><div class="auth-stack"><div class="login-card">
<h2 id="verify-title">{{ __('PERIKSA EMAILMU') }}</h2><p class="subtitle">{{ __('Alamat akun:') }} <strong style="overflow-wrap:anywhere">{{ auth()->user()->email }}</strong></p>
@php($delivery = session('verification_status'))
@if(!$mailReady || $delivery === 'not-configured')
<p class="error" role="alert">{{ __('Pengiriman email belum diaktifkan pengelola. Akunmu tersimpan, tetapi belum terverifikasi. Coba lagi setelah layanan email siap.') }}</p>
@elseif($delivery === 'failed')
<p class="error" role="alert">{{ __('Email belum dapat dikirim. Tunggu satu menit, lalu coba lagi. Akunmu tetap tersimpan.') }}</p>
@elseif($delivery === 'throttled')
<p class="notice" role="status">{{ __('Tunggu satu menit sebelum mengirim ulang email.') }}</p>
@elseif($delivery === 'sent')
<p class="notice" role="status">{{ __('Tautan verifikasi sudah dikirim. Periksa kotak masuk, Spam, atau Promosi di Gmail.') }}</p>
@endif
<p>{{ __('Buka email dari PS Seleraku, lalu tekan Verifikasi email saya. Tautannya berlaku 60 menit. Jika terbuka di browser lain, masuk menggunakan akun yang sama.') }}</p>
<form class="login-form" action="{{ route('verification.send') }}" method="post">@csrf<button class="submit" type="submit" @disabled(!$mailReady)>{{ __('Kirim ulang email verifikasi') }}</button></form>
<p class="field-help">{{ __('Sudah klik tautannya?') }} <a href="{{ route('verification.notice') }}">{{ __('Periksa status verifikasi') }}</a></p>
<form action="{{ route('logout') }}" method="post" class="login-form">@csrf<button type="submit" class="text-button">{{ __('Keluar / gunakan akun lain') }}</button></form>
</div></div></section></main></body></html>
