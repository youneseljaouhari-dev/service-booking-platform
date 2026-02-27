<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
    'client_id',
    'service_id',
    'booking_date',
    'status',
    'stripe_session_id',
    'amount',
    'provider_amount',
    'admin_commission',
];

    public function client()
{
    return $this->belongsTo(User::class, 'client_id');
}

    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}
