<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(version: "1.0.0", title: "MarocExplore API", description: "API de gestion d'itinéraires touristiques")]
abstract class Controller
{
    protected function middleware($middleware, array $options = [])
    {
    }
}