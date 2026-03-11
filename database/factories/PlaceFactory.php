<?php

namespace Database\Factories;

use App\Models\Place;
use App\Models\Destination;
use Illuminate\Database\Eloquent\Factories\Factory;

class PlaceFactory extends Factory
{
    protected $model = Place::class;

    public function definition()
    {
        return [
            'destination_id' => Destination::factory(),
            'name' => $this->faker->word(),
            'type' => $this->faker->randomElement(['visit', 'activity', 'dish']),
            'description' => $this->faker->sentence()
        ];
    }
}