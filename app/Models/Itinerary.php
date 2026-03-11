<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Itinerary extends Model
{
    protected $fillable = [
        'user_id', 'title', 'category', 'duration', 'image'
    ];

    protected $casts = [
        'duration' => 'integer'
    ];

    // Relations
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function destinations()
    {
        return $this->hasMany(Destination::class);
    }

    public function favoritedBy()
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    // Accesseurs
    public function getFavoritesCountAttribute()
    {
        return $this->favoritedBy()->count();
    }
}