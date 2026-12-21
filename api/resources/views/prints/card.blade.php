@php
    $i = $information;

    $toKh = fn ($s) => strtr((string) $s, [
        '0' => '០', '1' => '១', '2' => '២', '3' => '៣', '4' => '៤',
        '5' => '៥', '6' => '៦', '7' => '៧', '8' => '៨', '9' => '៩',
    ]);

    $khMonths = [
        1 => 'មករា', 2 => 'កុម្ភៈ', 3 => 'មីនា', 4 => 'មេសា', 5 => 'ឧសភា', 6 => 'មិថុនា',
        7 => 'កក្កដា', 8 => 'សីហា', 9 => 'កញ្ញា', 10 => 'តុលា', 11 => 'វិច្ឆិកា', 12 => 'ធ្នូ',
    ];

    // "៣១-កក្កដា-២០០៣"
    $dateKh = function ($d) use ($khMonths, $toKh) {
        if (! $d) {
            return '—';
        }
        $c = \Illuminate\Support\Carbon::parse($d);

        return $toKh($c->format('d')).'-'.($khMonths[(int) $c->format('n')] ?? '').'-'.$toKh($c->format('Y'));
    };

    $nameKh     = $i?->khmerNameOrEnglish() ?: ($user->name ?? '—');
    $nameEn     = $i?->full_latin_name ?: ($user->name ?: '—');
    $genderKh   = $i?->sex?->name_2 ?: ($i?->sex?->name ?: '—');
    $nationKh   = $i?->nationality?->name_2 ?: ($i?->nationality?->name ?: '—');
    $locationKh = $i?->province?->name_2 ?: ($i?->province?->name ?: '—');
    $licTypeKh  = $i?->licenseType?->name_2 ?: ($i?->licenseType?->name ?: '—');
    $regNoRaw   = $i?->register_number ?: '—';
    $regNoKh    = $regNoRaw === '—' ? '—' : $toKh($regNoRaw);
    $dobKh      = $dateKh($i?->date_of_birth);
    $expiryKh   = $dateKh($i?->license_expire_date);

    // Signatory printed on every card. The title is two parts so the
    // landscape card can stack them in its narrow right column.
    $presidentTitle = ['ប្រធាន', 'គណៈគ្រូពេទ្យកម្ពុជា'];
    $presidentRank  = 'សាស្ត្រាចារ្យ';
    $presidentName  = 'ឡឹម តារា';
