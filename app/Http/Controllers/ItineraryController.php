<?php

namespace App\Http\Controllers;

use App\Models\Itinerary;
use App\Models\Destination;
use App\Models\Place;
use App\Traits\ApiResponse;
use App\Http\Requests\ItineraryRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ItineraryController extends Controller
{
    use ApiResponse;

    // public function __construct()
    // {
    //     $this->middleware('auth:api')->except([
    //         'index', 
    //         'show', 
    //         'search', 
    //         'filter', 
    //         'popular',
    //         'statisticsByCategory',
    //         'usersByMonth',
    //         'getAllWithDestinations'
    //     ]);
    // }

    /**
     * Récupérer tous les itinéraires
     */
    public function index()
    {
        $itineraries = Itinerary::with(['user', 'destinations.places'])
            ->withCount('favoritedBy as favorites_count')
            ->get();

        return $this->successResponse($itineraries);
    }

    /**
     * Créer un nouvel itinéraire
     */
    public function store(ItineraryRequest $request)
    {
        DB::beginTransaction();

        try {
            // Création de l'itinéraire
            $itinerary = Itinerary::create([
                'user_id' => auth()->id(),
                'title' => $request->title,
                'category' => $request->category,
                'duration' => $request->duration,
                'image' => $request->image
            ]);

            // Création des destinations
            foreach ($request->destinations as $destData) {
                $destination = Destination::create([
                    'itinerary_id' => $itinerary->id,
                    'name' => $destData['name'],
                    'accommodation' => $destData['accommodation']
                ]);

                // Création des places (endroits à visiter, activités, plats)
                if (isset($destData['places']) && is_array($destData['places'])) {
                    foreach ($destData['places'] as $placeData) {
                        Place::create([
                            'destination_id' => $destination->id,
                            'name' => $placeData['name'],
                            'type' => $placeData['type'],
                            'description' => $placeData['description'] ?? null
                        ]);
                    }
                }
            }

            DB::commit();

            $itinerary->load(['user', 'destinations.places']);

            return $this->successResponse($itinerary, 'Itinéraire créé avec succès', 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Erreur lors de la création: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Afficher un itinéraire spécifique
     */
    public function show($id)
    {
        $itinerary = Itinerary::with(['user', 'destinations.places'])
            ->withCount('favoritedBy as favorites_count')
            ->find($id);

        if (!$itinerary) {
            return $this->notFoundResponse('Itinéraire non trouvé');
        }

        return $this->successResponse($itinerary);
    }

    /**
     * Mettre à jour un itinéraire
     */
    public function update(ItineraryRequest $request, $id)
    {
        $itinerary = Itinerary::find($id);

        if (!$itinerary) {
            return $this->notFoundResponse('Itinéraire non trouvé');
        }

        if ($itinerary->user_id !== auth()->id()) {
            return $this->forbiddenResponse('Non autorisé à modifier cet itinéraire');
        }

        DB::beginTransaction();

        try {
            $itinerary->update($request->only(['title', 'category', 'duration', 'image']));

            if ($request->has('destinations')) {
                // Supprimer les anciennes destinations
                foreach ($itinerary->destinations as $destination) {
                    $destination->places()->delete();
                    $destination->delete();
                }

                // Créer les nouvelles destinations
                foreach ($request->destinations as $destData) {
                    $destination = Destination::create([
                        'itinerary_id' => $itinerary->id,
                        'name' => $destData['name'],
                        'accommodation' => $destData['accommodation']
                    ]);

                    if (isset($destData['places']) && is_array($destData['places'])) {
                        foreach ($destData['places'] as $placeData) {
                            Place::create([
                                'destination_id' => $destination->id,
                                'name' => $placeData['name'],
                                'type' => $placeData['type'],
                                'description' => $placeData['description'] ?? null
                            ]);
                        }
                    }
                }
            }

            DB::commit();

            $itinerary->load(['user', 'destinations.places']);

            return $this->successResponse($itinerary, 'Itinéraire mis à jour avec succès');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Erreur lors de la mise à jour: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Supprimer un itinéraire
     */
    public function destroy($id)
    {
        $itinerary = Itinerary::find($id);

        if (!$itinerary) {
            return $this->notFoundResponse('Itinéraire non trouvé');
        }

        if ($itinerary->user_id !== auth()->id()) {
            return $this->forbiddenResponse('Non autorisé à supprimer cet itinéraire');
        }

        $itinerary->delete();

        return $this->successResponse(null, 'Itinéraire supprimé avec succès');
    }

    /**
     * Ajouter aux favoris
     */
    public function addToFavorites($id)
    {
        $itinerary = Itinerary::find($id);

        if (!$itinerary) {
            return $this->notFoundResponse('Itinéraire non trouvé');
        }

        $user = auth()->user();

        if ($user->favorites()->where('itinerary_id', $id)->exists()) {
            return $this->errorResponse('Cet itinéraire est déjà dans votre liste à visiter', 400);
        }

        $user->favorites()->attach($id);

        return $this->successResponse(null, 'Itinéraire ajouté à votre liste à visiter');
    }

    /**
     * Retirer des favoris
     */
    public function removeFromFavorites($id)
    {
        $itinerary = Itinerary::find($id);

        if (!$itinerary) {
            return $this->notFoundResponse('Itinéraire non trouvé');
        }

        auth()->user()->favorites()->detach($id);

        return $this->successResponse(null, 'Itinéraire retiré de votre liste à visiter');
    }

    /**
     * Mes favoris
     */
    public function myFavorites()
    {
        $favorites = auth()->user()->favorites()
            ->with(['user', 'destinations.places'])
            ->withCount('favoritedBy as favorites_count')
            ->get();

        return $this->successResponse($favorites);
    }

    /**
     * Filtrer par catégorie et durée
     */
    public function filter(Request $request)
    {
        $query = Itinerary::with(['user', 'destinations.places']);

        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        if ($request->has('duration_min')) {
            $query->where('duration', '>=', $request->duration_min);
        }

        if ($request->has('duration_max')) {
            $query->where('duration', '<=', $request->duration_max);
        }

        $itineraries = $query->withCount('favoritedBy as favorites_count')->get();

        return $this->successResponse($itineraries);
    }

    /**
     * Recherche par mot-clé
     */
    public function search(Request $request)
    {
        $request->validate([
            'q' => 'required|string|min:2'
        ]);

        $keyword = $request->q;

        $itineraries = Itinerary::with(['user', 'destinations.places'])
            ->where('title', 'LIKE', "%{$keyword}%")
            ->orWhereHas('destinations', function ($query) use ($keyword) {
                $query->where('name', 'LIKE', "%{$keyword}%");
            })
            ->withCount('favoritedBy as favorites_count')
            ->get();

        return $this->successResponse($itineraries);
    }

    /**
     * Itinéraires populaires
     */
    public function popular()
    {
        $itineraries = Itinerary::with(['user', 'destinations.places'])
            ->withCount('favoritedBy as favorites_count')
            ->orderBy('favorites_count', 'desc')
            ->limit(10)
            ->get();

        return $this->successResponse($itineraries);
    }

    /**
     * Statistiques par catégorie
     */
    public function statisticsByCategory()
    {
        $stats = Itinerary::select('category', DB::raw('count(*) as total'))
            ->groupBy('category')
            ->get();

        return $this->successResponse($stats);
    }

    /**
     * Utilisateurs inscrits par mois
     */
    public function usersByMonth()
    {
        $stats = DB::table('users')
            ->select(DB::raw('YEAR(created_at) as year, MONTH(created_at) as month, count(*) as total'))
            ->groupBy('year', 'month')
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->get();

        return $this->successResponse($stats);
    }

    /**
     * Tous les itinéraires avec destinations
     */
    public function getAllWithDestinations()
    {
        $itineraries = Itinerary::with('destinations.places')->get();
        return $this->successResponse($itineraries);
    }
}