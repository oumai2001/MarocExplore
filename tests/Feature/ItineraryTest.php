<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Itinerary;
use App\Models\Destination;
use App\Models\Place;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ItineraryTest extends TestCase
{
    use RefreshDatabase;

    private $user;
    private $token;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->token = auth()->login($this->user);
    }

    // ... (les tests précédents restent ici) ...

    /**
     * Test: Filtrer les itinéraires par catégorie
     */
    public function test_filter_itineraries_by_category()
    {
        // Créer des itinéraires de différentes catégories
        Itinerary::factory()->create([
            'title' => 'Itinéraire Montagne',
            'category' => 'montagne',
            'user_id' => $this->user->id
        ]);
        
        Itinerary::factory()->create([
            'title' => 'Itinéraire Plage',
            'category' => 'plage',
            'user_id' => $this->user->id
        ]);
        
        Itinerary::factory()->create([
            'title' => 'Itinéraire Désert',
            'category' => 'désert',
            'user_id' => $this->user->id
        ]);

        // Filtrer par catégorie 'montagne'
        $response = $this->getJson('/api/itineraries/filter/by-category-duration?category=montagne');

        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data') // Un seul itinéraire
                 ->assertJsonPath('data.0.category', 'montagne')
                 ->assertJsonPath('data.0.title', 'Itinéraire Montagne');
    }

    /**
     * Test: Filtrer les itinéraires par durée (min et max)
     */
    public function test_filter_itineraries_by_duration()
    {
        // Créer des itinéraires avec différentes durées
        Itinerary::factory()->create([
            'title' => 'Court séjour',
            'duration' => 2,
            'user_id' => $this->user->id
        ]);
        
        Itinerary::factory()->create([
            'title' => 'Séjour moyen',
            'duration' => 5,
            'user_id' => $this->user->id
        ]);
        
        Itinerary::factory()->create([
            'title' => 'Long séjour',
            'duration' => 10,
            'user_id' => $this->user->id
        ]);

        // Filtrer par durée entre 3 et 7 jours
        $response = $this->getJson('/api/itineraries/filter/by-category-duration?duration_min=3&duration_max=7');

        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data')
                 ->assertJsonPath('data.0.title', 'Séjour moyen')
                 ->assertJsonPath('data.0.duration', 5);
    }

    /**
     * Test: Filtrer par catégorie ET durée
     */
    public function test_filter_itineraries_by_category_and_duration()
    {
        // Créer des itinéraires variés
        Itinerary::factory()->create([
            'title' => 'Montagne 3 jours',
            'category' => 'montagne',
            'duration' => 3,
            'user_id' => $this->user->id
        ]);
        
        Itinerary::factory()->create([
            'title' => 'Montagne 7 jours',
            'category' => 'montagne',
            'duration' => 7,
            'user_id' => $this->user->id
        ]);
        
        Itinerary::factory()->create([
            'title' => 'Plage 5 jours',
            'category' => 'plage',
            'duration' => 5,
            'user_id' => $this->user->id
        ]);

        // Filtrer: catégorie montagne ET durée >= 5
        $response = $this->getJson('/api/itineraries/filter/by-category-duration?category=montagne&duration_min=5');

        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data')
                 ->assertJsonPath('data.0.title', 'Montagne 7 jours');
    }

    /**
     * Test: Recherche d'itinéraires par mot-clé dans le titre
     */
    public function test_search_itineraries_by_keyword()
    {
        Itinerary::factory()->create([
            'title' => 'Vacances à Marrakech',
            'user_id' => $this->user->id
        ]);
        
        Itinerary::factory()->create([
            'title' => 'Circuit dans le désert',
            'user_id' => $this->user->id
        ]);
        
        Itinerary::factory()->create([
            'title' => 'Marrakech et ses environs',
            'user_id' => $this->user->id
        ]);

        // Rechercher "Marrakech"
        $response = $this->getJson('/api/itineraries/search?q=Marrakech');

        $response->assertStatus(200)
                 ->assertJsonCount(2, 'data'); // Deux itinéraires contiennent "Marrakech"
    }

    /**
     * Test: Recherche dans les destinations aussi
     */
    public function test_search_in_destinations()
    {
        $itinerary = Itinerary::factory()->create([
            'title' => 'Circuit nord',
            'user_id' => $this->user->id
        ]);

        // Ajouter une destination avec un nom spécifique
        $destination = Destination::factory()->create([
            'itinerary_id' => $itinerary->id,
            'name' => 'Chefchaouen',
            'accommodation' => 'Riad XYZ'
        ]);

        // Rechercher "Chefchaouen" (qui est dans les destinations, pas dans le titre)
        $response = $this->getJson('/api/itineraries/search?q=Chefchaouen');

        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data')
                 ->assertJsonPath('data.0.title', 'Circuit nord');
    }

    /**
     * Test: Récupérer les itinéraires les plus populaires (avec le plus de favoris)
     */
    public function test_get_popular_itineraries()
    {
        // Créer des utilisateurs
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();

        // Créer des itinéraires
        $itinerary1 = Itinerary::factory()->create(['title' => 'Très populaire']);
        $itinerary2 = Itinerary::factory()->create(['title' => 'Moyennement populaire']);
        $itinerary3 = Itinerary::factory()->create(['title' => 'Peu populaire']);

        // Ajouter des favoris
        // Itinéraire 1 : 3 favoris
        $itinerary1->favoritedBy()->attach([$user1->id, $user2->id, $user3->id]);
        
        // Itinéraire 2 : 2 favoris
        $itinerary2->favoritedBy()->attach([$user1->id, $user2->id]);
        
        // Itinéraire 3 : 1 favori
        $itinerary3->favoritedBy()->attach([$user1->id]);

        $response = $this->getJson('/api/itineraries/stats/popular');

        $response->assertStatus(200)
                 ->assertJsonCount(3, 'data')
                 ->assertJsonPath('data.0.title', 'Très populaire') // Le plus de favoris en premier
                 ->assertJsonPath('data.0.favorites_count', 3);
    }

    /**
     * Test: Statistiques - Nombre d'itinéraires par catégorie
     */
    public function test_statistics_by_category()
    {
        // Créer des itinéraires dans différentes catégories
        Itinerary::factory()->count(5)->create(['category' => 'montagne']);
        Itinerary::factory()->count(3)->create(['category' => 'plage']);
        Itinerary::factory()->count(2)->create(['category' => 'désert']);

        $response = $this->getJson('/api/itineraries/stats/by-category');

        $response->assertStatus(200)
                 ->assertJsonCount(3, 'data')
                 ->assertJsonFragment(['category' => 'montagne', 'total' => 5])
                 ->assertJsonFragment(['category' => 'plage', 'total' => 3])
                 ->assertJsonFragment(['category' => 'désert', 'total' => 2]);
    }

    /**
     * Test: Statistiques - Utilisateurs inscrits par mois
     */
    public function test_users_by_month_statistics()
    {
        // Créer des utilisateurs avec des dates spécifiques
        User::factory()->create(['created_at' => now()->subMonths(2)]);
        User::factory()->count(3)->create(['created_at' => now()->subMonth()]);
        User::factory()->count(2)->create(['created_at' => now()]);

        $response = $this->getJson('/api/itineraries/stats/users-by-month');

        $response->assertStatus(200);
        // On ne peut pas vérifier les valeurs exactes car les dates changent
        // Mais on vérifie la structure
        $response->assertJsonStructure([
            'status',
            'data' => [
                '*' => ['year', 'month', 'total']
            ]
        ]);
    }

    /**
     * Test: Récupérer tous les itinéraires avec leurs destinations
     */
    public function test_get_all_itineraries_with_destinations()
    {
        $itinerary = Itinerary::factory()->create();
        
        $destination = Destination::factory()->create([
            'itinerary_id' => $itinerary->id
        ]);
        
        Place::factory()->count(3)->create([
            'destination_id' => $destination->id
        ]);

        $response = $this->getJson('/api/itineraries/filter/all-with-destinations');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'status',
                     'data' => [
                         '*' => [
                             'id',
                             'title',
                             'destinations' => [
                                 '*' => [
                                     'id',
                                     'name',
                                     'places'
                                 ]
                             ]
                         ]
                     ]
                 ]);
    }
}