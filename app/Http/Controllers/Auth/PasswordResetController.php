<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Auth\Events\PasswordReset;

class PasswordResetController extends Controller
{
    public function showForgot()
    {
        return view('auth.forgot');
    }

    /** Messages du réinitialisateur de mot de passe (la langue de l'application n'a pas de traduction française). */
    protected function message(string $status): string
    {
        return [
            Password::RESET_LINK_SENT => 'Un lien de réinitialisation a été envoyé à votre adresse e-mail.',
            Password::INVALID_USER    => "Aucun compte ne correspond à cette adresse e-mail.",
            Password::RESET_THROTTLED => 'Veuillez patienter une minute avant de refaire une demande.',
            Password::INVALID_TOKEN   => 'Ce lien de réinitialisation est invalide ou a expiré. Refaites une demande.',
            Password::PASSWORD_RESET  => 'Mot de passe réinitialisé avec succès.',
        ][$status] ?? __($status);
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        try {
            $status = Password::sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            // serveur de messagerie injoignable ou mal configuré : message clair plutôt qu'une page d'erreur
            Log::error('Échec envoi du lien de réinitialisation : ' . $e->getMessage());

            return back()->withErrors([
                'email' => "L'envoi de l'e-mail est momentanément impossible. Réessayez plus tard ou contactez un administrateur.",
            ])->withInput();
        }

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('success', $this->message($status));
        }

        return back()->withErrors(['email' => $this->message($status)])->withInput();
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset', [
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token'                 => 'required',
            'email'                 => 'required|email',
            'password'              => 'required|min:8|confirmed',
            'password_confirmation' => 'required',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password'       => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')
                ->with('success', 'Mot de passe réinitialisé avec succès. Vous pouvez vous connecter.');
        }

        return back()->withErrors(['email' => $this->message($status)])->withInput();
    }
}
