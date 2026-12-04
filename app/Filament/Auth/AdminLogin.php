<?php

namespace App\Filament\Auth;

use Filament\Actions\Action;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Filament\Schemas\Components\Component;

class AdminLogin extends Login
{
    public function mount(): void
    {
        if (Filament::auth()->user()?->is_admin) {
            $this->redirect(Filament::getUrl());

            return;
        }

        $this->form->fill();
    }

    public function getHeading(): string
    {
        return __('Masuk sebagai admin');
    }

    public function getTitle(): string
    {
        return __('Login Admin');
    }

    public function getSubheading(): ?string
    {
        return __('Kelola reservasi, waktu main, konsol, dan menu kedai.');
    }

    protected function getEmailFormComponent(): Component
    {
        return parent::getEmailFormComponent()->label(__('Email admin'));
    }

    protected function getPasswordFormComponent(): Component
    {
        return parent::getPasswordFormComponent()->label(__('Kata sandi'));
    }

    protected function getRememberFormComponent(): Component
    {
        return parent::getRememberFormComponent()->label(__('Ingat saya'));
    }

    protected function getAuthenticateFormAction(): Action
    {
        return parent::getAuthenticateFormAction()->label(__('Masuk ke dashboard'));
    }

    protected function getFormActions(): array
    {
        return [
            $this->getAuthenticateFormAction(),
            Action::make('playerLogin')->label(__('Kembali ke login pemain'))->url(route('login'))->color('gray')->link(),
        ];
    }
}
