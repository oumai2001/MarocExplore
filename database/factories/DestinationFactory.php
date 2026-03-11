<?php

namespace Database\Factories;

use App\Models\Destination;
use App\Models\Itinerary;
use Illuminate\Database\Eloquent\Factories\Factory;

class DestinationFactory extends Factory
{
    protected $model = Destination::class;

    public function definition()
    {
        return [
            'itinerary_id' => Itinerary::factory(),
            'name' => $this->faker->city(),
            'accommodation' => $this->faker->company() . ' Hotel'
        ];
    }
}