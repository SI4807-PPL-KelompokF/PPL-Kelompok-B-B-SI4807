<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atur Ulang Kata Sandi — Telyuji</title>
</head>
<body style="margin:0;padding:0;background-color:#F4F5F7;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#111827;-webkit-font-smoothing:antialiased;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F4F5F7;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:580px;background-color:#FFFFFF;border:1px solid #E5E7EB;border-radius:16px;overflow:hidden;box-shadow:0 4px 16px rgba(17,24,39,0.05);">
                    <tr>
                        <td style="height:5px;background:linear-gradient(90deg,#ED1E28 0%,#F26A2D 65%,#F7D488 100%);background-color:#ED1E28;font-size:0;line-height:0;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td style="padding:28px 32px 20px 32px;border-bottom:1px solid #F3F4F6;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td valign="middle">
                                        <h1 style="margin:0 0 6px 0;font-size:22px;line-height:1.25;font-weight:800;color:#0A0A0A;">
                                            Atur Ulang Kata Sandi Akun
                                        </h1>
                                        <p style="margin:0;font-size:13px;line-height:1.5;color:#6B7280;">
                                            Telyuji &mdash; Sistem Layanan Pengujian Laboratorium Terpadu Telkom University
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 32px;">
                            <p style="margin:0 0 16px 0;font-size:15px;line-height:1.6;color:#111827;">
                                Halo, <strong>{{ $displayName }}</strong>,
                            </p>
                            <p style="margin:0 0 16px 0;font-size:14px;line-height:1.65;color:#374151;">
                                Kami menerima permintaan untuk mengatur ulang kata sandi akun <strong>Telyuji</strong> yang terdaftar dengan email
                                <span style="font-weight:600;color:#111827;">{{ $user->email }}</span>.
                            </p>
                            <p style="margin:0 0 24px 0;font-size:14px;line-height:1.65;color:#374151;">
                                Silakan tekan tombol di bawah ini untuk membuat kata sandi baru yang kuat bagi akun Anda:
                            </p>

                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 24px 0;">
                                <tr>
                                    <td align="center" style="border-radius:10px;background-color:#ED1E28;">
                                        <a href="{{ $resetUrl }}" target="_blank" rel="noopener noreferrer" style="display:inline-block;padding:13px 26px;font-size:14px;font-weight:700;color:#FFFFFF;text-decoration:none;border-radius:10px;background-color:#ED1E28;">
                                            Atur Ulang Kata Sandi &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 20px 0;background-color:#FFFBEB;border:1px solid #FDE68A;border-radius:10px;">
                                <tr>
                                    <td style="padding:12px 16px;font-size:13px;line-height:1.55;color:#92400E;">
                                        <strong>Masa Berlaku Tautan:</strong> Tautan ini hanya berlaku selama <strong>{{ $expireMinutes }} menit</strong> dan hanya dapat digunakan satu kali.
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 12px 0;font-size:13px;line-height:1.6;color:#4B5563;">
                                Apabila Anda tidak merasa mengajukan permintaan atur ulang kata sandi ini, abaikan email ini. Kata sandi akun Anda tetap aman dan tidak berubah.
                            </p>

                            <div style="margin-top:20px;padding-top:16px;border-top:1px solid #E5E7EB;">
                                <p style="margin:0 0 6px 0;font-size:12px;line-height:1.5;color:#6B7280;">
                                    Jika tombol di atas tidak berfungsi, salin dan tempel tautan berikut ke peramban Anda:
                                </p>
                                <p style="margin:0;font-size:12px;line-height:1.5;word-break:break-all;color:#ED1E28;">
                                    <a href="{{ $resetUrl }}" style="color:#ED1E28;text-decoration:underline;">{{ $resetUrl }}</a>
                                </p>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 32px;background-color:#F9FAFB;border-top:1px solid #E5E7EB;">
                            <p style="margin:0;font-size:12px;line-height:1.5;color:#6B7280;text-align:center;">
                                Email ini dikirim otomatis oleh sistem <strong>Telyuji</strong> &mdash; Telkom University.<br>
                                Mohon tidak membalas langsung email ini.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
