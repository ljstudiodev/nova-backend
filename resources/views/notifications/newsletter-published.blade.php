@extends('notifications.notification-base-template')

@section('title', $newsletter->title)

@section('content')

    <!-- Título -->
    <p style="margin: 0 0 8px 0; font-size: 22px; font-weight: 700; color: #1a1a1a;">
        {{ $newsletter->title }}
    </p>

    <!-- Divisor -->
    <hr style="border: none; border-top: 1px solid #e8e8e8; margin: 16px 0 20px 0;">

    <!-- Conteúdo da newsletter -->
    <div style="font-size: 15px; color: #444444; line-height: 1.8; margin: 0 0 28px 0;">
        {!! $newsletter->content !!}
    </div>

    @if($newsletter->media_path)
        <!-- Mídia anexada -->
        <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%"
               style="margin: 0 0 28px 0; background-color: #f9f9f9; border: 1px solid #e8e8e8; border-radius: 6px;">
            <tr>
                <td style="padding: 16px 24px;">
                    <p style="margin: 0 0 8px 0; font-size: 13px; color: #888888;">
                        Esta edição conta com um conteúdo especial disponível na plataforma.
                    </p>
                </td>
            </tr>
        </table>
    @endif

    <!-- Botão de ação -->
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin: 0 0 24px 0;">
        <tr>
            <td style="border-radius: 6px; background-color: #1a1a1a;">
                <a href="{{ $action_url }}"
                   target="_blank"
                   style="display: inline-block; padding: 12px 28px; font-size: 15px; font-weight: 600; color: #ffffff; text-decoration: none; border-radius: 6px;">
                    Ler na plataforma
                </a>
            </td>
        </tr>
    </table>

    <!-- Aviso -->
    <p style="margin: 0; font-size: 13px; color: #aaaaaa;">
        Você está recebendo este e-mail porque assina nossa newsletter.
    </p>

@endsection
