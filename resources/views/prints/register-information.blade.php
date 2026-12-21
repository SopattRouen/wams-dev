@php
    $i = $information;

    // Latin digits → Khmer digits (leaves letters/symbols untouched).
    $toKh = fn ($s) => strtr((string) $s, [
        '0' => '០', '1' => '១', '2' => '២', '3' => '៣', '4' => '៤',
        '5' => '៥', '6' => '៦', '7' => '៧', '8' => '៨', '9' => '៩',
    ]);

    $khMonths = [
        1 => 'មករា', 2 => 'កុម្ភៈ', 3 => 'មីនា', 4 => 'មេសា', 5 => 'ឧសភា', 6 => 'មិថុនា',
        7 => 'កក្កដា', 8 => 'សីហា', 9 => 'កញ្ញា', 10 => 'តុលា', 11 => 'វិច្ឆិកា', 12 => 'ធ្នូ',
    ];

    // "31 - July - 2003"
    $dateEn = function ($d) {
        if (! $d) {
            return '—';
        }
        $c = \Illuminate\Support\Carbon::parse($d);

        return $c->format('d') . ' - ' . $c->format('F') . ' - ' . $c->format('Y');
    };

    // "៣១ - កក្កដា - ២០០៣"
    $dateKh = function ($d) use ($khMonths, $toKh) {
        if (! $d) {
            return '—';
        }
        $c = \Illuminate\Support\Carbon::parse($d);

        return $toKh($c->format('d')) . ' - ' . ($khMonths[(int) $c->format('n')] ?? '') . ' - ' . $toKh($c->format('Y'));
    };

    $nameKh    = $i?->khmerNameOrEnglish() ?: ($user->name ?? '—');
    $nameEn    = $i?->full_latin_name ?: ($user->name ?: '—');
    $genderKh  = $i?->sex?->name_2 ?: ($i?->sex?->name ?: '—');
    $genderEn  = $i?->sex?->name ?: '—';
    $regNoEn   = $i?->register_number ?: '—';
    $regNoKh   = $regNoEn === '—' ? '—' : $toKh($regNoEn);
    $dobEn     = $dateEn($i?->date_of_birth);
    $dobKh     = $dateKh($i?->date_of_birth);
    $regDateEn = $dateEn($i?->approved_register_date);
    $regDateKh = $dateKh($i?->approved_register_date);
