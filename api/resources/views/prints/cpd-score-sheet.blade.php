@php
    $provinceKh = $course->province?->name_2 ?: ($course->province?->name ?: '');
    $headerLines = array_values(array_filter([
        (string) ($course->header_line_1 ?? ''),
        (string) ($course->header_line_2 ?? ''),
        (string) ($course->header_line_3 ?? ''),
        (string) ($course->header_line_4 ?? ''),
    ], fn ($l) => trim($l) !== ''));
@endphp
<!doctype html>
<html lang="km">
<head>
    <meta charset="utf-8">
    <title>CPD Score Sheet — {{ $course->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Moul&family=Noto+Sans+Khmer:wght@100..900&family=Tinos:ital,wght@0,400;0,700;1,400&display=swap"
        rel="stylesheet">
    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body {
            font-family: "Khmer OS Siemreap", "Noto Sans Khmer", "Khmer OS", Arial, sans-serif;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 10mm 8mm;
            font-size: 11px;
            line-height: 1.45;
        }

        .moul {
            font-family: "Moul", "Khmer OS Muol Light", serif;
        }

        .kingdom {
            text-align: center;
            margin-bottom: 6px;
        }

        .kingdom .l1 {
            font-size: 15px;
        }

        .kingdom .l2 {
            font-size: 13px;
        }

        .council {
            font-size: 12px;
        }

        .council .c1 {
            font-family: "Moul", "Khmer OS Muol Light", serif;
            font-size: 12px;
        }

        .titles {
            text-align: center;
            margin: 10px 0 6px;
        }

        .titles .t1 {
            font-family: "Moul", "Khmer OS Muol Light", serif;
            font-size: 12px;
            margin-bottom: 2px;
        }

        .titles .t {
            font-size: 12px;
            font-weight: 700;
        }

        table.grid {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }

        table.grid th,
        table.grid td {
            border: 0.75px solid #000;
            padding: 3px 4px;
            vertical-align: middle;
        }

        table.grid thead th {
            text-align: center;
            font-weight: 700;
            background: #f0f0f0;
        }

        .col-no { width: 6%; text-align: center; }
        .col-kh { width: 24%; }
        .col-lat { width: 30%; }
        .col-sex { width: 8%; text-align: center; }
        .col-reg { width: 16%; text-align: center; }
        .col-pts { width: 10%; text-align: center; }

        tr.section td {
            font-weight: 700;
            background: #f7f7f7;
        }

        .sign {
            margin-top: 26px;
            display: flex;
            justify-content: space-between;
            font-size: 11px;
        }

        .sign .box {
            text-align: center;
            width: 46%;
        }

        .sign .box .role {
            font-weight: 700;
            margin-bottom: 44px;
        }
    </style>
</head>
<body>
    <div class="kingdom">
        <div class="l1 moul">ព្រះរាជាណាចក្រកម្ពុជា</div>
        <div class="l2 moul">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
    </div>

    <div class="council">
        <div class="c1">គណៈគ្រូពេទ្យកម្ពុជា</div>
        <div class="c1">ក្រុមប្រឹក្សាគណៈគ្រូពេទ្យ {{ $provinceKh }}</div>
    </div>

    <div class="titles">
        @forelse ($headerLines as $idx => $line)
            <div class="{{ $idx === 0 ? 't1' : 't' }}">{{ $line }}</div>
        @empty
            <div class="t1">តារាងពិន្ទុ CPD — {{ $course->name }}</div>
        @endforelse
        <div class="t">ឆ្នាំ {{ $course->year }}</div>
    </div>

    <table class="grid">
        <thead>
            <tr>
                <th class="col-no">ល.រ</th>
                <th class="col-kh">នាមត្រកូល និងនាមខ្លួន</th>
                <th class="col-lat">ឈ្មោះជាអក្សរឡាតាំង</th>
                <th class="col-sex">ភេទ</th>
                <th class="col-reg">លេខបញ្ជិកា</th>
                <th class="col-pts">ពិន្ទុ</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sections as $section)
                <tr class="section">
                    <td colspan="6">{{ $section['title'] }}</td>
                </tr>
                @forelse ($section['rows'] as $r)
                    <tr>
                        <td class="col-no">{{ $loop->iteration }}</td>
                        <td class="col-kh">{{ $r[0] ?? '' }}</td>
                        <td class="col-lat">{{ $r[1] ?? '' }}</td>
                        <td class="col-sex">{{ $r[2] ?? '' }}</td>
                        <td class="col-reg">{{ $r[3] ?? '' }}</td>
                        <td class="col-pts">{{ $r[7] ?? '' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td class="col-no">&nbsp;</td>
                        <td colspan="5">&nbsp;</td>
                    </tr>
                @endforelse
            @endforeach
        </tbody>
    </table>

    <div class="sign">
        <div class="box">
            <div class="role">អ្នកធ្វើតារាង</div>
            <div>.................................................</div>
        </div>
        <div class="box">
            <div class="role">បានឃើញ និង ឯកភាព<br>ប្រធានក្រុមប្រឹក្សាគណៈគ្រូពេទ្យ {{ $provinceKh }}</div>
            <div>.................................................</div>
        </div>
    </div>
</body>
</html>
