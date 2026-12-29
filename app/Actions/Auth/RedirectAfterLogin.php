<?php

namespace App\Actions\Auth;

use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Sambutan dan tujuan setelah login; dipakai bersama oleh login password dan SSO. */
class RedirectAfterLogin
{
    public function __invoke(Request $request, User $user): RedirectResponse
    {
        $request->session()->flash('welcome_toast', $user->name);

        if (! $user->isAdmin() && ! $user->isKetuaTim()) {
            return redirect()->route('dashboard');
        }

        Notification::make()
            ->title('Selamat Datang')
            ->body("Selamat datang, {$user->name}!")
            ->success()
            ->send();

        return redirect('/admin');
    }
}
