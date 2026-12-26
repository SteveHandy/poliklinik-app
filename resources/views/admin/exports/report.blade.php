<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 30px; }
        body { font-family: DejaVu Sans, sans-serif; color: #1e293b; font-size: 10px; }
        h1 { font-size: 19px; margin: 0 0 7px; }
        .brand { color: #475569; font-size: 11px; margin-bottom: 12px; }
        .meta { margin-bottom: 16px; color: #475569; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 5px; text-align: left; overflow-wrap: break-word; word-wrap: break-word; }
        th { background: #334155; color: white; }
        tr:nth-child(even) td { background: #f8fafc; }
        .number { width: 4%; text-align: center; }
        .amount { text-align: right; }
        .footer { margin-top: 15px; color: #64748b; font-size: 9px; }
    </style>
</head>
<body>
    <div class="brand">POLIKLINIK APP / LAPORAN ADMIN</div>
    <h1>{{ $title }}</h1>
    <div class="meta">Dicetak: {{ $printedAt }} &nbsp; | &nbsp; Jumlah data: {{ count($rows) }}</div>
    <table>
        <thead><tr>
            @foreach ($headers as $i => $header)
                <th class="{{ $i === 0 ? 'number' : '' }}">{{ $header }}</th>
            @endforeach
        </tr></thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $i => $value)
                        <td class="{{ $i === 0 ? 'number' : ($jenis === 'obat' && $i >= 3 ? 'amount' : '') }}">
                            {{ $jenis === 'obat' && $i === 3 ? 'Rp '.number_format($value, 0, ',', '.') : $value }}
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($headers) }}">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="footer">Dokumen internal. Gunakan sesuai kewenangan akses.</div>
</body>
</html>
