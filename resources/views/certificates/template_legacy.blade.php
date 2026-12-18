{{-- resources/views/certificates/template.blade.php --}}
@php
    $dominantColor = $tenant?->dominant_color ?? '#ea4335';
    // Texto legível sobre as faixas coloridas (cabeçalho e rodapé usam a cor dominante)
    $headerTextColor = \App\Support\CertificateLayout::textColorFor($dominantColor);
    $footerTextColor = \App\Support\CertificateLayout::textColorFor($dominantColor);
    $workload = \App\Support\CertificateLayout::workload($course);
    $footerText = \App\Support\CertificateLayout::footerText($tenant);
    $sameSigner = \App\Support\CertificateLayout::sameSigner($instructor ?? null, $supervisor ?? null);
@endphp
    <!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 0; }
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Times New Roman', serif;
            width: 297mm;
            height: 210mm;
            position: relative;
            background: #fff;
            color: #1a1a1a;
        }

        .watermark-layer {
            position: fixed; /* fixed = repete em todas as páginas no DomPDF */
            top: 0; left: 0;
            width: 100%; height: 100%;
            z-index: 0;
        }

        /* Borda decorativa do timbre */
        .watermark-border {
            position: fixed;
            top: 8mm; left: 8mm;
            right: 8mm; bottom: 8mm;
            border: 3px solid {{ $tenant?->dominant_color ?? '#ea4335' }};
            border-radius: 4px;
            z-index: 1;
        }

        .watermark-border::before {
            content: '';
            position: absolute;
            top: 3px; left: 3px; right: 3px; bottom: 3px;
            border: 1px solid {{ $tenant?->secondary_color ?? '#db4437' }};
        }

        /* Faixa de cabeçalho colorida */
        .header-band {
            position: fixed;
            top: 0; left: 0; right: 0;
            height: 18mm;
            background-color: {{ $tenant?->dominant_color ?? '#ea4335' }};
            z-index: 2;
        }

        .header-band-accent {
            position: fixed;
            top: 18mm; left: 0; right: 0;
            height: 3mm;
            background-color: {{ $tenant?->secondary_color ?? '#db4437' }};
            z-index: 2;
        }

        /* Faixa de rodapé */
        .footer-band {
            position: fixed;
            bottom: 0; left: 0; right: 0;
            height: 12mm;
            background-color: {{ $tenant?->dominant_color ?? '#ea4335' }};
            z-index: 2;
        }

        .footer-band-accent {
            position: fixed;
            bottom: 12mm; left: 0; right: 0;
            height: 2mm;
            background-color: {{ $tenant?->secondary_color ?? '#db4437' }};
            z-index: 2;
        }

        /* Marca d'água central (logo/texto fantasma) */
        /* DomPDF não suporta translate(-50%,-50%), centralizamos via margin negativa */
        .watermark-ghost {
            position: fixed;
            top: 50%; left: 50%;
            margin-top: -40mm;
            margin-left: -60mm;
            width: 120mm;
            height: 80mm;
            z-index: 1;
            text-align: center;
        }

        /* Marca d'água diagonal "EXPIRED" (certificado legado)
           DomPDF não suporta translate(-50%,-50%): centralizamos via margin negativa
           e giramos com rotate. position: fixed repete em todas as páginas. */
        .watermark-expired {
            position: fixed;
            top: 50%; left: 50%;
            width: 240mm;
            height: 50mm;
            margin-top: -25mm;
            margin-left: -120mm;
            z-index: 20;
            text-align: center;
            font-family: sans-serif;
            font-size: 110pt;
            font-weight: bold;
            line-height: 50mm;
            letter-spacing: 12px;
            color: #d93025;
            opacity: 0.22;
            transform: rotate(-30deg);
        }

        /* ==========================================
           CONTEÚDO DO CERTIFICADO
           z-index maior que a marca d'água
        ========================================== */
        .content {
            position: relative;
            z-index: 10;
            /* topo: 18mm (header-band) + 3mm (accent) + 5mm (respiro) = 26mm   */
            /* base: 12mm (footer-band) + 2mm (accent) + 4mm (respiro) = 18mm   */
            padding: 26mm 20mm 18mm 20mm;
            /* 210mm (página) - 26mm - 18mm (padding): DomPDF não aplica border-box na altura */
            height: 166mm;
        }

        .org-name {
            color: {{ $headerTextColor }};
            font-size: 14pt;
            font-weight: bold;
            padding: 0 8mm;
            line-height: 18mm; /* alinha verticalmente dentro da header-band de 18mm */
            letter-spacing: 2px;
        }

        .certificate-title {
            text-align: center;
            font-size: 28pt;
            font-weight: bold;
            color: {{ $tenant?->dominant_color ?? '#ea4335' }};
            margin: 8mm 0 4mm;
            letter-spacing: 4px;
            text-transform: uppercase;
        }

        .certificate-subtitle {
            text-align: center;
            font-size: 10pt;
            color: {{ $tenant?->secondary_color ?? '#db4437' }};
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-bottom: 10mm;
        }

        .divider {
            width: 60mm;
            height: 1px;
            background: {{ $tenant?->secondary_color ?? '#db4437' }};
            margin: 0 auto 10mm;
        }

        .certify-text {
            text-align: center;
            font-size: 11pt;
            color: #444;
            margin-bottom: 6mm;
        }

        .recipient-name {
            text-align: center;
            font-size: 22pt;
            font-weight: bold;
            color: {{ $tenant?->dominant_color ?? '#ea4335' }};
            margin: 4mm 0;
            font-style: italic;
        }

        .course-name {
            text-align: center;
            font-size: 13pt;
            color: #333;
            margin: 4mm 0 8mm;
        }

        .details {
            text-align: center;
            font-size: 9pt;
            color: #666;
            margin-bottom: 12mm;
        }

        .signature-area {
            display: flex; /* DomPDF tem suporte limitado a flex — alternativa abaixo */
            margin-top: 10mm;
        }

        /* Alternativa com table para assinaturas (mais seguro no DomPDF) */
        .signature-table {
            width: 100%;
            margin-top: 10mm;
        }

        .signature-table td {
            text-align: center;
            width: 33.33%;
            padding-top: 8mm;
            border-top: 1px solid {{ $tenant?->dominant_color ?? '#ea4335' }};
            font-size: 9pt;
            color: #444;
        }

        .footer-text {
            color: {{ $footerTextColor }};
            font-size: 7pt;
            text-align: center;
            line-height: 12mm; /* alinha verticalmente dentro da footer-band de 12mm */
        }
    </style>
