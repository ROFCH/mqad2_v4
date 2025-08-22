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
            font-size: 7pt;
            margin: 0;
            padding: 0;
        }

        table {
            border-collapse: collapse;
            margin-left:12mm;
            margin-top: 12mm;
            
        }

        tr {
            height: 21.2mm;
        }

        td {
            width: 36mm;
            height: 19mm;
            padding: 1mm;
            vertical-align: top;
            box-sizing: border-box;
        }

        p {
            margin: 0;
            font-size: 6.8pt;
            line-height: 1.1;
            word-break: break-word;
        }

        .bold {
            font-weight: bold;
        }
    </style>
</head>
<body>

@php
    use Illuminate\Support\Str;

    $etiketten = [];
    foreach ($sterilizers as $s) {
        for ($i = 1; $i <= 5; $i++) {
            $etiketten[] = [
                'line1' => "{$i} - {$s->address_id} Lot {$s->inc_lot}",
                'line2' => $s->address->name,
            ];
        }
    }
@endphp

@foreach(array_chunk($etiketten, 65) as $index => $seite)
    <table style="border-collapse: collapse;
                  margin-left: 12mm;
                  margin-top: 12mm;
                  {{ $index > 0 ? 'page-break-before: always;' : '' }}">

        @foreach(array_chunk($seite, 5) as $reihe)
            <tr>
                @foreach($reihe as $etikett)
                    <td>
                        <p class="bold">{{ mb_substr($etikett['line1'], 0, 20) }}</p>
                        <p>{{ mb_substr($etikett['line2'], 0, 20) }}</p>
                    </td>
                @endforeach

                @for($i = count($reihe); $i < 5; $i++)
                    <td></td>
                @endfor
            </tr>
        @endforeach
    </table>
@endforeach

</body>
</html>
