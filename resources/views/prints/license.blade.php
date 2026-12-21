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
    $nationKh  = $i?->nationality?->name_2 ?: ($i?->nationality?->name ?: '—');
    $nationEn  = $i?->nationality?->name ?: '—';
    $addressKh = $i?->province?->name_2 ?: ($i?->province?->name ?: '—');
    $addressEn = $i?->province?->name ?: '—';
    $locKh     = $addressKh;
    $locEn     = $addressEn;
    $licTypeKh = $i?->licenseType?->name_2 ?: ($i?->licenseType?->name ?: '—');
    $licTypeEn = $i?->licenseType?->name ?: '—';
    $regNoEn   = $i?->register_number ?: '—';
    $regNoKh   = $regNoEn === '—' ? '—' : $toKh($regNoEn);
    $fromKh    = $dateKh($i?->approved_license_date);
    $fromEn    = $dateEn($i?->approved_license_date);
    $toDateKh  = $dateKh($i?->license_expire_date);
    $toDateEn  = $dateEn($i?->license_expire_date);
    $issueDate = $dateKh(now());
@endphp
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RFMS</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Khmer:wght@100..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Moul&display=swap" rel="stylesheet">
    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }

        body {
            font-family: "Noto Sans Khmer", sans-serif;
            font-size: 12px;
        }

        .moul {
            font-family: "Moul", serif !important;
        }

        .time {
            font-family: "Times New Roman", Times, serif;
        }

        /* Letterhead blue, same as the member card. */
        .letterhead {
            color: #2e3192;
        }

        .sans {
            font-family: Arial, Helvetica, sans-serif;
        }

        .custom-border {
            border: 1px solid rgba(0, 0, 0, 0.3);
        }

        .a4-paper {
            width: 297mm;
            height: 210mm;
            padding: 5mm;
            background: white;
        }
    </style>
</head>

