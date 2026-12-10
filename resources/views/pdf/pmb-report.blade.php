<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1e293b; font-size: 10px; }
        .header { border-bottom: 3px solid #1e3a8a; padding-bottom: 10px; margin-bottom: 12px; }
        .header table { width: 100%; border-collapse: collapse; }
        .header img { height: 52px; }
        .campus { font-size: 16px; font-weight: bold; color: #1e3a8a; }
        .report-title { font-size: 13px; font-weight: bold; margin-top: 2px; }
        .meta { font-size: 9px; color: #475569; margin-top: 2px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #1e3a8a; color: #ffffff; text-align: left; padding: 6px 8px; font-size: 9px; }
        table.data td { border-bottom: 1px solid #e2e8f0; padding: 5px 8px; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #f8fafc; }
        .signatures { width: 100%; margin-top: 36px; border-collapse: collapse; }
        .signatures td { width: 50%; text-align: center; font-size: 10px; }
        .signatures .space { height: 72px; }
        .signatures .name { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td style="width: 64px;"><img src="{{ public_path('images/logo.png') }}" alt="Logo UNMARIS"></td>
                <td>
                    <div class="campus">{{ $campusName }}</div>
                    <div class="report-title">{{ $title }}</div>
                    <div class="meta">{{ $periodLabel }}</div>
                    <div class="meta">Dicetak pada: {{ $printedAt }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="data">
        <thead>
            <tr>
                @foreach ($headings as $heading)
                    <th>{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ is_float($cell) ? rtrim(rtrim(number_format($cell, 2, ',', '.'), '0'), ',') : (is_numeric($cell) ? number_format((float) $cell, 0, ',', '.') : $cell) }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($headings) }}" style="text-align: center; color: #64748b; padding: 16px;">Tidak ada data pada filter yang dipilih.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            <td>
                Mengetahui,<br>Rektor Universitas Stella Maris Sumba
                <div class="space"></div>
                <span class="name">( ______________________ )</span>
            </td>
            <td>
                Ketua Panitia PMB
                <div class="space"></div>
                <span class="name">( ______________________ )</span>
            </td>
        </tr>
    </table>
</body>
</html>
