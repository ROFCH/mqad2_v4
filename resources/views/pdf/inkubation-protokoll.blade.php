<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <style>
        @page {
            size: A4 landscape;
            margin: 20mm;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10pt;
            margin: 0;
        }

        h2 {
            text-align: center;
            margin-bottom: 1rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        th, td {
            border: 1px solid #000;
            padding: 4px;
            text-align: left;
            font-size: 9pt;
        }

        .footer {
            margin-top: 2rem;
        }

        .footer p {
            margin: 6px 0;
        }

        .right {
            float: right;
        }
    </style>
</head>
<body>
    <h2>Inkubations-Protokoll der I-Lot Nr. {{ $incLot }}</h2>

    <table>
        <thead>
            <tr>
                <th style="width: 3%;">Nr.</th>
                <th style="width: 10%;">Teilnehmer-Nr.</th>
                <th style="width: 20%;">Name</th>
                <th style="width: 5%;">Gerät</th>
                <th style="width: 4%;">1</th>
                <th style="width: 4%;">2</th>
                <th style="width: 4%;">3</th>
                <th style="width: 4%;">4</th>
                <th style="width: 4%;">5</th>
                <th>Bemerkung</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sterilizers as $index => $s)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $s->address_id }}</td>
                    <td>{{ $s->address->name ?? '-' }}</td>
                    <td>{{ $s->geraet }}</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        <p><strong>Legende:</strong> – negativ, + positiv, 0 nicht ablesbar</p>

        <p>Angesetzt am: _________________________ &nbsp;&nbsp;&nbsp;&nbsp; Unterschrift: _________________________</p>
        <p>Abgelesen am: _________________________ &nbsp;&nbsp;&nbsp;&nbsp; Unterschrift: _________________________</p>
        <p>Versand am: _________________________</p>
    </div>
</body>
</html>