</head>
<body>

{{-- Camadas do papel timbrado --}}
<div class="header-band">
    <div class="org-name">{{ $tenant?->name ?? 'Nova' }}</div>
</div>
<div class="header-band-accent"></div>

<div class="footer-band">
    @if($footerText !== '')
        <div class="footer-text">{{ $footerText }}</div>
    @endif
</div>
<div class="footer-band-accent"></div>

<div class="watermark-border"></div>

{{-- Marca d'água central (fantasma) --}}
<div class="watermark-ghost">
    @if(!empty($tenant?->logo))
        <img src="{{ $tenant?->logo }}" style="width:100%; height:auto;">
    @else
{{--         SVG gerado dinamicamente com a cor configurada --}}
        <svg viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg">
            <circle cx="100" cy="80" r="50" fill="none"
                    stroke="{{ $tenant?->dominant_color ?? '#ea4335' }}" stroke-width="4"/>
            <text x="100" y="170" text-anchor="middle"
                  font-size="18" fill="{{ $tenant?->dominant_color ?? '#ea4335' }}"
                  font-family="serif" font-weight="bold">
                {{ strtoupper(substr($tenant?->name ?? 'Nova', 0, 10)) }}
            </text>
        </svg>
    @endif
</div>

{{-- Conteúdo principal --}}
<div class="content">
    <div class="certificate-title">Certificado</div>
    <div class="certificate-subtitle">de Conclusão</div>
    <div class="divider"></div>

    <p class="certify-text">Certificamos que</p>

    <div class="recipient-name">{{ $student->name}}</div>

    <p class="certify-text">concluiu com êxito o curso de</p>

    <div class="course-name"><strong>{{ $course->name}}</strong></div>

    <div class="details">
        @if($workload)
            Carga horária: {{ $workload }} &nbsp;|&nbsp;
        @endif
        Data de emissão: {{ $created_at ?? now()->format('d/m/Y') }}
    </div>

    <table class="signature-table">
        <tr>
            <td>
                @if(!empty($instructor?->signature?->signature))
                    <img src="{{ $instructor->signature->signature }}"
                         style="height:18mm; max-width:65mm; object-fit:contain; display:block; margin:0 auto 2mm;">
                    <br>
                @endif
                {{ $instructor?->name ?? 'Instrutor(a)' }}<br>
                @if($sameSigner)
                    @if(!empty($supervisor?->professional_register))
                        <small>Registro profissional: {{ $supervisor->professional_register }}</small><br>
                    @endif
                    <small>Instrutor e Supervisor</small>
                @else
                    <small>Instrutor</small>
                @endif
            </td>
            <td>
                {{ $tenant?->name ?? 'Nova' }}<br>
                <small>Instituição</small>
            </td>
            @unless($sameSigner)
                <td>
                    @if(!empty($supervisor?->signature?->signature))
                        <img src="{{ $supervisor->signature->signature }}"
                             style="height:18mm; max-width:65mm; object-fit:contain; display:block; margin:0 auto 2mm;">
                        <br>
                    @endif
                    @if(!empty($supervisor?->professional_register))
                        <small>Registro profissional: {{ $supervisor->professional_register }}</small><br>
                    @endif
                    {{ $supervisor?->name ?? 'Supervisor(a)' }}<br>
                    <small>Supervisão</small>
                </td>
            @endunless
        </tr>
    </table>
</div>

{{-- Marca d'água "EXPIRED" (certificado legado) --}}
<div class="watermark-expired">EXPIRED</div>

</body>
</html>