@endphp
<!doctype html>
<html lang="km">
<head>
    <meta charset="utf-8">
    <title>Certificate of Medical Registration — {{ $regNoEn }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    {{-- Header: Moul · Khmer content: Noto Sans Khmer (Khmer OS Siemreap look) · English: Tinos (Times-metric) --}}
    <link
        href="https://fonts.googleapis.com/css2?family=Moul&family=Noto+Sans+Khmer:wght@100..900&family=Tinos:ital,wght@0,400;0,700;1,400&display=swap"
        rel="stylesheet">
    <style>
        @page {
            size: A4 portrait;
            margin: 0;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Khmer body / content font */
        body {
            font-family: "Khmer OS Siemreap", "Noto Sans Khmer", "Khmer OS", Arial, sans-serif;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 24mm 22mm 20mm;
            font-size: 11.5px;
            line-height: 1.5;
        }

        /* Header / title font */
        .moul {
            font-family: "Moul", "Khmer OS Muol Light", "Khmer OS Muol", serif !important;
        }

        /* English font (metric-compatible with Times New Roman) */
        .serif {
            font-family: "Tinos", "Times New Roman", Times, serif;
        }

        /* ── Title Header ── */
        .header-title {
            text-align: center;
            margin-bottom: 28px;
        }

        .header-title .kh-title {
            font-size: 16px;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .header-title .en-title {
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }

        .header-title .ornament-line {
            display: inline-block;
            width: 80px;
            height: 1px;
            background: #000;
            margin-top: 10px;
        }

        /* ── Dual Columns Layout ── */
        .cert-columns {
            display: flex;
            justify-content: space-between;
            gap: 28px;
        }

        .col {
            width: 50%;
        }

        .intro {
            font-size: 11px;
            margin-bottom: 14px;
        }

        .field-list {
            margin-bottom: 22px;
        }

        .field-row {
            display: flex;
            align-items: baseline;
            margin-bottom: 8px;
            font-size: 11.5px;
        }

        .field-row .label {
            width: 44%;
            flex-shrink: 0;
        }

        .field-row .colon {
            width: 6%;
            flex-shrink: 0;
            text-align: center;
        }

        .field-row .value {
            width: 50%;
            font-weight: 700;
        }

        /* ── Notice / Instructions ── */
        .notice-block {
            border-top: 1px solid #000;
            padding-top: 10px;
            font-size: 9.5px;
            line-height: 1.6;
        }

        .notice-block .notice-head {
            font-weight: 700;
            margin-bottom: 4px;
        }

        .notice-block ul {
            margin: 0;
            padding-left: 14px;
            list-style-type: square;
        }

        .notice-block li {
            margin-bottom: 2px;
        }

        /* ── Authority / Sign-off ── */
        .signoff-section {
            margin-top: 36px;
            display: flex;
            justify-content: flex-end;
            page-break-inside: avoid;
        }

        .authority-block {
            width: 45%;
            text-align: center;
        }

        .authority-block .auth-kh {
            font-size: 11px;
            margin-bottom: 2px;
        }

        .authority-block .auth-en {
            font-size: 9.5px;
            font-weight: 600;
        }

        .authority-block .stamp-space {
            height: 75px;
        }

        .authority-block .sign-role {
            font-size: 11px;
            display: inline-block;
            border-top: 1px dashed #000;
            padding-top: 4px;
            min-width: 170px;
        }
    </style>
</head>
<body>

    <!-- ── Header ── -->
    <div class="header-title">
        <div class="moul kh-title">លិខិតបញ្ជាក់ការចុះបញ្ជិកា</div>
        <div class="serif en-title">Certificate of Medical Registration</div>
        <div class="ornament-line"></div>
    </div>

    <!-- ── Body Content (Side by Side) ── -->
    <div class="cert-columns">
        <!-- Khmer Column -->
        <div class="col">
            <div class="intro">
                ក្រុមប្រឹក្សាគណៈគ្រូពេទ្យជាតិកម្ពុជា សូមបញ្ជាក់ថា៖
            </div>

            <div class="field-list">
                <div class="field-row">
                    <span class="label">ឈ្មោះ</span>
                    <span class="colon">:</span>
                    <span class="value">{{ $nameKh }}</span>
                </div>
                <div class="field-row">
                    <span class="label">ភេទ</span>
                    <span class="colon">:</span>
                    <span class="value">{{ $genderKh }}</span>
                </div>
                <div class="field-row">
                    <span class="label">ថ្ងៃខែឆ្នាំកំណើត</span>
                    <span class="colon">:</span>
                    <span class="value">{{ $dobKh }}</span>
                </div>
                <div class="field-row">
                    <span class="label">លេខបញ្ជិកា</span>
                    <span class="colon">:</span>
                    <span class="value">{{ $regNoKh }}</span>
                </div>
                <div class="field-row">
                    <span class="label">ថ្ងៃខែឆ្នាំចុះបញ្ជិកា</span>
                    <span class="colon">:</span>
                    <span class="value">{{ $regDateKh }}</span>
                </div>
            </div>

            <div class="notice-block">
                <div class="notice-head">បញ្ជាក់៖</div>
                <ul>
                    <li>ត្រូវមានអាជ្ញាបណ្ណវេជ្ជសាស្ត្រទើបអាចប្រកបវិជ្ជាជីវៈជាពេទ្យបាន។</li>
                    <li>ត្រូវមានអាជ្ញាបណ្ណវេជ្ជសាស្ត្រទើបអាចស្នើសុំបើកមូលដ្ឋានសុខាភិបាលបាន។</li>
                    <li>សម្រាប់ព័ត៌មានលម្អិតសូមចូល www.mcc.org.kh ។</li>
                </ul>
            </div>
        </div>

        <!-- English Column -->
        <div class="col serif">
            <div class="intro">
                The National Medical Council of Cambodia certifies that:
            </div>

            <div class="field-list">
                <div class="field-row">
                    <span class="label">Name</span>
                    <span class="colon">:</span>
                    <span class="value">{{ $nameEn }}</span>
                </div>
                <div class="field-row">
                    <span class="label">Gender</span>
                    <span class="colon">:</span>
                    <span class="value">{{ $genderEn }}</span>
                </div>
                <div class="field-row">
                    <span class="label">Date of Birth</span>
                    <span class="colon">:</span>
                    <span class="value">{{ $dobEn }}</span>
                </div>
                <div class="field-row">
                    <span class="label">Registration No.</span>
                    <span class="colon">:</span>
                    <span class="value">{{ $regNoEn }}</span>
                </div>
                <div class="field-row">
                    <span class="label">Registration Date</span>
                    <span class="colon">:</span>
                    <span class="value">{{ $regDateEn }}</span>
                </div>
            </div>

            <div class="notice-block">
                <div class="notice-head">Notes:</div>
                <ul>
                    <li>A medical license is required to practice as a physician.</li>
                    <li>A medical license is required to apply for opening a healthcare facility.</li>
                    <li>For more information, please visit www.mcc.org.kh.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── Sign-off ── -->
    <div class="signoff-section">
        <div class="authority-block">
            <div class="moul auth-kh">ជ.ក្រុមប្រឹក្សាគណៈគ្រូពេទ្យជាតិ</div>
            <div class="serif auth-en">For The National Medical Council Board</div>
            <div class="stamp-space"></div>
            <div class="sign-role">
                <span class="moul">ប្រធាន</span> / <span class="serif">President</span>
            </div>
        </div>
    </div>

</body>
</html>
