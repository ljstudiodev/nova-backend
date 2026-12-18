@extends('notifications.notification-base-template')

@section('title', 'Nota fiscal emitida')

@section('content')

    <!-- Título -->
    <p style="margin: 0 0 8px 0; font-size: 22px; font-weight: 700; color: #1a1a1a;">
        Sua nota fiscal foi emitida!
    </p>

    <!-- Subtítulo -->
    <p style="margin: 0 0 24px 0; font-size: 15px; color: #555555;">
        A nota fiscal referente à sua compra foi processada com sucesso. Confira o resumo abaixo:
    </p>

    <!-- Card de resumo -->
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%"
           style="margin: 0 0 28px 0; background-color: #f9f9f9; border: 1px solid #e8e8e8; border-radius: 6px;">
        <tr>
            <td style="padding: 20px 24px;">

                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr>
                        <td style="padding: 0 0 12px 0; border-bottom: 1px solid #e8e8e8;">
                            <p style="margin: 0 0 4px 0; font-size: 11px; font-weight: 600; text-transform: uppercase;
                                       letter-spacing: 1px; color: #aaaaaa;">
                                Número da NFe
                            </p>
                            <p style="margin: 0; font-size: 20px; font-weight: 700; color: #1a1a1a;">
                                {{ $numero_nfe }}
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 12px 0 12px 0; border-bottom: 1px solid #e8e8e8;">
                            <p style="margin: 0 0 4px 0; font-size: 11px; font-weight: 600; text-transform: uppercase;
                                       letter-spacing: 1px; color: #aaaaaa;">
                                Valor
                            </p>
                            <p style="margin: 0; font-size: 24px; font-weight: 700; color: #1a1a1a;">
                                R$ {{ number_format($nfse_value, 2, ',', '.') }}
                            </p>
                        </td>
                    </tr>
                    @if(!empty($chave_nfse))
                    <tr>
                        <td style="padding: 12px 0 12px 0; border-bottom: 1px solid #e8e8e8;">
                            <p style="margin: 0 0 4px 0; font-size: 11px; font-weight: 600; text-transform: uppercase;
                                       letter-spacing: 1px; color: #aaaaaa;">
                                Chave de acesso
                            </p>
                            <p style="margin: 0; font-size: 13px; font-family: monospace; color: #1a1a1a; word-break: break-all;">
                                {{ $chave_nfse }}
                            </p>
                        </td>
                    </tr>
                    @endif
                    <tr>
                        <td style="padding: 12px 0 0 0;">
                            <p style="margin: 0; font-size: 13px; color: #888888;">
                                📎 O DANFE (Documento Auxiliar da Nota Fiscal) está anexado a este e-mail.
                            </p>
                        </td>
                    </tr>
                </table>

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
                    Ver minha compra
                </a>
            </td>
        </tr>
    </table>

    <!-- Aviso -->
    <p style="margin: 0; font-size: 13px; color: #aaaaaa;">
        Em caso de dúvidas sobre sua nota fiscal, entre em contato com nosso suporte.
    </p>

@endsection
