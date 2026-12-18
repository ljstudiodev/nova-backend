<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>@yield('title', config('app.name'))</title>
    <!--[if mso]>
    <noscript>
        <xml>
            <o:OfficeDocumentSettings>
                <o:PixelsPerInch>96</o:PixelsPerInch>
            </o:OfficeDocumentSettings>
        </xml>
    </noscript>
    <![endif]-->
</head>
<body style="margin: 0; padding: 0; background-color: #f4f4f4; font-family: Arial, Helvetica, sans-serif; -webkit-font-smoothing: antialiased;">

    <!-- Wrapper -->
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
           style="background-color: #f4f4f4; min-height: 100vh;">
        <tr>
            <td align="center" style="padding: 32px 16px;">

                <!-- Email Container -->
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0"
                       style="width: 600px; max-width: 100%; border-radius: 4px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.12);">

                    <!-- ===== HEADER ===== -->
                    <tr>
                        <td align="left"
                            style="background-color: #27272a; padding: 16px 24px; border-bottom: 1px solid #3f3f46;">
                            <img src="{{ asset('images/logo.png') }}"
                                 alt="{{ config('app.name') }}"
                                 style="display: block; height: 36px; width: auto; border: 0;">
                        </td>
                    </tr>

                    <!-- ===== CONTENT ===== -->
                    <tr>
                        <td style="background-color: #ffffff; padding: 40px 40px 36px 40px; color: #333333; font-size: 15px; line-height: 1.7;">
                            @yield('content')
                        </td>
                    </tr>

                    <!-- ===== FOOTER — copyright ===== -->
                    <tr>
                        <td align="center"
                            style="background-color: #27272a; padding: 16px 24px; border-top: 1px solid #3f3f46;">
                            <p style="margin: 0; font-size: 12px; color: #a1a1aa;">
                                {{ date('Y') }} &copy; {{ config('app.name') }}. Todos os Direitos Reservados.
                            </p>
                        </td>
                    </tr>

                    <!-- ===== FOOTER — powered by ===== -->
                    <tr>
                        <td style="background-color: #27272a; padding: 12px 24px 16px 24px; border-top: 1px solid #3f3f46;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td align="center">
                                        <p style="margin: 0 0 4px 0; font-size: 10px; color: #71717a;
                                                   text-transform: uppercase; letter-spacing: 0.15em; text-align: center;">
                                            Powered By
                                        </p>
                                        <img src="{{ asset('images/acme-logo-white.svg') }}"
                                             alt="{{ config('app.name') }}"
                                             style="display: inline-block; height: 24px; width: auto; border: 0; opacity: 0.8;">
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                </table>
                <!-- /Email Container -->

            </td>
        </tr>
    </table>
    <!-- /Wrapper -->

</body>
</html>
