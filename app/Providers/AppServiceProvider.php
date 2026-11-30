<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        // E-mail « mot de passe oublié » : en français et au nom de l'application
        ResetPassword::toMailUsing(function ($utilisateur, string $jeton) {
            $lien   = url(route('password.reset', ['token' => $jeton, 'email' => $utilisateur->getEmailForPasswordReset()], false));
            $minutes = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire');

            return (new MailMessage)
                ->subject('Réinitialisation de votre mot de passe — Espace DIVA')
                ->greeting('Bonjour ' . ($utilisateur->first_name ?: '') . ',')
                ->line('Vous recevez cet e-mail car une demande de réinitialisation du mot de passe a été faite pour votre compte Espace DIVA.')
                ->action('Réinitialiser mon mot de passe', $lien)
                ->line("Ce lien est valable {$minutes} minutes et ne peut être utilisé qu'une seule fois.")
                ->line("Si vous n'êtes pas à l'origine de cette demande, ignorez simplement ce message : votre mot de passe ne sera pas modifié.")
                ->salutation('L\'équipe Espace DIVA');
        });
    }
}
