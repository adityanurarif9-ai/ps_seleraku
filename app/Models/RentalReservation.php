<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RentalReservation extends Model
{
    public const LABELS = ['pending' => 'Menunggu konfirmasi', 'confirmed' => 'Dikonfirmasi', 'playing' => 'Sedang bermain', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan', 'rejected' => 'Ditolak'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['requires_identity_check' => 'boolean', 'pickup_verified_at' => 'immutable_datetime', 'unit_number' => 'integer', 'starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'duration_minutes' => 'integer', 'unit_rate' => 'integer', 'total_price' => 'integer'];
    }

    protected static function booted(): void
    {
        static::updated(function (self $reservation) {
            if ($reservation->wasChanged('status') && in_array($reservation->status, ['completed', 'cancelled', 'rejected'])) {
                $reservation->identity()->delete();
            }
        });
    }

    public function identity()
    {
        return $this->hasOne(RentalIdentity::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function catalogItem(): BelongsTo
    {
        return $this->belongsTo(CatalogItem::class)->withTrashed();
    }

    public function playSession(): BelongsTo
    {
        return $this->belongsTo(PlaySession::class);
    }

    public function extensions(): HasMany
    {
        return $this->hasMany(RentalExtensionRequest::class);
    }

    public function paymentReady(): bool
    {
        return ! config('payments.demo_enabled') || $this->testPayment?->status === 'simulated_paid';
    }

    public function statusLabel(): string
    {
        if ($this->status === 'pending' && ! $this->paymentReady()) {
            return __('Menunggu pembayaran demo');
        }
        if ($this->status === 'playing' && $this->playSession?->displayStatus() === 'expired') {
            return __('Waktu habis');
        }
        if ($this->status === 'playing' && $this->playSession?->status === 'paused') {
            return __('Sedang dijeda');
        }

        return __(self::LABELS[$this->status] ?? $this->status);
    }

    public function timerSeconds(): int
    {
        if (in_array($this->status, ['pending', 'confirmed'])) {
            return max(0, $this->duration_minutes * 60);
        }

        return $this->status === 'playing' ? ($this->playSession?->remaining() ?? 0) : 0;
    }

    public function timerRunning(): bool
    {
        return $this->status === 'playing' && $this->playSession?->status === 'running' && $this->timerSeconds() > 0;
    }

    public function timerHint(): string
    {
        return match ($this->status) {
            'pending' => $this->paymentReady() ? __('Pembayaran demo selesai. Tunggu admin mengonfirmasi dan memulai sesi. Durasi belum berkurang.') : __('Bayar demo dahulu. Durasi belum berkurang dan baru dihitung saat admin memulai sesi.'),
            'confirmed' => __('Reservasi disetujui. Saat kamu siap bermain, admin akan memulai sesi dan hitung mundur berjalan otomatis.'),
            'playing' => $this->timerSeconds() === 0 ? __('Waktu habis. Hubungi admin untuk menyelesaikan sesi.') : ($this->timerRunning() ? __('Timer sedang berjalan.') : __('Timer dijeda oleh admin.')),
            'completed' => __('Sesi sudah selesai. Terima kasih sudah bermain.'),
            default => __('Reservasi tidak aktif. Timer tidak berjalan.'),
        };
    }

    public function journey(): array
    {
        if (in_array($this->status, ['cancelled', 'rejected'])) {
            return ['step'=>0, 'title'=>__('Reservasi tidak aktif'), 'message'=>__('Pesanan ini tidak akan memulai timer. Kembali ke Rental Saya untuk melihat pesanan lain atau membuat reservasi baru.')];
        }
        if ($this->status === 'completed') {
            return ['step'=>5, 'title'=>__('Rental selesai'), 'message'=>__('Rincian dan struk rental tersedia di bawah. Kamu bisa membuat reservasi baru dari Rental Saya.')];
        }
        if ($this->status === 'playing') {
            return ['step'=>4, 'title'=>$this->timerSeconds() === 0 ? __('Waktu habis') : __('Pantau waktu mainmu'), 'message'=>$this->timerSeconds() === 0 ? $this->timerHint() : __('Biarkan halaman ini terbuka untuk melihat sisa waktu. Aktifkan alarm jika ingin diberi tahu saat waktu habis.')];
        }
        if (! $this->paymentReady()) {
            return ['step'=>2, 'title'=>__('Selesaikan pembayaran demo'), 'message'=>__('Jadwal tersimpan. Lanjutkan pembayaran demo agar pesanan bisa diproses admin.')];
        }
        if ($this->status === 'confirmed') {
            return $this->mode === 'daily'
                ? ['step'=>3, 'title'=>__('Siapkan pengambilan konsol'), 'message'=>__('Bawa identitas asli dan jaminan ke tempat rental. Admin memeriksa persyaratan sebelum memulai sewa.')]
                : ['step'=>3, 'title'=>__('Datang sesuai jadwal'), 'message'=>__('Admin sudah menyetujui jadwal. Saat kamu siap, minta admin memulai sesi. Timer akan berjalan otomatis.')];
        }

        return ['step'=>3, 'title'=>__('Tunggu konfirmasi admin'), 'message'=>__('Pembayaran demo selesai. Cek status di halaman ini; kamu tidak perlu membuat pesanan lagi.')];
    }

    public function reference(): string
    {
        return 'PS-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function priceLabel(): string
    {
        return 'Rp'.number_format($this->total_price, 0, ',', '.');
    }

    public function testPayment()
    {
        return $this->hasOne(TestPayment::class, 'rental_reservation_id');
    }
}
