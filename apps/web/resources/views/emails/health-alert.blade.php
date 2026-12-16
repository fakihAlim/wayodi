<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $alertTitle }}</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background-color: #f8fafc; color: #0f172a; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden;">
        <div style="padding: 18px 24px; background-color: {{ $severity === 'critical' ? '#dc2626' : ($severity === 'resolved' ? '#059669' : '#2563eb') }}; color: #ffffff;">
            <div style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.08em; opacity: 0.9;">
                WA Gateway Health Monitor — {{ strtoupper($severity) }}
            </div>
            <h2 style="margin: 6px 0 0; font-size: 18px; line-height: 1.3;">{{ $alertTitle }}</h2>
        </div>

        <div style="padding: 24px;">
            <p style="margin: 0 0 16px; font-size: 14px; line-height: 1.6; color: #334155;">
                {{ $summary }}
            </p>

            @if (! empty($details))
                <table style="width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 13px;">
                    @foreach ($details as $label => $value)
                        <tr>
                            <td style="padding: 8px 10px; border-bottom: 1px solid #e2e8f0; color: #64748b; width: 38%; font-weight: 600;">
                                {{ $label }}
                            </td>
                            <td style="padding: 8px 10px; border-bottom: 1px solid #e2e8f0; color: #0f172a;">
                                {{ $value ?? '-' }}
                            </td>
                        </tr>
                    @endforeach
                </table>
            @endif

            <p style="margin: 20px 0 0; font-size: 12px; color: #64748b;">
                Email ini dikirim otomatis oleh sistem monitoring {{ config('app.name') }}. Anda dapat mengubah alamat email penerima melalui Panel Super Admin &rarr; Pengaturan Alert.
            </p>
        </div>
    </div>
</body>
</html>