@endphp
<!doctype html>
<html lang="km">
<head>
    <meta charset="utf-8">
    <title>Member Card — {{ $regNoRaw }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Koulen&family=Moul&family=Noto+Sans+Khmer:wght@400;500;600&family=Roboto+Condensed:wght@700&family=Montserrat:wght@300;400&display=swap"
        rel="stylesheet">
    <style>
        /* CR80 wallet card, portrait — laid out from the 638 x 1004 px design
           (1 mm ≈ 11.8 px). Landscape (Config → card_print_orientation)
           re-positions the same elements; see the override block below. */
        @page {
            size: {{ $landscape ? '85.6mm 53.98mm' : '53.98mm 85.6mm' }};
            margin: 0;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        :root {
            --navy: #2e3192;
            --red: #e41e26;
        }

        body {
            margin: 0;
            background: #fff;
            color: var(--navy);
            font-family: "Noto Sans Khmer", "Khmer OS Siemreap", "Khmer OS", Arial, sans-serif;
        }

        .card {
            position: relative;
            width: {{ $landscape ? '85.6mm' : '53.98mm' }};
            height: {{ $landscape ? '53.98mm' : '85.6mm' }};
            overflow: hidden;
            background-color: #fff;
            /* Faint contour-line texture behind the content. */
            background-image:
                repeating-radial-gradient(ellipse at 18% 30%, transparent 0 2.2mm, rgba(46, 49, 146, 0.05) 2.2mm 2.35mm),
                repeating-radial-gradient(ellipse at 85% 72%, transparent 0 2.6mm, rgba(46, 49, 146, 0.04) 2.6mm 2.75mm);
        }

        .koulen { font-family: "Koulen", "Moul", serif; font-weight: 400; }
        .moul { font-family: "Moul", "Khmer OS Muol Light", serif; font-weight: 400; }

        /* ── Council logo as a faint watermark behind everything. An <img>,
           not a CSS background, so it prints even with the browser's
           "Background graphics" option off. ── */
        .watermark {
            position: absolute;
            /* Centred on the area above the 5.2 mm footer band. */
            top: calc((100% - 5.2mm) / 2);
            left: 50%;
            width: 46mm;
            height: 46mm;
            transform: translate(-50%, -50%);
            object-fit: contain;
            opacity: 0.16;
            pointer-events: none;
        }
        .card > :not(.watermark) {
            z-index: 1;
        }

        /* ── Photo + identity ── */
        .photo,
        .photo-ph {
            position: absolute;
            top: 6mm;
            left: 3.8mm;
            width: 15.8mm;
            height: 20.3mm;
            border: 0.2mm solid #d9dbe3;
            background: #fff;
        }
        .photo {
            object-fit: cover;
            object-position: top center;
        }
        .photo-ph {
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2mm;
            color: #9ca3af;
        }
        .identity {
            position: absolute;
            top: 6.4mm;
            left: 21mm;
            right: 2.6mm;
        }
        .name-kh {
            font-size: 3.1mm;
            line-height: 1.15;
            white-space: nowrap;
        }
        .name-en {
            font-family: "Montserrat", Arial, sans-serif;
            font-weight: 500;
            font-size: 2.8mm;
            line-height: 1.1;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .line {
            font-size: 2.3mm;
            line-height: 1.5;
            white-space: nowrap;
        }
        .identity .first-line {
            margin-top: 1.5mm;
        }
        .gap {
            display: inline-block;
            width: 4mm;
        }

        /* ── Registration details: label column lines up with the photo ── */
        .details {
            position: absolute;
            top: 30mm;
            left: 3.8mm;
            right: 2.6mm;
        }
        .row {
            display: flex;
            font-size: 2.25mm;
            line-height: 1.55;
        }
        .row .lbl {
            width: 17.2mm;
            flex-shrink: 0;
            white-space: nowrap;
        }
        .row .val {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .row .val.reg {
            color: var(--red);
        }

        /* ── Signatory + QR ── */
        .president {
            position: absolute;
            top: 46mm;
            left: 3.4mm;
            right: 23mm;
            font-size: 1.75mm;
            line-height: 1.4;
            white-space: nowrap;
        }
        .signatory {
            position: absolute;
            top: 66mm;
            left: 5mm;
            font-size: 2.1mm;
            white-space: nowrap;
        }
        .signatory .moul {
            margin-inline-start: 0.8mm;
        }
        /* Fixed square box; object-fit keeps the Gov Verify PNG at its own
           aspect ratio so it never stretches (a distorted QR won't scan). */
        .qr {
            position: absolute;
            top: 47mm;
            right: 5mm;
            width: 14mm;
            height: 14mm;
            object-fit: contain;
            image-rendering: pixelated;
        }

        /* ── Footer band: navy with red corners, expiry date ── */
        .footer {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 5.2mm;
            background: var(--navy);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 2.3mm;
        }
        .footer::before,
        .footer::after {
            content: "";
            position: absolute;
            bottom: 0;
            width: 7mm;
            height: 3.4mm;
            background: var(--red);
        }
        .footer::before {
            left: 0;
            border-top-right-radius: 100% 100%;
        }
        .footer::after {
            right: 0;
            border-top-left-radius: 100% 100%;
        }
        .footer span {
            position: relative;
            z-index: 1;
        }

        @if ($landscape)
        /* ── Landscape (85.6 x 53.98 mm): photo + identity on the left,
           registration details under them; QR, president title and
           signatory in a right-hand column. ── */
        .watermark {
            width: 44mm;
            height: 44mm;
        }
        .photo,
        .photo-ph {
            top: 5mm;
            width: 14.6mm;
            height: 18.8mm;
        }
        .identity {
            top: 5mm;
            left: 20.4mm;
            right: 25.6mm;
        }
        .details {
            top: 27mm;
            right: 25.6mm;
        }
        .qr {
            top: 5mm;
            right: 6.5mm;
        }
        /* Right column (23 mm wide); flex centring lets a line wider than the
           column overflow evenly on both sides instead of off the card edge. */
        .president,
        .signatory {
            left: auto;
            right: 2mm;
            width: 23mm;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .president {
            top: 21mm;
        }
        .signatory {
            top: 38mm;
            flex-direction: row;
            justify-content: center;
        }
        @endif
    </style>
</head>
<body>
    <div class="card">
        <!-- Council logo watermark -->
        @if (!empty($logo))
            <img class="watermark" src="{{ $logo }}" alt="">
        @endif

        <!-- Photo -->
        @if (!empty($profileImage))
            <img class="photo" src="{{ $profileImage }}" alt="">
        @else
            <div class="photo-ph">រូបថត</div>
        @endif

        <!-- Identity -->
        <div class="identity">
            <div class="koulen name-kh">{{ $nameKh }}</div>
            <div class="name-en">{{ $nameEn }}</div>
            <div class="line first-line">ភេទ៖ {{ $genderKh }}<span class="gap"></span>សញ្ជាតិ៖ {{ $nationKh }}</div>
            <div class="line">ថ្ងៃខែឆ្នាំកំណើត៖</div>
            <div class="line">{{ $dobKh }}</div>
        </div>

        <!-- Registration details -->
        <div class="details">
            <div class="row">
                <span class="lbl">លេខបញ្ជិកា៖</span>
                <span class="val reg">{{ $regNoKh }}</span>
            </div>
            <div class="row">
                <span class="lbl">ប្រភេទអាជ្ញាបណ្ណ៖</span>
                <span class="val">{{ $licTypeKh }}</span>
            </div>
            <div class="row">
                <span class="lbl">ទីតាំង៖</span>
                <span class="val">{{ $locationKh }}</span>
            </div>
        </div>

        <!-- Signatory + QR -->
        <div class="moul president">
            @foreach ($presidentTitle as $part)<span>{{ $part }}</span>@endforeach
        </div>
        <img class="qr" src="{{ $qrCode }}" alt="">
        <div class="signatory">{{ $presidentRank }}<span class="moul">{{ $presidentName }}</span></div>

        <!-- Footer -->
        <div class="footer"><span>ផុតកំណត់៖ {{ $expiryKh }}</span></div>
    </div>
</body>
</html>
