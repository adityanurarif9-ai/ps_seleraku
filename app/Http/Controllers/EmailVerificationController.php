<?php

namespace App\Http\Controllers;

use App\Services\VerificationMailer;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    public function notice(Request $request, VerificationMailer $mailer)
    {
        if ($request->user()->hasVerifiedEmail() || $request->user()->is_admin || !config('auth.email_verification_required')) {
            return redirect()->to($request->user()->is_admin ? url('/admin') : route('home-page'));
        }
        return response()->view('verify-email', ['mailReady'=>$mailer->configured()])->header('Cache-Control','no-store, private');
    }

    public function resend(Request $request, VerificationMailer $mailer)
    {
        if ($request->user()->hasVerifiedEmail()) return redirect()->route('home-page');
        return redirect()->route('verification.notice')->with('verification_status',$mailer->send($request->user()));
    }

    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();
        $request->session()->forget('url.intended');
        return redirect()->route('home-page')->with('success',__('Email berhasil diverifikasi. Akunmu siap digunakan.'));
    }
}
