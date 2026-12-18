@extends('notifications.notification-base-template')

@section('title', 'Ative sua conta')

@section('content')

    <!-- Título -->
    <p style="margin: 0 0 8px 0; font-size: 22px; font-weight: 700; color: #1a1a1a">
        Bem-vindo! Ative sua conta
    </p>

    <!-- Subtítulo -->
    <p style="margin: 0 0 24px 0; font-size: 15px; color: #555555;">
        Estamos felizes em ter você por aqui. Para começar, confirme seu endereço de e-mail clicando no botão abaixo.
    </p>

    <!-- Botão de ação -->
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin: 0 0 28px 0;">
        <tr>
            <td style="border-radius: 6px; background-color: #1a1a1a;">
                <a href="{{ '$action_url' }}"
                   target="_blank"
                   style="display: inline-block; padding: 12px 28px; font-size: 15px; font-weight: 600; color: #ffffff; text-decoration: none; border-radius: 6px;">
                    Ativar minha conta
                </a>
            </td>
        </tr>
    </table>

    <!-- Token de ativação -->
    <p style="margin: 0 0 8px 0; font-size: 13px; color: #888888;">
        Ou use o token de ativação manualmente:
    </p>
    <p style="margin: 0 0 24px 0; display: inline-block; background-color: #f4f4f4; border: 1px solid #e0e0e0;
              border-radius: 4px; padding: 8px 14px; font-size: 14px; font-family: monospace; color: #333333;
              letter-spacing: 1px;">
        {{ '$activation_token' }}
    </p>

    <!-- Aviso -->
    <p style="margin: 0; font-size: 13px; color: #aaaaaa;">
        Se você não criou uma conta, ignore este e-mail com segurança.
    </p>

@endsection
