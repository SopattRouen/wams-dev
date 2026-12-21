@php
    /** @var array $doc  {title, subtitle, generated_at, kpis[], sections[]} */
    $fmt = function ($v) {
        if (is_int($v) || is_float($v)) {
            return number_format($v);
        }
        return $v === null || $v === '' ? '—' : $v;
    };
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $doc['title'] ?? 'Report' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Khmer:wght@400;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        @page { size: A4 portrait; margin: 14mm 12mm; }

        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }

        :root {
            --navy: #1f3a5f;
            --blue: #2e5e8c;
            --line: #c9d6e3;
            --head: #eef4fb;
            --zebra: #f7fafd;
            --muted: #64748b;
        }

        body {
            font-family: "Inter", "Noto Sans Khmer", Arial, sans-serif;
            color: #0f172a;
            font-size: 11px;
            margin: 0;
        }

        .report-title {
            background: var(--navy);
            color: #fff;
            padding: 14px 16px;
            border-radius: 6px 6px 0 0;
        }
        .report-title h1 { margin: 0; font-size: 18px; font-weight: 700; }
        .report-title .sub { margin-top: 3px; font-size: 11px; opacity: .85; }

        .report-meta {
            border: 1px solid var(--line);
            border-top: 0;
            padding: 6px 16px;
            font-size: 9px;
            color: var(--muted);
            border-radius: 0 0 6px 6px;
        }

        .kpis {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 14px 0 4px;
        }
        .kpi {
            flex: 1 1 140px;
            border: 1px solid var(--line);
            border-left: 3px solid var(--blue);
            border-radius: 4px;
            padding: 8px 10px;
        }
        .kpi .label { font-size: 8.5px; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); }
        .kpi .value { font-size: 17px; font-weight: 700; color: var(--navy); margin-top: 2px; }

        section { margin-top: 16px; page-break-inside: avoid; }
        section > h2 {
            margin: 0;
            background: var(--blue);
            color: #fff;
            font-size: 12px;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 4px 4px 0 0;
        }

        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td {
            border: 1px solid var(--line);
            padding: 5px 9px;
            text-align: left;
            vertical-align: top;
            overflow-wrap: break-word;
            word-break: break-word;
        }
        thead th {
            background: var(--head);
            color: var(--navy);
            font-weight: 600;
            font-size: 10px;
        }
        tbody tr:nth-child(even) { background: var(--zebra); }
        td.num, th.num { text-align: right; font-variant-numeric: tabular-nums; }
        tfoot td {
            background: var(--head);
            font-weight: 700;
        }
        .empty { padding: 10px 12px; color: var(--muted); border: 1px solid var(--line); border-top: 0; }
    </style>
</head>
<body>
    <div class="report-title">
        <h1>{{ $doc['title'] ?? 'Report' }}</h1>
        @if (!empty($doc['subtitle']))
            <div class="sub">{{ $doc['subtitle'] }}</div>
        @endif
    </div>
    <div class="report-meta">{{ $doc['labels']['generated'] ?? 'Generated' }}: {{ $doc['generated_at'] ?? now()->toDateTimeString() }}</div>

    @if (!empty($doc['kpis']))
        <div class="kpis">
            @foreach ($doc['kpis'] as $kpi)
                <div class="kpi">
                    <div class="label">{{ $kpi['label'] }}</div>
                    <div class="value">{{ $fmt($kpi['value']) }}</div>
                </div>
            @endforeach
        </div>
    @endif

    @foreach ($doc['sections'] ?? [] as $section)
        @php
            $cols = $section['columns'] ?? [];
            $rows = $section['rows'] ?? [];
            // A column is numeric if every non-empty value in it is a number.
            $numeric = [];
            foreach (array_keys($cols) as $ci) {
                $numeric[$ci] = false;
                foreach ($rows as $r) {
                    $v = array_values($r)[$ci] ?? null;
                    if (is_int($v) || is_float($v)) { $numeric[$ci] = true; }
                    elseif ($v !== null && $v !== '') { $numeric[$ci] = false; break; }
                }
            }
        @endphp
        <section>
            <h2>{{ $section['heading'] ?? '' }}</h2>
            @if (empty($rows))
                <div class="empty">{{ $doc['labels']['no_data'] ?? 'No data for this period.' }}</div>
            @else
                <table>
                    <thead>
                        <tr>
                            @foreach ($cols as $ci => $label)
                                <th class="{{ $numeric[$ci] ? 'num' : '' }}">{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $r)
                            <tr>
                                @foreach (array_values($r) as $ci => $v)
                                    <td class="{{ ($numeric[$ci] ?? false) ? 'num' : '' }}">{{ $fmt($v) }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                    @if (!empty($section['total']))
                        <tfoot>
                            <tr>
                                @foreach (array_values($section['total']) as $ci => $v)
                                    <td class="{{ ($numeric[$ci] ?? false) ? 'num' : '' }}">{{ $fmt($v) }}</td>
                                @endforeach
                            </tr>
                        </tfoot>
                    @endif
                </table>
            @endif
        </section>
    @endforeach
</body>
</html>
