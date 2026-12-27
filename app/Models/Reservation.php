<?php

namespace App\Models;

use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable([
    'public_id',
    'room_id',
    'package_id',
    'user_id',
    'service_account_id',
    'voucher_id',
    'check_in',
    'check_out',
    'guests',
    'status',
    'guest_first_name',
    'guest_last_name',
    'guest_email',
    'guest_phone',
    'total_price',
    'currency',
    'checked_out_at',
])]
class Reservation extends Model
{
    /** @use HasFactory<ReservationFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Reservation $reservation): void {
            $reservation->public_id ??= 'RES-'.Str::ulid();
        });
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<ServiceAccount, $this>
     */
    public function serviceAccount(): BelongsTo
    {
        return $this->belongsTo(ServiceAccount::class);
    }

    /**
     * @return BelongsTo<Voucher, $this>
     */
    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    /**
     * @return HasMany<ReservationPartnerService, $this>
     */
    public function partnerServices(): HasMany
    {
        return $this->hasMany(ReservationPartnerService::class);
    }

    /**
     * @return HasOne<VoucherReference, $this>
     */
    public function voucherReference(): HasOne
    {
        return $this->hasOne(VoucherReference::class);
    }

    /**
     * @return HasMany<PartnerOperation, $this>
     */
    public function partnerOperations(): HasMany
    {
        return $this->hasMany(PartnerOperation::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'check_in' => 'date:Y-m-d',
            'check_out' => 'date:Y-m-d',
            'guests' => 'integer',
            'total_price' => 'decimal:2',
            'checked_out_at' => 'datetime',
        ];
    }
}
