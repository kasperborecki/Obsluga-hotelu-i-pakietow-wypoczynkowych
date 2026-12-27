<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\OpenApi(
    openapi: '3.1.0',
    info: new OA\Info(
        title: 'Hotel and Leisure Packages API',
        version: '1.0.0',
        description: 'Kontrakt zgodny z dokumentacją projektu w wersji 1.0. Ścieżki W są wewnętrzne i nie mogą być publikowane przez publiczny reverse proxy.',
    ),
    servers: [
        new OA\Server(url: 'https://api.hotel.example', description: 'Publiczne API'),
        new OA\Server(url: 'https://hotel.internal.example', description: 'Wewnętrzne API; sieć prywatna'),
    ],
    tags: [
        new OA\Tag(name: 'Rooms', description: 'Publiczny katalog pokoi.'),
        new OA\Tag(name: 'Packages', description: 'Publiczny katalog aktywnych pakietów.'),
        new OA\Tag(name: 'Availability', description: 'Publiczne sprawdzanie dostępności bez danych rezerwujących.'),
        new OA\Tag(name: 'Reservations', description: 'Chronione operacje na rezerwacjach.'),
        new OA\Tag(name: 'Internal', description: 'Operacje wyłącznie dla modułu rezerwacji.'),
        new OA\Tag(name: 'Authentication', description: 'Pomocnicze operacje rejestracji, logowania i OAuth; poza ośmioma endpointami kontraktowymi.'),
    ],
)]
#[OA\Components(
    securitySchemes: [
        new OA\SecurityScheme(
            securityScheme: 'UserJwt',
            type: 'http',
            scheme: 'bearer',
            bearerFormat: 'JWT',
            description: 'Token JWT użytkownika; weryfikowane są podpis, issuer, audience, exp oraz status konta.',
        ),
        new OA\SecurityScheme(
            securityScheme: 'ServiceOAuth',
            type: 'oauth2',
            description: 'OAuth 2.0 Client Credentials dla A, B, D i modułu rezerwacji. Endpoint jest pomocniczy i poza ośmioma operacjami kontraktowymi.',
            flows: [
                new OA\Flow(
                    flow: 'clientCredentials',
                    tokenUrl: 'https://api.hotel.example/oauth/token',
                    scopes: [
                        'reservations:create' => 'Tworzenie rezerwacji przez konto D.',
                        'reservations:read' => 'Odczyt rezerwacji przez uprawnione konto usługi.',
                        'reservations:cancel' => 'Anulowanie rezerwacji przez konto D.',
                        'internal:partner-cancel' => 'W-01 dla konta modułu rezerwacji.',
                        'internal:voucher-redeem' => 'W-02 dla konta modułu rezerwacji.',
                    ],
                ),
            ],
        ),
    ],
    responses: [
        new OA\Response(
            response: 'Unauthorized',
            description: 'Brak, nieprawidłowy lub wygasły token.',
            content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['error' => 'UNAUTHORIZED', 'message' => 'Wymagany ważny token.']),
        ),
        new OA\Response(
            response: 'Forbidden',
            description: 'Poprawna tożsamość bez uprawnienia do operacji.',
            content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['error' => 'FORBIDDEN', 'message' => 'Brak uprawnień do tej operacji.']),
        ),
        new OA\Response(
            response: 'ReservationNotFound',
            description: 'Rezerwacja nie istnieje albo jest poza widocznością wywołującego.',
            content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['error' => 'NOT_FOUND', 'message' => 'Nie znaleziono rezerwacji.']),
        ),
        new OA\Response(
            response: 'CatalogNotFound',
            description: 'Nie znaleziono pokoju lub pakietu.',
            content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['error' => 'NOT_FOUND', 'message' => 'Nie znaleziono pokoju lub pakietu.']),
        ),
        new OA\Response(
            response: 'RoomUnavailable',
            description: 'Pokój jest zajęty w wybranym terminie.',
            content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['error' => 'ROOM_NOT_AVAILABLE', 'message' => 'Pokój jest niedostępny w tym terminie.']),
        ),
        new OA\Response(
            response: 'PackageUnavailable',
            description: 'Pakiet jest niedostępny w wybranym terminie.',
            content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['error' => 'PACKAGE_NOT_AVAILABLE', 'message' => 'Pakiet jest niedostępny w tym terminie.']),
        ),
        new OA\Response(
            response: 'VoucherInvalid',
            description: 'Voucher jest nieważny lub został już wykorzystany.',
            content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['error' => 'VOUCHER_INVALID', 'message' => 'Voucher jest nieważny lub wykorzystany.']),
        ),
        new OA\Response(
            response: 'ReservationNotActive',
            description: 'Rezerwacja nie jest aktywna.',
            content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['error' => 'RESERVATION_NOT_ACTIVE', 'message' => 'Rezerwacja nie jest aktywna.']),
        ),
        new OA\Response(
            response: 'ReservationNotCancelled',
            description: 'Rezerwacja nie została wcześniej anulowana.',
            content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['error' => 'RESERVATION_NOT_CANCELLED', 'message' => 'Najpierw anuluj rezerwację.']),
        ),
        new OA\Response(
            response: 'RedemptionNotAllowed',
            description: 'Brak vouchera albo pobyt nie został zakończony.',
            content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['error' => 'REDEMPTION_NOT_ALLOWED', 'message' => 'Nie można potwierdzić wykorzystania vouchera.']),
        ),
        new OA\Response(
            response: 'PartnerCancelError',
            description: 'Partner nie potwierdził anulowania w limicie 5 sekund.',
            content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['error' => 'PARTNER_ERROR', 'message' => 'Partner nie potwierdził anulowania.']),
        ),
        new OA\Response(
            response: 'VoucherPartnerError',
            description: 'System D nie potwierdził operacji w limicie 5 sekund.',
            content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['error' => 'PARTNER_ERROR', 'message' => 'System D nie potwierdził operacji.']),
        ),
        new OA\Response(
            response: 'InternalError',
            description: 'Nieoczekiwany błąd serwera.',
            content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['error' => 'INTERNAL_ERROR', 'message' => 'Wystąpił błąd serwera.']),
        ),
        new OA\Response(
            response: 'AvailabilityValidationError',
            description: 'Nieprawidłowe daty lub liczba gości.',
            content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['error' => 'VALIDATION_ERROR', 'message' => 'Nieprawidłowe daty lub liczba gości.']),
        ),
        new OA\Response(
            response: 'ReservationValidationError',
            description: 'Nieprawidłowe dane rezerwacji.',
            content: new OA\JsonContent(ref: '#/components/schemas/ApiError', example: ['error' => 'VALIDATION_ERROR', 'message' => 'Nieprawidłowe dane rezerwacji.']),
        ),
    ],
)]
final class HotelApiDocumentation
{
    #[OA\Get(
        path: '/api/v1/rooms',
        operationId: 'listRooms',
        summary: 'Pobierz katalog pokoi (ZP-01)',
        description: 'Publiczny katalog bez danych rezerwacji i danych osobowych. Dostępny wszystkim rolom.',
        tags: ['Rooms'],
        security: [],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Lista pokoi.',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/Room'))],
                    example: ['items' => [['id' => 'R-101', 'number' => '101', 'type' => 'DWUOSOBOWY', 'capacity' => 2, 'amenities' => ['WIFI', 'TV'], 'pricePerNight' => 320.00, 'currency' => 'PLN']]],
                ),
            ),
            new OA\Response(response: 500, ref: '#/components/responses/InternalError'),
        ],
    )]
    public function listRooms(): void {}

    #[OA\Get(
        path: '/api/v1/packages',
        operationId: 'listPackages',
        summary: 'Pobierz aktywne pakiety (ZP-02)',
        description: 'Publiczny katalog zawierający wyłącznie aktywne pakiety.',
        tags: ['Packages'],
        security: [],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Aktywne pakiety.',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/Package'))],
                    example: ['items' => [['id' => 'P-01', 'name' => 'Weekend SPA', 'description' => 'Pobyt z masażem i treningiem', 'price' => 890.00, 'currency' => 'PLN', 'durationDays' => 2, 'services' => ['MASAŻ', 'TRENING']]]],
                ),
            ),
            new OA\Response(response: 500, ref: '#/components/responses/InternalError'),
        ],
    )]
    public function listPackages(): void {}

    #[OA\Get(
        path: '/api/v1/availability',
        operationId: 'checkAvailability',
        summary: 'Sprawdź dostępność pokoi (ZP-03)',
        description: 'Zajęte pokoje nie są zwracane. Odpowiedź nie ujawnia danych rezerwujących. Pusty wynik ma items: []. Przedział pobytu: [from, to).',
        tags: ['Availability'],
        security: [],
        parameters: [
            new OA\Parameter(name: 'from', in: 'query', required: true, description: 'Data zameldowania YYYY-MM-DD.', schema: new OA\Schema(type: 'string', format: 'date'), example: '2026-12-10'),
            new OA\Parameter(name: 'to', in: 'query', required: true, description: 'Data wymeldowania, późniejsza niż from.', schema: new OA\Schema(type: 'string', format: 'date'), example: '2026-12-12'),
            new OA\Parameter(name: 'guests', in: 'query', required: true, description: 'Liczba gości co najmniej 1.', schema: new OA\Schema(type: 'integer', minimum: 1), example: 2),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Pokoje dostępne dla kryteriów; items może być puste.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/AvailabilityResponse',
                    example: ['from' => '2026-12-10', 'to' => '2026-12-12', 'guests' => 2, 'items' => [['id' => 'R-101', 'number' => '101', 'type' => 'DWUOSOBOWY', 'capacity' => 2, 'amenities' => ['WIFI', 'TV'], 'pricePerNight' => 320.00, 'currency' => 'PLN']]],
                ),
            ),
            new OA\Response(response: 400, ref: '#/components/responses/AvailabilityValidationError'),
        ],
    )]
    public function checkAvailability(): void {}

    #[OA\Post(
        path: '/api/v1/reservations',
        operationId: 'createReservation',
        summary: 'Utwórz rezerwację (ZT-01)',
        description: 'Klient tworzy wyłącznie rezerwację własną; właściciel pochodzi z tokenu. D może tworzyć wyłącznie rezerwacje po sprzedaży vouchera. STAFF, A, B i gość nie mają dostępu. Cena jest obliczana po stronie serwera.',
        tags: ['Reservations'],
        security: [['UserJwt' => []], ['ServiceOAuth' => ['reservations:create']]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/CreateReservationRequest'),
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Rezerwacja utworzona.',
                headers: [new OA\Header(header: 'Location', description: 'URI utworzonej rezerwacji.', schema: new OA\Schema(type: 'string'), example: '/api/v1/reservations/RES-0001')],
                content: new OA\JsonContent(ref: '#/components/schemas/ReservationCreated'),
            ),
            new OA\Response(response: 400, ref: '#/components/responses/ReservationValidationError'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/CatalogNotFound'),
            new OA\Response(
                response: 409,
                description: 'Pokój lub pakiet jest niedostępny w wybranym terminie.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ApiError',
                    examples: [
                        new OA\Examples(example: 'roomNotAvailable', summary: 'Pokój jest zajęty.', value: ['error' => 'ROOM_NOT_AVAILABLE', 'message' => 'Pokój jest niedostępny w tym terminie.']),
                        new OA\Examples(example: 'packageNotAvailable', summary: 'Pakiet jest niedostępny.', value: ['error' => 'PACKAGE_NOT_AVAILABLE', 'message' => 'Pakiet jest niedostępny w tym terminie.']),
                    ],
                ),
            ),
            new OA\Response(response: 422, ref: '#/components/responses/VoucherInvalid'),
        ],
    )]
    public function createReservation(): void {}

    #[OA\Get(
        path: '/api/v1/reservations/{id}',
        operationId: 'getReservation',
        summary: 'Pobierz rezerwację (ZT-02)',
        description: 'Klient widzi własne rezerwacje; STAFF dowolne; A/B tylko z własną usługą i bez pola guest; D tylko utworzone własnym kontem. Niedozwolony zasób zwraca 404.',
        tags: ['Reservations'],
        security: [['UserJwt' => []], ['ServiceOAuth' => ['reservations:read']]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Publiczny, nieprzewidywalny identyfikator rezerwacji.', schema: new OA\Schema(type: 'string'), example: 'RES-0001')],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Pełny widok albo zanonimizowany widok A/B.',
                content: new OA\JsonContent(
                    oneOf: [
                        new OA\Schema(ref: '#/components/schemas/ReservationResponse'),
                        new OA\Schema(ref: '#/components/schemas/PartnerReservationResponse'),
                    ],
                    examples: [
                        new OA\Examples(
                            example: 'full',
                            summary: 'Pełny widok klienta, STAFF lub D.',
                            value: ['id' => 'RES-0001', 'status' => 'AKTYWNA', 'roomId' => 'R-101', 'checkIn' => '2026-12-10', 'checkOut' => '2026-12-12', 'guests' => 2, 'totalPrice' => 640.00, 'currency' => 'PLN', 'packageId' => null, 'guest' => ['firstName' => 'Anna', 'lastName' => 'Testowa', 'email' => 'anna.testowa@example.com', 'phone' => '+48000000000']],
                        ),
                        new OA\Examples(
                            example: 'partner',
                            summary: 'Widok A/B bez pola guest, e-maila i telefonu.',
                            value: ['id' => 'RES-0001', 'status' => 'AKTYWNA', 'roomId' => 'R-101', 'checkIn' => '2026-12-10', 'checkOut' => '2026-12-12', 'guests' => 2, 'totalPrice' => 640.00, 'currency' => 'PLN', 'packageId' => 'P-01'],
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/ReservationNotFound'),
        ],
    )]
    public function getReservation(): void {}

    #[OA\Get(
        path: '/api/v1/reservations/{id}/confirmation',
        operationId: 'downloadReservationConfirmation',
        summary: 'Pobierz potwierdzenie rezerwacji PDF (rozszerzenie aplikacyjne)',
        description: 'Klient i partner D mogą pobrać potwierdzenie wyłącznie własnej rezerwacji; STAFF i SUPERADMIN dowolnej. A/B i moduł rezerwacji nie mają dostępu do danych gościa. Niedostępny zasób zwraca 404. Dokument pokazuje aktualny status, także ANULOWANA.',
        tags: ['Reservations'],
        security: [['UserJwt' => []], ['ServiceOAuth' => ['reservations:read']]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Plik PDF z danymi rezerwacji i gościa.',
                headers: [new OA\Header(header: 'Content-Disposition', description: 'Załącznik PDF.', schema: new OA\Schema(type: 'string'))],
                content: new OA\MediaType(mediaType: 'application/pdf', schema: new OA\Schema(type: 'string', format: 'binary')),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/ReservationNotFound'),
        ],
    )]
    public function downloadReservationConfirmation(): void {}

    #[OA\Delete(
        path: '/api/v1/reservations/{id}',
        operationId: 'cancelReservation',
        summary: 'Anuluj rezerwację (ZT-03)',
        description: 'Klient tylko własną; STAFF dowolną; D tylko utworzoną własnym kontem. A/B nie mają dostępu. Anulowana jest wyłącznie rezerwacja AKTYWNA; termin zostaje zwolniony, a usługi partnerów są przekazywane do W-01.',
        tags: ['Reservations'],
        security: [['UserJwt' => []], ['ServiceOAuth' => ['reservations:cancel']]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'), example: 'RES-0001')],
        responses: [
            new OA\Response(response: 200, description: 'Rezerwacja anulowana.', content: new OA\JsonContent(ref: '#/components/schemas/CancellationResponse')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/ReservationNotFound'),
            new OA\Response(response: 409, ref: '#/components/responses/ReservationNotActive'),
        ],
    )]
    public function cancelReservation(): void {}

    #[OA\Post(
        path: '/internal/v1/reservations/{id}/partner-cancellations',
        operationId: 'cancelPartnerServices',
        summary: 'Anuluj usługi partnerów (W-01)',
        description: 'Wyłącznie wewnętrzny moduł rezerwacji ze scope internal:partner-cancel. Rezerwacja musi być ANULOWANA. 200 tylko po potwierdzeniu wszystkich powiązanych anulowań A/B w 5 s; w przeciwnym razie 502. Trasa nie może być wystawiona przez publiczny reverse proxy.',
        tags: ['Internal'],
        security: [['ServiceOAuth' => ['internal:partner-cancel']]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'), example: 'RES-0001')],
        responses: [
            new OA\Response(response: 200, description: 'Potwierdzone anulowania tylko faktycznie powiązanych partnerów.', content: new OA\JsonContent(ref: '#/components/schemas/PartnerCancellationResponse')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/ReservationNotFound'),
            new OA\Response(response: 409, ref: '#/components/responses/ReservationNotCancelled'),
            new OA\Response(response: 502, ref: '#/components/responses/PartnerCancelError'),
        ],
    )]
    public function cancelPartnerServices(): void {}

    #[OA\Post(
        path: '/internal/v1/reservations/{id}/voucher-redemption',
        operationId: 'redeemReservationVoucher',
        summary: 'Potwierdź wykorzystanie vouchera (W-02)',
        description: 'Wyłącznie wewnętrzny moduł rezerwacji ze scope internal:voucher-redeem. Wymaga vouchera i zakończonego pobytu; potwierdzenie systemu D musi nadejść w 5 s. Trasa jest ograniczona do sieci prywatnej.',
        tags: ['Internal'],
        security: [['ServiceOAuth' => ['internal:voucher-redeem']]],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'), example: 'RES-0001')],
        responses: [
            new OA\Response(response: 200, description: 'System D potwierdził wykorzystanie.', content: new OA\JsonContent(ref: '#/components/schemas/VoucherRedemptionResponse')),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(response: 404, ref: '#/components/responses/ReservationNotFound'),
            new OA\Response(response: 409, ref: '#/components/responses/RedemptionNotAllowed'),
            new OA\Response(response: 502, ref: '#/components/responses/VoucherPartnerError'),
        ],
    )]
    public function redeemReservationVoucher(): void {}

    #[OA\Get(
        path: '/api/v1/staff/reservations',
        operationId: 'staffSearchReservations',
        summary: 'Wyszukaj rezerwacje w panelu STAFF (rozszerzenie aplikacyjne)',
        description: 'Rozszerzenie aplikacyjne poza ośmioma endpointami kontraktowymi. Dostęp wyłącznie dla STAFF; wyszukuje po publicznym ID rezerwacji lub numerze pokoju.',
        tags: ['Reservations'],
        security: [['UserJwt' => []]],
        parameters: [new OA\Parameter(name: 'search', in: 'query', required: false, schema: new OA\Schema(type: 'string'), example: 'RES-0001')],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Lista rezerwacji do wyboru w panelu personelu.',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/StaffReservationSummary'))],
                ),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthorized'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
        ],
    )]
    public function staffSearchReservations(): void {}

    #[OA\Post(
        path: '/api/auth/register',
        operationId: 'registerClient',
        summary: 'Zarejestruj klienta (pomocniczy endpoint auth)',
        description: 'Pomocnicza operacja aplikacyjna, poza ośmioma endpointami kontraktowymi. Tworzy konto CLIENT i zwraca token JWT.',
        tags: ['Authentication'],
        security: [],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/UserRegistrationRequest')),
        responses: [
            new OA\Response(response: 201, description: 'Konto utworzone; zwracany token JWT.', content: new OA\JsonContent(ref: '#/components/schemas/AuthTokenResponse')),
            new OA\Response(response: 422, description: 'Nieprawidłowe dane rejestracji.'),
        ],
    )]
    public function registerClient(): void {}

    #[OA\Post(
        path: '/api/auth/login',
        operationId: 'loginUser',
        summary: 'Zaloguj klienta lub STAFF (pomocniczy endpoint auth)',
        description: 'Pomocnicza operacja aplikacyjna, poza ośmioma endpointami kontraktowymi. Po poprawnym logowaniu zwraca krótkotrwały token JWT.',
        tags: ['Authentication'],
        security: [],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/UserLoginRequest')),
        responses: [
            new OA\Response(response: 200, description: 'Zalogowano.', content: new OA\JsonContent(ref: '#/components/schemas/AuthTokenResponse')),
            new OA\Response(response: 401, description: 'Nieprawidłowy e-mail lub hasło.'),
            new OA\Response(response: 422, description: 'Brak wymaganych pól logowania.'),
        ],
    )]
    public function loginUser(): void {}

    #[OA\Post(
        path: '/oauth/token',
        operationId: 'issueClientCredentialsToken',
        summary: 'Pobierz token OAuth Client Credentials (pomocniczy endpoint auth)',
        description: 'Pomocniczy endpoint OAuth 2.0 poza ośmioma operacjami kontraktowymi. Obsługuje wyłącznie grant_type=client_credentials; sekret konta usługowego przechowywany jest w bazie wyłącznie jako hash.',
        tags: ['Authentication'],
        security: [],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/OAuthTokenRequest')),
        responses: [
            new OA\Response(response: 200, description: 'Token usługi i przyznane scope.', content: new OA\JsonContent(ref: '#/components/schemas/AuthTokenResponse')),
            new OA\Response(response: 400, description: 'Nieprawidłowy zakres scope.'),
            new OA\Response(response: 401, description: 'Nieprawidłowy client_id lub client_secret.'),
            new OA\Response(response: 422, description: 'Nieprawidłowe żądanie OAuth.'),
        ],
    )]
    public function issueClientCredentialsToken(): void {}
}
