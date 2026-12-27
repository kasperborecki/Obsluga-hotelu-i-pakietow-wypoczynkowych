<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Room',
    type: 'object',
    required: ['id', 'number', 'type', 'capacity', 'amenities', 'pricePerNight', 'currency'],
    properties: [
        new OA\Property(property: 'id', type: 'string', example: 'R-101'),
        new OA\Property(property: 'number', type: 'string', example: '101'),
        new OA\Property(property: 'type', type: 'string', example: 'DWUOSOBOWY'),
        new OA\Property(property: 'capacity', type: 'integer', minimum: 1, example: 2),
        new OA\Property(property: 'amenities', type: 'array', items: new OA\Items(type: 'string'), example: ['WIFI', 'TV']),
        new OA\Property(property: 'pricePerNight', type: 'number', format: 'double', example: 320.00),
        new OA\Property(property: 'currency', type: 'string', example: 'PLN'),
    ],
    example: [
        'id' => 'R-101',
        'number' => '101',
        'type' => 'DWUOSOBOWY',
        'capacity' => 2,
        'amenities' => ['WIFI', 'TV'],
        'pricePerNight' => 320.00,
        'currency' => 'PLN',
    ],
)]
#[OA\Schema(
    schema: 'Package',
    type: 'object',
    required: ['id', 'name', 'description', 'price', 'currency', 'durationDays', 'services'],
    properties: [
        new OA\Property(property: 'id', type: 'string', example: 'P-01'),
        new OA\Property(property: 'name', type: 'string', example: 'Weekend SPA'),
        new OA\Property(property: 'description', type: 'string', example: 'Pobyt z masażem i treningiem'),
        new OA\Property(property: 'price', type: 'number', format: 'double', example: 890.00),
        new OA\Property(property: 'currency', type: 'string', example: 'PLN'),
        new OA\Property(property: 'durationDays', type: 'integer', minimum: 1, example: 2),
        new OA\Property(property: 'services', type: 'array', items: new OA\Items(type: 'string'), example: ['MASAŻ', 'TRENING']),
    ],
    example: [
        'id' => 'P-01',
        'name' => 'Weekend SPA',
        'description' => 'Pobyt z masażem i treningiem',
        'price' => 890.00,
        'currency' => 'PLN',
        'durationDays' => 2,
        'services' => ['MASAŻ', 'TRENING'],
    ],
)]
#[OA\Schema(
    schema: 'AvailabilityResponse',
    type: 'object',
    required: ['from', 'to', 'guests', 'items'],
    properties: [
        new OA\Property(property: 'from', type: 'string', format: 'date', example: '2026-12-10'),
        new OA\Property(property: 'to', type: 'string', format: 'date', example: '2026-12-12'),
        new OA\Property(property: 'guests', type: 'integer', minimum: 1, example: 2),
        new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/Room')),
    ],
)]
#[OA\Schema(
    schema: 'Guest',
    type: 'object',
    required: ['firstName', 'lastName', 'email', 'phone'],
    properties: [
        new OA\Property(property: 'firstName', type: 'string', example: 'Anna'),
        new OA\Property(property: 'lastName', type: 'string', example: 'Testowa'),
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'anna.testowa@example.com'),
        new OA\Property(property: 'phone', type: 'string', example: '+48000000000'),
    ],
)]
#[OA\Schema(
    schema: 'CreateReservationRequest',
    type: 'object',
    required: ['roomId', 'checkIn', 'checkOut', 'guests', 'guest'],
    properties: [
        new OA\Property(property: 'roomId', type: 'string', example: 'R-101'),
        new OA\Property(property: 'checkIn', type: 'string', format: 'date', example: '2026-12-10'),
        new OA\Property(property: 'checkOut', type: 'string', format: 'date', example: '2026-12-12'),
        new OA\Property(property: 'guests', type: 'integer', minimum: 1, example: 2),
        new OA\Property(property: 'guest', ref: '#/components/schemas/Guest'),
        new OA\Property(property: 'packageId', type: ['string', 'null'], nullable: true, example: null),
        new OA\Property(property: 'voucherCode', type: ['string', 'null'], nullable: true, example: null),
    ],
    example: [
        'roomId' => 'R-101',
        'checkIn' => '2026-12-10',
        'checkOut' => '2026-12-12',
        'guests' => 2,
        'guest' => [
            'firstName' => 'Anna',
            'lastName' => 'Testowa',
            'email' => 'anna.testowa@example.com',
            'phone' => '+48000000000',
        ],
        'packageId' => null,
        'voucherCode' => null,
    ],
)]
#[OA\Schema(
    schema: 'ReservationCreated',
    type: 'object',
    required: ['id', 'status', 'roomId', 'checkIn', 'checkOut', 'guests', 'totalPrice', 'currency'],
    properties: [
        new OA\Property(property: 'id', type: 'string', example: 'RES-0001'),
        new OA\Property(property: 'status', type: 'string', enum: ['AKTYWNA']),
        new OA\Property(property: 'roomId', type: 'string', example: 'R-101'),
        new OA\Property(property: 'checkIn', type: 'string', format: 'date', example: '2026-12-10'),
        new OA\Property(property: 'checkOut', type: 'string', format: 'date', example: '2026-12-12'),
        new OA\Property(property: 'guests', type: 'integer', example: 2),
        new OA\Property(property: 'totalPrice', type: 'number', format: 'double', example: 640.00),
        new OA\Property(property: 'currency', type: 'string', example: 'PLN'),
    ],
    example: [
        'id' => 'RES-0001',
        'status' => 'AKTYWNA',
        'roomId' => 'R-101',
        'checkIn' => '2026-12-10',
        'checkOut' => '2026-12-12',
        'guests' => 2,
        'totalPrice' => 640.00,
        'currency' => 'PLN',
    ],
)]
#[OA\Schema(
    schema: 'ReservationResponse',
    type: 'object',
    description: 'Pełny widok dla klienta będącego właścicielem rezerwacji, STAFF lub właściciela D.',
    required: ['id', 'status', 'roomId', 'checkIn', 'checkOut', 'guests', 'totalPrice', 'currency', 'packageId', 'guest'],
    properties: [
        new OA\Property(property: 'id', type: 'string', example: 'RES-0001'),
        new OA\Property(property: 'status', type: 'string', enum: ['AKTYWNA', 'ANULOWANA']),
        new OA\Property(property: 'roomId', type: 'string', example: 'R-101'),
        new OA\Property(property: 'checkIn', type: 'string', format: 'date', example: '2026-12-10'),
        new OA\Property(property: 'checkOut', type: 'string', format: 'date', example: '2026-12-12'),
        new OA\Property(property: 'guests', type: 'integer', example: 2),
        new OA\Property(property: 'totalPrice', type: 'number', format: 'double', example: 640.00),
        new OA\Property(property: 'currency', type: 'string', example: 'PLN'),
        new OA\Property(property: 'packageId', type: ['string', 'null'], nullable: true, example: null),
        new OA\Property(property: 'guest', ref: '#/components/schemas/Guest'),
    ],
)]
#[OA\Schema(
    schema: 'PartnerReservationResponse',
    type: 'object',
    description: 'Widok A/B. Nigdy nie zawiera pola guest, e-maila ani telefonu.',
    additionalProperties: false,
    required: ['id', 'status', 'roomId', 'checkIn', 'checkOut', 'guests', 'totalPrice', 'currency', 'packageId'],
    properties: [
        new OA\Property(property: 'id', type: 'string', example: 'RES-0001'),
        new OA\Property(property: 'status', type: 'string', enum: ['AKTYWNA', 'ANULOWANA']),
        new OA\Property(property: 'roomId', type: 'string', example: 'R-101'),
        new OA\Property(property: 'checkIn', type: 'string', format: 'date', example: '2026-12-10'),
        new OA\Property(property: 'checkOut', type: 'string', format: 'date', example: '2026-12-12'),
        new OA\Property(property: 'guests', type: 'integer', example: 2),
        new OA\Property(property: 'totalPrice', type: 'number', example: 640.00),
        new OA\Property(property: 'currency', type: 'string', example: 'PLN'),
        new OA\Property(property: 'packageId', type: ['string', 'null'], nullable: true, example: 'P-01'),
    ],
)]
#[OA\Schema(
    schema: 'CancellationResponse',
    type: 'object',
    required: ['id', 'status'],
    properties: [
        new OA\Property(property: 'id', type: 'string', example: 'RES-0001'),
        new OA\Property(property: 'status', type: 'string', enum: ['ANULOWANA']),
    ],
    example: ['id' => 'RES-0001', 'status' => 'ANULOWANA'],
)]
#[OA\Schema(
    schema: 'PartnerCancellation',
    type: 'object',
    required: ['partner', 'status'],
    properties: [
        new OA\Property(property: 'partner', type: 'string', enum: ['A', 'B']),
        new OA\Property(property: 'status', type: 'string', enum: ['ANULOWANA']),
    ],
)]
#[OA\Schema(
    schema: 'PartnerCancellationResponse',
    type: 'object',
    required: ['reservationId', 'cancellations'],
    properties: [
        new OA\Property(property: 'reservationId', type: 'string', example: 'RES-0001'),
        new OA\Property(property: 'cancellations', type: 'array', items: new OA\Items(ref: '#/components/schemas/PartnerCancellation')),
    ],
    example: [
        'reservationId' => 'RES-0001',
        'cancellations' => [
            ['partner' => 'A', 'status' => 'ANULOWANA'],
            ['partner' => 'B', 'status' => 'ANULOWANA'],
        ],
    ],
)]
#[OA\Schema(
    schema: 'VoucherRedemptionResponse',
    type: 'object',
    required: ['reservationId', 'voucherStatus'],
    properties: [
        new OA\Property(property: 'reservationId', type: 'string', example: 'RES-0001'),
        new OA\Property(property: 'voucherStatus', type: 'string', enum: ['WYKORZYSTANY']),
    ],
    example: ['reservationId' => 'RES-0001', 'voucherStatus' => 'WYKORZYSTANY'],
)]
#[OA\Schema(
    schema: 'ApiError',
    type: 'object',
    required: ['error', 'message'],
    properties: [
        new OA\Property(property: 'error', type: 'string'),
        new OA\Property(property: 'message', type: 'string'),
    ],
    example: ['error' => 'INTERNAL_ERROR', 'message' => 'Wystąpił błąd serwera.'],
)]
#[OA\Schema(
    schema: 'AuthTokenResponse',
    type: 'object',
    required: ['access_token', 'token_type', 'expires_in', 'scope'],
    properties: [
        new OA\Property(property: 'access_token', type: 'string'),
        new OA\Property(property: 'token_type', type: 'string', enum: ['Bearer']),
        new OA\Property(property: 'expires_in', type: 'integer', example: 900),
        new OA\Property(property: 'scope', type: 'string', example: 'reservations:read'),
    ],
)]
#[OA\Schema(
    schema: 'OAuthTokenRequest',
    type: 'object',
    required: ['grant_type', 'client_id', 'client_secret'],
    properties: [
        new OA\Property(property: 'grant_type', type: 'string', enum: ['client_credentials']),
        new OA\Property(property: 'client_id', type: 'string'),
        new OA\Property(property: 'client_secret', type: 'string', format: 'password'),
        new OA\Property(property: 'scope', type: 'string', description: 'Opcjonalna lista scope rozdzielona spacjami.'),
    ],
)]
#[OA\Schema(
    schema: 'UserRegistrationRequest',
    type: 'object',
    required: ['name', 'email', 'password'],
    properties: [
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'email', type: 'string', format: 'email'),
        new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 12),
    ],
)]
#[OA\Schema(
    schema: 'UserLoginRequest',
    type: 'object',
    required: ['email', 'password'],
    properties: [
        new OA\Property(property: 'email', type: 'string', format: 'email'),
        new OA\Property(property: 'password', type: 'string', format: 'password'),
    ],
)]
#[OA\Schema(
    schema: 'StaffReservationSummary',
    type: 'object',
    required: ['id', 'status', 'roomId', 'checkIn', 'checkOut', 'guests', 'totalPrice', 'currency'],
    properties: [
        new OA\Property(property: 'id', type: 'string'),
        new OA\Property(property: 'status', type: 'string', enum: ['AKTYWNA', 'ANULOWANA']),
        new OA\Property(property: 'roomId', type: 'string'),
        new OA\Property(property: 'checkIn', type: 'string', format: 'date'),
        new OA\Property(property: 'checkOut', type: 'string', format: 'date'),
        new OA\Property(property: 'guests', type: 'integer'),
        new OA\Property(property: 'totalPrice', type: 'number'),
        new OA\Property(property: 'currency', type: 'string'),
    ],
)]
final class HotelApiSchemas {}
