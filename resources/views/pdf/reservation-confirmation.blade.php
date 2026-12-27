<!doctype html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <title>Potwierdzenie rezerwacji</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #23332a; font-size: 12px; }
        h1 { font-size: 23px; margin-bottom: 8px; }
        h2 { font-size: 15px; margin-top: 28px; }
        .brand { color: #315a40; font-size: 14px; }
        .status { padding: 10px; background: #edf2ee; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 8px 0; border-bottom: 1px solid #dfe6e1; text-align: left; vertical-align: top; }
        th { width: 40%; font-weight: normal; color: #56665c; }
    </style>
</head>
<body>
    <p class="brand">Dwór Leśny</p>
    <h1>Potwierdzenie rezerwacji</h1>
    <p>Numer: {{ $reservation->public_id }}</p>
    <p class="status">Status: {{ $reservation->status }}</p>
    <h2>Szczegóły pobytu</h2>
    <table>
        <tr><th>Pokój</th><td>{{ $reservation->room->number }}</td></tr>
        <tr><th>Przyjazd</th><td>{{ $reservation->check_in->format('Y-m-d') }}</td></tr>
        <tr><th>Wyjazd</th><td>{{ $reservation->check_out->format('Y-m-d') }}</td></tr>
        <tr><th>Liczba gości</th><td>{{ $reservation->guests }}</td></tr>
        @if ($reservation->package)
            <tr><th>Pakiet</th><td>{{ $reservation->package->name }}</td></tr>
        @endif
        <tr><th>Łączna cena</th><td>{{ number_format((float) $reservation->total_price, 2, ',', ' ') }} {{ $reservation->currency }}</td></tr>
    </table>
    <h2>Dane gościa</h2>
    <table>
        <tr><th>Imię i nazwisko</th><td>{{ $reservation->guest_first_name }} {{ $reservation->guest_last_name }}</td></tr>
        <tr><th>E-mail</th><td>{{ $reservation->guest_email }}</td></tr>
        <tr><th>Telefon</th><td>{{ $reservation->guest_phone }}</td></tr>
    </table>
</body>
</html>
