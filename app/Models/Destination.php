<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Destination extends Model
{
    protected $fillable = [
        'itinerary_id', 'name', 'accommodation'
    ];

    // Relations
    public function itinerary()
    {
        return $this->belongsTo(Itinerary::class);
    }

    public function places()
    {
        return $this->hasMany(Place::class);
    }
}