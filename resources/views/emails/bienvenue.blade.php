<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bienvenue sur Espace DIVA</title>
</head>
<body style="margin:0;padding:0;background:#f4f1fa;font-family:'Segoe UI',Arial,sans-serif">

    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f1fa;padding:40px 0">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 4px 24px rgba(123,63,160,.12)">

                    {{-- Header --}}
                    <tr>
                        <td style="background:linear-gradient(135deg,#7B3FA0 0%,#9b59c0 100%);padding:40px 40px 32px">
                            <table width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td>
                                        <div style="display:inline-block;width:48px;height:48px;background:rgba(255,255,255,.2);border-radius:12px;text-align:center;line-height:48px;font-size:26px;font-weight:800;color:#fff;margin-bottom:16px">D</div>
                                        <h1 style="margin:0;color:#ffffff;font-size:24px;font-weight:700;letter-spacing:-.3px">Espace DIVA</h1>
                                        <p style="margin:4px 0 0;color:rgba(255,255,255,.75);font-size:13px">Système de gestion</p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:40px">

                            <h2 style="margin:0 0 8px;color:#1a1a2e;font-size:20px;font-weight:700">
                                Bienvenue, {{ $user->first_name }} !
                            </h2>
                            <p style="margin:0 0 28px;color:#6b7280;font-size:15px;line-height:1.6">
                                Votre compte sur <strong>Espace DIVA</strong> a été créé avec succès.
                                Voici vos identifiants pour vous connecter.
                            </p>

                            {{-- Credentials card --}}
                            <table width="100%" cellpadding="0" cellspacing="0" style="background:#faf5ff;border:1.5px solid #e9d8fd;border-radius:10px;margin-bottom:28px">
                                <tr>
                                    <td style="padding:24px 28px">
                                        <p style="margin:0 0 4px;font-size:11px;text-transform:uppercase;letter-spacing:.8px;color:#9333ea;font-weight:600">Vos identifiants</p>
                                        <table width="100%" cellpadding="0" cellspacing="0" style="margin-top:16px">
                                            <tr>
                                                <td style="padding:10px 0;border-bottom:1px solid #ede9fe">
                                                    <span style="font-size:12px;color:#9ca3af;display:block;margin-bottom:3px">Adresse email</span>
                                                    <span style="font-size:15px;font-weight:600;color:#1a1a2e">{{ $user->email }}</span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding:10px 0">
                                                    <span style="font-size:12px;color:#9ca3af;display:block;margin-bottom:3px">Mot de passe temporaire</span>
                                                    <span style="font-size:18px;font-weight:700;color:#7B3FA0;font-family:monospace;letter-spacing:2px;background:#f3ebfa;padding:4px 12px;border-radius:6px;display:inline-block">{{ $plainPassword }}</span>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            {{-- CTA --}}
                            <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:28px">
                                <tr>
                                    <td align="center">
                                        <a href="{{ route('login') }}"
                                           style="display:inline-block;background:linear-gradient(135deg,#7B3FA0,#9b59c0);color:#ffffff;text-decoration:none;padding:14px 36px;border-radius:8px;font-size:15px;font-weight:600;letter-spacing:.2px">
                                            Se connecter →
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            {{-- Warning --}}
                            <table width="100%" cellpadding="0" cellspacing="0" style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;margin-bottom:8px">
                                <tr>
                                    <td style="padding:14px 18px">
                                        <p style="margin:0;font-size:13px;color:#92400e;line-height:1.5">
                                            <strong>⚠ Important :</strong> Ce mot de passe est temporaire.
                                            Pensez à le modifier dès votre première connexion depuis votre profil.
                                        </p>
                                    </td>
                                </tr>
                            </table>

                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background:#faf5ff;padding:20px 40px;border-top:1px solid #ede9fe">
                            <p style="margin:0;font-size:12px;color:#9ca3af;text-align:center;line-height:1.6">
                                Cet email a été envoyé automatiquement par <strong class="text-primary" >Espace DIVA</strong>.<br>
                                Si vous n'êtes pas concerné(e), ignorez ce message.
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>

</body>
</html>
