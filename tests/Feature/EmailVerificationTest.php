<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\PlayerVerifyEmail;
use App\Services\VerificationMailer;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.email_verification_required'=>true,'mail.default'=>'array','services.turnstile.site_key'=>null,'services.turnstile.secret'=>null]);
        Notification::fake();
    }

    private function register(): User
    {
        $this->post('/register',['name'=>'Pemain Email','email'=>'player@example.test','password'=>'AmanMain2026!','password_confirmation'=>'AmanMain2026!','email_verified_at'=>now()])->assertRedirect(route('verification.notice'));
        return User::where('email','player@example.test')->firstOrFail();
    }

    private function link(User $user, array $params=[], int $minutes=60): string
    {
        return URL::temporarySignedRoute('verification.verify',now()->addMinutes($minutes),array_merge(['id'=>$user->id,'hash'=>sha1($user->email)],$params));
    }

    public function test_registration_sends_signed_email_and_blocks_application_until_verified(): void
    {
        $user=$this->register();
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user,PlayerVerifyEmail::class,function($notification,$channels)use($user){
            $message=$notification->toMail($user);
            $this->assertSame('Verifikasi email PS Seleraku',$message->subject);
            $this->assertStringContainsString('/email/verify/'.$user->id.'/', $message->actionUrl);
            return in_array('mail',$channels);
        });
        foreach(['/home-page','keranjang','/reservasi/baru','/rental-saya','/menu-fnb','/demo-timer'] as $path) $this->get($path)->assertRedirect(route('verification.notice'));
        $this->post('/reservasi',[])->assertRedirect(route('verification.notice'));
        $this->getJson('/keranjang')->assertForbidden();
        $this->assertDatabaseCount('rental_reservations',0);
        $this->get('/email/verify')->assertOk()->assertSee('PERIKSA EMAILMU')->assertHeader('Cache-Control','no-store, private');
    }

    public function test_valid_link_verifies_once_then_opens_home(): void
    {
        Event::fake([Verified::class]);
        $user=$this->register();$url=$this->link($user);
        $this->get($url)->assertRedirect(route('home-page'));
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->get('/home-page')->assertOk();
        $this->get($url)->assertRedirect(route('home-page'));
        Event::assertDispatchedTimes(Verified::class,1);
    }

    public function test_wrong_hash_tampered_signature_and_expired_link_cannot_verify(): void
    {
        $user=$this->register();
        $this->get($this->link($user,['hash'=>str_repeat('a',40)]))->assertForbidden();
        $this->get($this->link($user).'&extra=tampered')->assertForbidden();
        $this->get($this->link($user,[],-1))->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_another_account_and_guest_cannot_consume_verification_link(): void
    {
        $owner=User::factory()->unverified()->create();$url=$this->link($owner);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->unverified()->create())->get($url)->assertForbidden();
        $this->assertNull($owner->fresh()->email_verified_at);
    }

    public function test_resend_is_limited_and_available_again_after_one_minute(): void
    {
        $user=$this->register();
        $this->post(route('verification.send'))->assertSessionHas('verification_status','throttled');
        Notification::assertSentToTimes($user,PlayerVerifyEmail::class,1);
        $this->travel(61)->seconds();
        $this->post(route('verification.send'))->assertSessionHas('verification_status','sent');
        Notification::assertSentToTimes($user,PlayerVerifyEmail::class,2);
    }

    public function test_missing_real_mailer_keeps_account_pending_without_claiming_email_was_sent(): void
    {
        config(['mail.default'=>'log']);
        $user=$this->register();
        $this->assertNull($user->email_verified_at);
        Notification::assertNothingSent();
        $this->get('/email/verify')->assertSee('Pengiriman email belum diaktifkan pengelola.');
        $this->post(route('verification.send'))->assertSessionHas('verification_status','not-configured');
    }

    public function test_transport_failure_does_not_delete_account_or_expose_provider_error(): void
    {
        $user=User::factory()->unverified()->create();
        $user=\Mockery::mock($user)->makePartial();
        $user->shouldReceive('sendEmailVerificationNotification')->once()->andThrow(new \RuntimeException('private provider failure'));
        $this->assertSame('failed',app(VerificationMailer::class)->send($user));
        $this->assertNull(User::findOrFail($user->id)->email_verified_at);
    }

    public function test_unverified_login_goes_to_notice_and_logout_still_works(): void
    {
        $user=User::factory()->unverified()->create(['password'=>'AmanMain2026!']);
        $this->post('/login',['email'=>$user->email,'password'=>'AmanMain2026!'])->assertRedirect(route('verification.notice'));
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_existing_admin_access_and_verified_accounts_are_not_blocked(): void
    {
        $admin=User::factory()->unverified()->create(['is_admin'=>true]);
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->get('/home-page')->assertOk();
        $player=User::factory()->create();
        $this->actingAs($player)->get('/email/verify')->assertRedirect(route('home-page'));
        $this->post(route('verification.send'))->assertRedirect(route('home-page'));
        Notification::assertNothingSent();
    }
}
