<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Services\ApiErrors;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AvailabilityController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after:from'],
            'guests' => ['required', 'integer', 'min:1'],
        ]);

        if ($validator->fails()) {
            return ApiErrors::respond('VALIDATION_ERROR', 'Nieprawidłowe daty lub liczba gości.', 400);
        }

        $criteria = $validator->validated();
        $rooms = Room::query()
            ->where('is_active', true)
            ->where('capacity', '>=', $criteria['guests'])
            ->whereDoesntHave('reservations', function ($query) use ($criteria): void {
                $query->where('status', 'AKTYWNA')
                    ->where('check_in', '<', $criteria['to'])
                    ->where('check_out', '>', $criteria['from']);
            })
            ->orderBy('number')
            ->get()
            ->map(static fn (Room $room): array => [
                'id' => $room->public_id,
                'number' => $room->number,
                'type' => $room->type,
                'capacity' => $room->capacity,
                'amenities' => $room->amenities,
                'pricePerNight' => (float) $room->price_per_night,
                'currency' => $room->currency,
            ]);

        return response()->json([
            'from' => $criteria['from'],
            'to' => $criteria['to'],
            'guests' => (int) $criteria['guests'],
            'items' => $rooms,
        ]);
    }
}
