<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <style>
        @page {
            size: A4;
            margin: 0;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10pt;
            margin: 0;
            padding: 0;
        }





        td {
            width: 90mm;
            height: 10mm;
            padding: 10mm 0mm 3mm 10mm;
            vertical-align: top;
            box-sizing: border-box;
        }

        p {
            margin: 0;
            line-height: 1.0;
        }

        .bold {
            font-weight: bold;
        }
    </style>
</head>
<body>

@php
    use Illuminate\Support\Str;

    $languageMap = [
        1 => 'D',
        2 => 'F',
        3 => 'I',
        4 => 'E',
    ];

    $etiketten = [];

    foreach ($sterilizers as $s) {
        $a = $s->address;
        $langCode = $languageMap[$a->language_id] ?? '';

        $etiketten[] = [
            'line1' => "MQ-{$a->id}{$langCode}",
            'line2' => $a->salutation,
            'line3' => $a->name,
            'line4' => $a->address2,
            'line5' => $a->address,
            'line6' => "{$a->postal_code} {$a->city}",
        ];
    }
@endphp

@foreach(array_chunk($etiketten,14) as $index => $seite)
    <table style="margin-left: 5mm; margin-top: 5mm; {{ $index > 0 ? 'page-break-before: always;' : '' }}">
        @foreach(array_chunk($seite, 2) as $reihe)
            <tr>
                @foreach($reihe as $etikett)
                    <td>
                        <p class="bold">{{ $etikett['line1'] }}</p>

                        @if(!empty($etikett['line2']))
                            <p>{{ $etikett['line2'] }}</p>
                        @endif

                        <p>{{ $etikett['line3'] }}</p>

                        @if(!empty($etikett['line4']))
                            <p>{{ $etikett['line4'] }}</p>
                        @endif

                        <p>{{ $etikett['line5'] }}</p>
                        <p>{{ $etikett['line6'] }}</p>
                    </td>
                @endforeach

                @for($i = count($reihe); $i < 2; $i++)
                    <td></td>
                @endfor
            </tr>
        @endforeach
    </table>
@endforeach

</body>
</html>