<body>
    <div class="a4-paper mx-auto">
        <!-- Letterhead: council (left) · title (middle) · kingdom motto (right) -->
        <div class="flex justify-between items-stretch mx-[60px] mt-[25px]">
            <div class="w-[30%] flex flex-col items-center text-center letterhead">
                @if (!empty($logo))
                    <img src="{{ $logo }}" class="w-[105px] h-[105px] object-contain mb-2" alt="" />
                @endif
                <div class="moul text-[14px] leading-[1.9]">គណៈគ្រូពេទ្យកម្ពុជា</div>
                <div class="sans font-bold text-[13px]">Medical Council of Cambodia</div>
                <div class="moul text-[14px] leading-[1.9]">ក្រុមប្រឹក្សាគណៈគ្រូពេទ្យជាតិ</div>
                <div class="sans font-bold text-[13px]">National Medical Council Board</div>
            </div>
            <!-- Level with the council name, as on the printed form -->
            <div class="w-[40%] flex flex-col items-center justify-end pb-[48px]">
                <div class="moul text-[16px]">អាជ្ញាបណ្ណវេជ្ជសាស្ត្រ</div>
                <div class="time text-[18px] font-semibold">Medical License</div>
            </div>
            <div class="w-[30%] flex flex-col items-center text-center letterhead">
                <div class="moul text-[15px] leading-[1.9]">ព្រះរាជាណាចក្រកម្ពុជា</div>
                <div class="sans font-bold text-[13px]">Kingdom of Cambodia</div>
                <div class="moul text-[15px] leading-[1.9]">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
                <div class="sans font-bold text-[13px]">Nation-Religion-King</div>
            </div>
        </div>
        <div class="mt-[40px] flex justify-between mx-[100px]">
            <div class="w-[45%]">
                <div class="text-[12px]">
                    ក្រុមប្រឹក្សាគណៈគ្រូពេទ្យជាតិកម្ពុជា សូមបញ្ជាក់ថាៈ
                </div>
                <div class="text-[12px] mt-2 flex w-full gap-2">
                    <div class="flex items-end w-[70%] gap-2">
                        <div>លោក/លោកស្រី</div>
                        <div class="flex-1 font-light border-b border-dotted border-black/50 text-center">
                            <span class="moul text-[10px]">{{ $nameKh }}</span>
                        </div>
                    </div>
                    <div class="flex items-end w-[30%] gap-2">
                        <div>ភេទ</div>
                        <div class="flex-1 font-light border-b border-dotted border-black/50 text-center">
                            <span class="moul text-[10px]">{{ $genderKh }}</span>
                        </div>
                    </div>
                </div>
                <div class="text-[12px] mt-2 flex w-full gap-2">
                    <div class="flex items-end w-[70%] gap-2">
                        <div>ថ្ងៃខែឆ្នាំកំណើត</div>
                        <div class="flex-1 font-light border-b border-dotted border-black/50 text-center">
                            <span class="moul text-[10px]">{{ $dateKh($i?->date_of_birth) }}</span>
                        </div>
                    </div>
                    <div class="flex items-end w-[30%] gap-2">
                        <div>សញ្ជាតិ</div>
                        <div class="flex-1 font-light border-b border-dotted border-black/50 text-center">
                            <span class="moul text-[10px]">{{ $nationKh }}</span>
                        </div>
                    </div>
                </div>
                <div class="text-[12px] mt-2 flex w-full gap-2">
                    <div class="flex items-end w-[100%] gap-2">
                        <div>អាសយដ្ឋានបច្ចុប្បន្ន</div>
                        <div class="flex-1 font-light border-b border-dotted border-black/50 text-center">
                            <span class="moul text-[10px]">{{ $addressKh }}</span>
                        </div>
                    </div>
                </div>
                <div class="text-[12px] mt-2 flex w-full gap-2">
                    <div class="flex items-end w-[100%] gap-2">
                        <div>មានលេខបញ្ជិកា</div>
                        <div class="flex-1 font-light border-b border-dotted border-black/50 text-center">
                            <span class="moul text-[10px]">{{ $regNoKh }}</span>
                        </div>
                        <div>បានបំពេញគ្រប់លក្ខខណ្ឌដើម្បីប្រកបវិជ្ជាជីវៈវេជ្ជសាស្ត្រ</div>
                    </div>
                </div>
                <div class="text-[12px] mt-2 flex flex-wrap w-full">
                    <div class="flex items-end gap-2 min-w-[70%]">
                        <div>ប្រភេទ</div>
                        <div class="flex-1 font-light border-b border-dotted border-black/50 text-center">
                            <span class="moul text-[10px]">{{ $licTypeKh }}</span>
                        </div>
                    </div>
                    <div class="flex items-end gap-2 min-w-[30%]">
                        <div>នៅ</div>
                        <div class="flex-1 font-light border-b border-dotted border-black/50 text-center">
                            <span class="moul text-[10px]">{{ $locKh }}</span>
                        </div>
                    </div>
                </div>

                <div class="text-[12px] mt-2 flex w-full gap-2">
                    <div class="flex items-end w-[50%] gap-2">
                        <div>ចាប់ពី</div>
                        <div class="flex-1 font-light border-b border-dotted border-black/50 text-center">
                            <span class="moul text-[10px]">{{ $fromKh }}</span>
                        </div>
                    </div>
                    <div class="flex items-end w-[50%] gap-2">
                        <div>ដល់</div>
                        <div class="flex-1 font-light border-b border-dotted border-black/50 text-center">
                            <span class="moul text-[10px]">{{ $toDateKh }}</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="w-[45%] time">
                <div class="text-[12px]">
                    The National Medical Council of Cambodia certifies that:
                </div>
                <div class="text-[12px] mt-2 flex w-full gap-2">
                    <div class="flex items-end w-[70%] gap-2">
                        <div>Mr/Mrs</div>
                        <div class="flex-1 font-light border-b border-dotted border-black/50 text-center">
                            <span class="time text-[12px] font-semibold">{{ $nameEn }}</span>
                        </div>
                    </div>
                    <div class="flex items-end w-[30%] gap-2">
                        <div>Sex</div>
                        <div class="flex-1 font-light border-b border-dotted border-black/50 text-center">
                            <span class="time text-[12px] font-semibold">{{ $genderEn }}</span>
                        </div>
                    </div>
                </div>
                <div class="text-[12px] mt-2 flex w-full gap-2">
                    <div class="flex items-end w-[60%] gap-2">
                        <div>Date of Birth</div>
                        <div class="flex-1 font-light border-b border-dotted border-black/50 text-center">
                            <span class="time text-[12px] font-semibold">{{ $dateEn($i?->date_of_birth) }}</span>
                        </div>
                    </div>
                    <div class="flex items-end w-[40%] gap-2">
                        <div>Nationality</div>
                        <div class="flex-1 font-light border-b border-dotted border-black/50 text-center">
                            <span class="time text-[12px] font-semibold">{{ $nationEn }}</span>
                        </div>
                    </div>
                </div>
                <div class="text-[12px] mt-2 flex w-full gap-2">
                    <div class="flex items-end w-[100%] gap-2">
                        <div>Current address</div>
                        <div class="flex-1 font-light border-b border-dotted border-black/50 text-center">
                            <span class="time text-[12px] font-semibold">{{ $addressEn }}</span>
                        </div>
                    </div>
                </div>
                <div class="text-[12px] mt-2 flex w-full gap-2">
                    <div class="flex items-end w-[100%] gap-2">
                        <div>Registered Number</div>
                        <div class="flex-1 font-light border-b border-dotted border-black/50 text-center">
                            <span class="time text-[12px] font-semibold">{{ $regNoEn }}</span>
                        </div>
                        <div>and having fullfilled to the requirements of the</div>
                    </div>
                </div>
                <div class="text-[12px] mt-2 flex flex-wrap w-full">
                    <div class="flex items-end min-w-[70%]">
                        <div>Medical Council for Type</div>
                        <div class="flex-1 font-light border-b border-dotted border-black/50 text-center">
                            <span class="time text-[12px] font-semibold">{{ $licTypeEn }}</span>
                        </div>
                    </div>
                    <div class="flex items-end min-w-[30%]">
                        <div>at</div>
                        <div class="flex-1 font-light border-b border-dotted border-black/50 text-center">
                            <span class="time text-[12px] font-semibold">{{ $locEn }}</span>
                        </div>
                    </div>
                </div>
                <div class="text-[12px] mt-2 flex w-full gap-2">
                    <div class="flex items-end w-[50%] gap-2">
                        <div>From</div>
                        <div class="flex-1 font-light border-b border-dotted border-black/50 text-center">
                            <span class="time text-[12px] font-semibold">{{ $fromEn }}</span>
                        </div>
                    </div>
                    <div class="flex items-end w-[50%] gap-2">
                        <div>To</div>
                        <div class="flex-1 font-light border-b border-dotted border-black/50 text-center">
                            <span class="time text-[12px] font-semibold">{{ $toDateEn }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="text-[12px] mt-5 flex w-full items-start justify-center">
            <!-- QR sits in the left third, lined up with the Khmer column and bottom-aligned with the photo -->
            <div class="w-1/3 self-stretch flex items-end ps-[100px]">
                <img src="{{ $qrCode }}" class="w-[90px] object-cover" />
            </div>
            <div class="flex items-end justify-center w-1/3">
                @if (!empty($profileImage))
                    <img src="{{ $profileImage }}" class="w-[130px] object-cover" />
                @else
                    <div class="w-[130px] h-[160px] border border-gray-400 flex items-center justify-center text-[9px] text-gray-400 text-center">4x6 Photo<br>រូបថត</div>
                @endif
            </div>
            <div class="flex flex-col items-start gap-2 w-1/3">
                <div class="flex">
                    <div class="me-2">ភ្នំពេញ <span class="time">Phnom Penh</span> :</div>
                    <div class="flex-1 font-light border-b border-dotted border-black/50 text-center">
                        <span class="moul text-[12px]">{{ $issueDate }}</span>
                    </div>
                </div>
                <div>ជ.ក្រុមប្រឹក្សាគណៈគ្រូពេទ្យជាតិ</div>
                <div class="time">For The National Medical Council Board</div>
                <div>ប្រធាន <span class="time">President</span></div>
            </div>
        </div>
    </div>
</body>

</html>
