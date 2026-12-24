<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    /** Judul halaman login kustom untuk aplikasi PD Ronald Gordyn. */
    public function getHeading(): string | Htmlable | null
    {
        if (filled($this->userUndertakingMultiFactorAuthentication)) {
            return parent::getHeading();
        }

        return 'PD Ronald Gordyn';
    }

    /** Subjudul halaman login dengan petunjuk masuk menggunakan kredensial admin. */
    public function getSubheading(): string | Htmlable | null
    {
        if (filled($this->userUndertakingMultiFactorAuthentication)) {
            return parent::getSubheading();
        }

        return 'Masuk dengan email dan kata sandi dari admin';
    }

    /** Menonaktifkan logo bawaan Filament pada halaman login. */
    public function hasLogo(): bool
    {
        return false;
    }

    /** Field input email dengan label dan placeholder bahasa Indonesia. */
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('Email')
            ->email()
            ->required()
            ->autocomplete('username')
            ->autofocus();
    }

    /** Field input kata sandi dengan opsi tampilkan/sembunyikan. */
    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label('Kata sandi')
            ->password()
            ->revealable()
            ->autocomplete('current-password')
            ->required();
    }

    /** Checkbox opsi "Ingat saya" untuk sesi login. */
    protected function getRememberFormComponent(): Component
    {
        return Checkbox::make('remember')
            ->label('Ingat saya');
    }

    /** Tombol aksi masuk dengan label dan ukuran kustom. */
    protected function getAuthenticateFormAction(): \Filament\Actions\Action
    {
        return parent::getAuthenticateFormAction()
            ->label('Masuk')
            ->size('lg');
    }

    /** Pesan validasi gagal login dalam bahasa Indonesia. */
    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.email' => 'Email atau kata sandi belum cocok. Periksa lagi, lalu coba masuk.',
        ]);
    }
}
