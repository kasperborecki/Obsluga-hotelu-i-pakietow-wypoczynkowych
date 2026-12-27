# Obsluga-hotelu-i-pakietow-wypoczynkowych

Lista ról:

Imie Nazwisko Rola wiodąca / Backup
Paweł Angielczyk Product Owner / Programista interfejsu użytkownika
Bartłomiej Praczukowski Koordynator projektu / Product Owner
Janek Rothe Analityk i projektant rozwiązania / Koordynator Projektu
Kasper Borecki Programista backendu / DevOps - integrator
Aleksander Anuszewski Programista backendu / Programista interfejsu użytkownika
Antoni Seniw Programista interfejsu użytkownika / Programista backendu
Maciej Czapski Tester Automatyczny / Tester manualny
Szymon Dudziński Tester manualny / Tester Automatyczny
Denis Bichler DevOps - integrator / Koordynator Projektu

## Uruchomienie aplikacji hotelowej

Wymagane: Docker Compose. Skopiuj `.env.example` do `.env`, ustaw unikalne
`DB_PASSWORD` i `MYSQL_ROOT_PASSWORD`, a także dane demonstracyjne `DEMO_CLIENT_*`
oraz `DEMO_STAFF_*`. Hasło klienta i personelu musi mieć co najmniej 12 znaków.
Opcjonalnie ustaw `DEMO_SUPERADMIN_*`, aby seed założył konto SUPERADMIN.
Nie używaj tych haseł w środowisku produkcyjnym.

```powershell
if (!(Test-Path .env)) { Copy-Item .env.example .env }
docker compose up -d --build
docker compose exec app php artisan key:generate --force
docker compose exec app sh -lc "mkdir -p storage/keys && openssl genpkey -algorithm RSA -out storage/keys/jwt-private.pem -pkeyopt rsa_keygen_bits:2048 && openssl pkey -in storage/keys/jwt-private.pem -pubout -out storage/keys/jwt-public.pem"
```

W `.env` ustaw ścieżki kluczy zgodnie z kontenerem, np.
`JWT_PRIVATE_KEY_PATH=/var/www/html/storage/keys/jwt-private.pem` oraz
`JWT_PUBLIC_KEY_PATH=/var/www/html/storage/keys/jwt-public.pem`, a następnie
zrestartuj aplikację i workera. W środowisku produkcyjnym skonfiguruj również
`SWAGGER_DOCS_USERNAME` i `SWAGGER_DOCS_PASSWORD_HASH`; bez tych wartości Swagger
UI nie jest publicznie dostępny. Zastosuj migracje, dane demonstracyjne i
wygeneruj dokumentację:

```powershell
docker compose restart app worker
docker compose exec app php artisan migrate --seed --no-interaction
docker compose exec app php artisan l5-swagger:generate --no-interaction
```

Aplikacja działa pod `http://localhost:8000`, Swagger UI pod
`http://localhost:8000/api/documentation`, a frontendowy serwer Vite pod
`http://localhost:5173`. Formularze rejestracji/logowania i rezerwacji są na
stronie głównej; ekran personelu jest pod `/staff`. Dane do logowania są
wartościami ustawionymi w `DEMO_CLIENT_EMAIL`/`DEMO_CLIENT_PASSWORD` lub
`DEMO_STAFF_EMAIL`/`DEMO_STAFF_PASSWORD` w lokalnym `.env`. Seeding pomija konto,
jeśli odpowiednie zmienne nie są ustawione.

Superadministratora można utworzyć lub zaktualizować poleceniem:

```powershell
docker compose exec app php artisan hotel:create-super-admin superadmin@example.com --name="Super Administrator" --password="SilneHaslo123!"
```

Do sprawdzenia zmian:

```powershell
docker compose exec app php artisan test --compact
docker compose exec frontend npm run types:check
docker compose exec frontend npm run test:ui
docker compose exec frontend npm run build
```

Integracje A/B/D wymagają uzgodnionych adresów i sekretów partnerów. Ich
tymczasowe kontrakty oraz pozostałe decyzje opisano w `docs/assumptions.md`.

Na ekranie szczegółów można pobrać potwierdzenie PDF z aktualnym statusem.
Endpoint `GET /api/v1/reservations/{id}/confirmation` jest rozszerzeniem API:
klient i partner D widzą tylko własne rezerwacje, a STAFF i SUPERADMIN dowolne.
