<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Place extends Model
{
    protected $fillable = [
        'destination_id', 'name', 'type', 'description'
    ];

    protected $casts = [
        'type' => 'string'
    ];

    // Relations
    public function destination()
    {
        return $this->belongsTo(Destination::class);
    }
}