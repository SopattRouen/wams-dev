@php
    use App\Http\Controllers\Core\Internship\StudentController;

    $kh = fn ($v) => StudentController::khmerDigits((string) $v);
    // "Jul-26" — the validity columns (សុពលភាព) in the council's template.
    $monthYear = fn ($d) => $d ? $d->format('M-y') : '';
@endphp
<!doctype html>
<html lang="km">
<head>
    <meta charset="utf-8">
    <title>បញ្ជីរាយនាមនិស្សិត</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Moul&family=Noto+Sans+Khmer:wght@100..900&display=swap"
        rel="stylesheet">
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm 10mm 12mm;

            @bottom-center {
                content: counter(page) " / " counter(pages);
                font-family: Arial, sans-serif;
                font-size: 10px;
            }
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
            font-size: 11px;
            line-height: 1.4;
        }

        .moul {
            font-family: "Khmer OS Muol Light", "Moul", serif;
            font-weight: normal;
        }

        .kingdom {
            text-align: center;
            margin-bottom: 4px;
        }

        .kingdom div:first-child {
            font-size: 15px;
        }

        .kingdom div:nth-child(2) {
            font-size: 13px;
        }

        .kingdom .ornament {
            font-size: 11px;
            letter-spacing: 2px;
            line-height: 0;
            margin-top: 2px;
        }

        .kingdom .ornament img {
            width: 112px;
            height: auto;
        }

        .council {
            display: inline-block;
            text-align: center;
            margin-top: -6px;
        }

        .council img {
            width: 64px;
            height: 64px;
            object-fit: contain;
        }

        .council .name {
            font-size: 12px;
        }

        .council .number {
            margin-top: 4px;
            font-size: 12px;
        }

        .title {
            text-align: center;
            font-size: 13px;
            margin: 10px 0 12px;
            line-height: 1.8;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            display: table-header-group;
        }

        tr {
            break-inside: avoid;
        }

        th, td {
            border: 1px solid #000;
            padding: 2px 4px;
            text-align: center;
            vertical-align: middle;
        }

        th {
            font-weight: normal;
        }

        td {
            font-family: Arial, "Noto Sans Khmer", sans-serif;
            font-size: 10.5px;
        }

        td.kh {
            font-family: "Khmer OS Siemreap", "Noto Sans Khmer", sans-serif;
            font-size: 11px;
        }

        td.left {
            text-align: left;
        }
    </style>
</head>
<body>
    <div class="kingdom moul">
        <div>ព្រះរាជាណាចក្រកម្ពុជា</div>
        <div>ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
        <div class="ornament">
            @if ($ornament ?? null)
                <img src="{{ $ornament }}" alt="">
            @else
                ---------------
            @endif
        </div>
    </div>

    <div class="council">
        @if ($logo)
            <img src="{{ $logo }}" alt="">
        @endif
        <div class="name moul">គណៈគ្រូពេទ្យកម្ពុជា</div>
        <div class="number">លេខៈ {{ $documentNumber ?: '....................' }}</div>
    </div>

    <div class="title moul">
        @foreach ($titleLines as $line)
            <div>{{ $line }}</div>
        @endforeach
    </div>

    <table>
        <thead>
            <tr>
                <th rowspan="2" style="width: 30px">ល.រ</th>
                <th rowspan="2" style="width: 90px">អត្តលេខ</th>
                <th rowspan="2" style="width: 44px">ជំនាន់</th>
                <th rowspan="2" style="width: 40px">ឆ្នាំទី</th>
                <th colspan="2">គោត្តនាម និងនាម</th>
                <th rowspan="2" style="width: 34px">ភេទ</th>
                <th colspan="3">ថ្ងៃខែឆ្នាំកំណើត</th>
                <th rowspan="2" style="width: 96px">លេខបញ្ជិកា</th>
                <th colspan="2">សុពលភាព</th>
                <th rowspan="2" style="width: 84px">សាកលវិទ្យាល័យ</th>
                <th rowspan="2" style="width: 56px">ផ្សេងៗ</th>
            </tr>
            <tr>
                <th>ខ្មែរ</th>
                <th>ឡាតាំង</th>
                <th style="width: 30px">ថ្ងៃ</th>
                <th style="width: 36px">ខែ</th>
                <th style="width: 40px">ឆ្នាំ</th>
                <th style="width: 50px">ចាប់ពី</th>
                <th style="width: 50px">ផុត</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($students as $i => $student)
                @php
                    $batch = $student->schoolBatch;
                    $dob = $student->date_of_birth;
                    $sexKh = $student->sex?->name_2 ? mb_substr($student->sex->name_2, 0, 1) : ($student->sex?->name ?? '');
                @endphp
                <tr>
                    <td class="kh">{{ $kh($i + 1) }}</td>
                    <td>{{ $student->student_code }}</td>
                    <td>{{ $batch?->batch_name ?: $batch?->batch_name_kh }}</td>
                    <td>{{ $student->academic_standing }}</td>
                    <td class="kh left">{{ $student->name_kh }}</td>
                    <td class="left">{{ mb_strtoupper($student->name) }}</td>
                    <td class="kh">{{ $sexKh }}</td>
                    <td>{{ $dob?->format('d') }}</td>
                    <td>{{ $dob?->format('M') }}</td>
                    <td>{{ $dob?->format('Y') }}</td>
                    <td>{{ $student->register_number }}</td>
                    <td>{{ $monthYear($batch?->start_date) }}</td>
                    <td>{{ $monthYear($batch?->expire_date) }}</td>
                    <td>{{ $batch?->school?->code }}</td>
                    <td></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
