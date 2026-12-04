@if(request()->routeIs('filament.admin.resources.play-sessions.index'))
<section id="rs-live-rental" data-alert-owner="true" data-reservation-id="admin-session-watch" data-demo-timer data-admin-session-watch="{{ route('admin.session-alerts') }}" style="padding:1rem 1.25rem;margin:0 0 1rem;border:1px solid #cbd5e1;border-radius:12px;background:#fff;color:#16335b">
<h2 style="font-size:1rem;font-weight:700">{{ __("Peringatan waktu bermain") }}</h2>
<p data-admin-expired-empty>{{ __("Memeriksa sesi dari server…") }}</p><ul data-admin-expired-list style="color:#b42318;font-weight:600"></ul>
<p data-admin-watch-status style="font-size:.8rem;margin-top:.5rem"></p>
<button type="button" data-alarm-test style="font-weight:600;margin-top:.5rem">{{ __("Uji alarm") }}</button><p data-alarm-status style="font-size:.8rem">{{ __("Alarm disiapkan otomatis saat halaman digunakan.") }}</p>
</section>
<dialog id="rs-timeup-dialog" style="width:min(92vw,480px);padding:1.5rem;border:1px solid #cbd5e1;border-radius:16px;background:white;color:#16335b;margin:auto">
<h2 style="font-size:1.3rem;font-weight:700">{{ __("Waktu bermain habis") }}</h2><p data-admin-timeup-description style="margin:1rem 0"></p><button data-alarm-stop type="button" style="padding:.75rem 1rem;background:#16335b;color:white;border-radius:8px">{{ __("Mengerti, hentikan alarm") }}</button></dialog>
<script src="{{ \App\Support\SiteAsset::url('rental-alert.js') }}" defer></script><script src="{{ \App\Support\SiteAsset::url('admin-rental-alert.js') }}" defer></script>
@endif
