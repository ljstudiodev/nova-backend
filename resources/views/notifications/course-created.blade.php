@extends('notifications.notification-base-template')

@section('title', 'Novo curso disponível')

@section('content')

    <!-- Título -->
    <p style="margin: 0 0 8px 0; font-size: 22px; font-weight: 700; color: #1a1a1a;">
        Novo curso disponível!
    </p>

    <!-- Subtítulo -->
    <p style="margin: 0 0 24px 0; font-size: 15px; color: #555555;">
        Um novo curso acaba de ser publicado na plataforma. Confira os detalhes abaixo:
    </p>

    <!-- Card do curso -->
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%"
           style="margin: 0 0 28px 0; background-color: #f9f9f9; border: 1px solid #e8e8e8; border-radius: 6px;">
        <tr>
            <td style="padding: 20px 24px;">

                <p style="margin: 0 0 4px 0; font-size: 11px; font-weight: 600; text-transform: uppercase;
                           letter-spacing: 1px; color: #aaaaaa;">
                    Curso
                </p>
                <p style="margin: 0 0 16px 0; font-size: 18px; font-weight: 700; color: #1a1a1a;">
                    {{ $course->name }}
                </p>

                @if($course->price > 0)
                    <p style="margin: 0 0 4px 0; font-size: 11px; font-weight: 600; text-transform: uppercase;
                               letter-spacing: 1px; color: #aaaaaa;">
                        Investimento
                    </p>
                    <p style="margin: 0; font-size: 16px; font-weight: 600; color: #1a1a1a;">
                        R$ {{ number_format($course->price, 2, ',', '.') }}
                    </p>
                @else
                    <p style="margin: 0; font-size: 14px; font-weight: 600; color: #2e7d32;">
                        Gratuito
                    </p>
                @endif

            </td>
        </tr>
    </table>

    <!-- Botão de ação -->
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin: 0 0 24px 0;">
        <tr>
            <td style="border-radius: 6px; background-color: #1a1a1a;">
                <a href="{{ $action_url }}"
                   target="_blank"
                   style="display: inline-block; padding: 12px 28px; font-size: 15px; font-weight: 600; color: #ffffff; text-decoration: none; border-radius: 6px;">
                    Ver curso
                </a>
            </td>
        </tr>
    </table>

    <!-- Aviso -->
    <p style="margin: 0; font-size: 13px; color: #aaaaaa;">
        Você está recebendo este e-mail porque está cadastrado em nossa plataforma.
    </p>

@endsection
