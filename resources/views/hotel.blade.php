<!DOCTYPE html>
<html lang="pl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f7f4ed">
        <title>{{ config('app.name', 'Hotel') }} — odpocznij po swojemu</title>
        @fonts
        @vite(['resources/css/hotel.css', 'resources/js/hotel.ts'])
    </head>
    <body>
        <div id="hotel-app"></div>
    </body>
</html>
