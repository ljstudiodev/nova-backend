@extends('notifications.notification-base-template')

@section('title', 'Acesso de novo dispositivo')

@section('content')

    <!-- Título -->
    <p style="margin: 0 0 8px 0; font-size: 22px; font-weight: 700; color: #1a1a1a;">
        Novo acesso detectado
    </p>

    <!-- Subtítulo -->
    <p style="margin: 0 0 24px 0; font-size: 15px; color: #555555;">
        Identificamos um acesso à sua conta a partir de um dispositivo ou localização não reconhecida.
        Confira os detalhes abaixo:
    </p>

    <!-- Card de detalhes -->
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%"
           style="margin: 0 0 28px 0; background-color: #fff8f0; border: 1px solid #ffe0b2; border-radius: 6px;">
        <tr>
            <td style="padding: 20px 24px;">

                <p style="margin: 0 0 4px 0; font-size: 11px; font-weight: 600; text-transform: uppercase;
                           letter-spacing: 1px; color: #aaaaaa;">
                    Endereço IP
                </p>
                <p style="margin: 0; font-size: 16px; font-weight: 600; font-family: monospace; color: #1a1a1a;">
                    {{ $ip_address }}
                </p>

            </td>
        </tr>
    </table>

    <!-- Texto de ação -->
    <p style="margin: 0 0 20px 0; font-size: 15px; color: #555555;">
        Se foi você, não há nada a fazer. Se não reconhece este acesso, recomendamos que redefina sua senha imediatamente.
    </p>

    <!-- Botão de ação -->
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin: 0 0 24px 0;">
        <tr>
            <td style="border-radius: 6px; background-color: #c62828;">
                <a href="{{ $action_url }}"
                   target="_blank"
                   style="display: inline-block; padding: 12px 28px; font-size: 15px; font-weight: 600; color: #ffffff; text-decoration: none; border-radius: 6px;">
                    Proteger minha conta
                </a>
            </td>
        </tr>
    </table>

    <!-- Aviso -->
    <p style="margin: 0; font-size: 13px; color: #aaaaaa;">
        Se você reconhece este acesso, pode ignorar este e-mail com segurança.
    </p>

@endsection
