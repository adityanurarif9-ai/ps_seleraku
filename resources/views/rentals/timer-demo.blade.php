@extends('rentals.layout')
@section('title', __('Demo timer 10 detik'))
@section('content')
<a class="rs-back" href="{{ route('reservations.index') }}">← {{ __('Rental Saya') }}</a>
<header class="rs-heading"><div><p class="rs-eyebrow">{{ __('UJI DEMO') }}</p><h1>{{ __('Demo timer 10 detik') }}</h1><p>{{ __('Uji hitung mundur dan alarm tanpa membuat reservasi atau mengubah sesi rental.') }}</p></div><span class="rs-tag">{{ __('Tanpa biaya') }}</span></header>
<section id="rs-live-rental" class="rs-panel rs-demo-timer" data-demo-timer data-alert-owner="true" data-reservation-id="timer-demo">
<div><p class="rs-eyebrow">{{ __('TIMER DEMO') }}</p><strong class="rs-clock" data-rs-clock>00:00:10</strong><p class="rs-help" data-demo-status role="status">{{ __('Aktifkan suara bila diperlukan, lalu tekan Mulai demo.') }}</p><button type="button" class="rs-primary" data-demo-start>{{ __('Mulai demo 10 detik') }}</button></div>
<div class="rs-alarm-controls"><button class="rs-primary" type="button" data-alarm-enable aria-pressed="false">{{ __('Aktifkan suara & notifikasi') }}</button><label for="demo-volume">{{ __('Volume alarm') }}</label><input id="demo-volume" type="range" min="0.1" max="1" step="0.05" value="0.85" data-alarm-volume><button class="rs-link" type="button" data-alarm-test>{{ __('Uji suara') }}</button><p class="rs-help" data-alarm-status role="status">{{ __('Alarm berbunyi setelah suara diaktifkan. Volume mengikuti pengaturan perangkat.') }}</p></div></section>
<dialog id="rs-timeup-dialog" class="rs-timeup-dialog" aria-labelledby="demo-timeup-title"><div class="rs-timeup-symbol" aria-hidden="true">!</div><h2 id="demo-timeup-title">{{ __('Waktu bermainmu habis.') }}</h2><p>{{ __('Demo 10 detik selesai. Tidak ada sesi rental yang diubah.') }}</p><button type="button" class="rs-primary" data-alarm-stop>{{ __('Mengerti, hentikan alarm') }}</button></dialog>
<script src="{{ \App\Support\SiteAsset::url('timer-demo.js') }}" defer></script>
@endsection
