<?php

namespace App\Models;

use Database\Factories\ReservationPartnerServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['reservation_id', 'partner_code', 'service_name', 'external_reference', 'status'])]
class ReservationPartnerService extends Model
{
    /** @use HasFactory<ReservationPartnerServiceFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Reservation, $this>
     */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }
}
