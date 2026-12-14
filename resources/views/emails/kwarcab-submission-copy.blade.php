<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Salinan Pengisian Formulir Kwarcab</title>
</head>
<body style="font-family: Arial, sans-serif; color: #0f172a; line-height: 1.5; background: #f8fafc; padding: 24px;">
    <div style="max-width: 640px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px;">
        <p style="font-size: 11px; font-weight: bold; text-transform: uppercase; color: #6b21a8; margin: 0;">
            Bidang Perencanaan dan Pengembangan · Kwarda Jawa Barat
        </p>
        <h2 style="margin: 6px 0 4px 0; color: #0f172a;">{{ $form->judul }}</h2>
        <p style="font-size: 13px; color: #475569; margin: 0 0 16px 0;">
            Terima kasih, <strong>{{ $submission->nama_pengisi }}</strong>. Berikut salinan jawaban formulir yang telah dikirimkan untuk <strong>{{ $submission->kwarcab_nama }}</strong> (TA {{ $submission->tahun }}).
        </p>

        <table style="width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 16px;">
            <thead>
                <tr>
                    <th style="text-align: left; padding: 8px; background: #0f172a; color: #fff;">Pertanyaan</th>
                    <th style="text-align: left; padding: 8px; background: #0f172a; color: #fff;">Jawaban</th>
                </tr>
            </thead>
            <tbody>
                @foreach(($form->fields ?? []) as $field)
                    @php
                        $fid = $field['id'] ?? '';
                        $val = $submission->answers[$fid] ?? '-';
                        if (is_array($val)) {
                            $val = implode(', ', $val);
                        }
                    @endphp
                    <tr>
                        <td style="padding: 8px; border-bottom: 1px solid #e2e8f0; font-weight: bold;">{{ $field['label'] ?? $fid }}</td>
                        <td style="padding: 8px; border-bottom: 1px solid #e2e8f0;">{{ $val !== '' ? $val : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p style="font-size: 11px; color: #64748b; margin: 0;">
            Dikirim otomatis oleh Sistem Informasi Renbang Gerakan Pramuka Kwarda Jawa Barat pada {{ now()->format('d M Y H:i') }}.
        </p>
    </div>
</body>
</html>
