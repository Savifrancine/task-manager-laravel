<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Démo #04 : priorité, statut, date limite, filtres et pagination.
 *
 * Lancer uniquement ces tests : php artisan test --filter=TaskFiltersTest
 */
class TaskFiltersTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    /** Crée une tâche appartenant à l'utilisateur connecté. */
    private function maTache(array $valeurs = []): Task
    {
        return Task::factory()->for($this->user)->create($valeurs);
    }

    /** Une date relative à aujourd'hui, au format "2026-12-31". */
    private function jour(int $decalage): string
    {
        return today()->addDays($decalage)->toDateString();
    }

    // ── Les nouveaux champs ────────────────────────────────────────

    public function test_on_peut_creer_une_tache_avec_priorite_statut_et_date_limite(): void
    {
        $this->postJson('/api/tasks', [
            'title' => 'Publier la démo #04',
            'priority' => 'urgent',
            'status' => 'in_progress',
            'due_date' => '2030-01-15',
        ])
            ->assertCreated()
            ->assertJson([
                'priority' => 'urgent',
                'status' => 'in_progress',
                'due_date' => '2030-01-15',
                'is_overdue' => false,
            ]);
    }

    public function test_une_priorite_ou_un_statut_inconnu_est_refuse(): void
    {
        $this->postJson('/api/tasks', [
            'title' => 'Test',
            'priority' => 'super-urgente',
            'status' => 'presque-fini',
            'due_date' => '31/12/2030',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'priority' => 'La valeur du champ priorité est invalide.',
                'status' => 'La valeur du champ statut est invalide.',
                'due_date' => 'Le champ date limite doit respecter le format Y-m-d (exemple : 2026-12-31).',
            ]);
    }

    public function test_une_tache_dont_la_date_est_passee_est_en_retard(): void
    {
        $enRetard = $this->maTache(['due_date' => $this->jour(-1), 'status' => 'todo']);
        $termineeQuandMeme = $this->maTache(['due_date' => $this->jour(-1), 'status' => 'done']);
        $pourDemain = $this->maTache(['due_date' => $this->jour(1)]);

        $this->getJson("/api/tasks/{$enRetard->id}")->assertJson(['is_overdue' => true]);
        $this->getJson("/api/tasks/{$termineeQuandMeme->id}")->assertJson(['is_overdue' => false]);
        $this->getJson("/api/tasks/{$pourDemain->id}")->assertJson(['is_overdue' => false]);
    }

    // ── Les filtres ────────────────────────────────────────────────

    public function test_on_peut_filtrer_par_statut(): void
    {
        $this->maTache(['title' => 'En cours', 'status' => 'in_progress']);
        $this->maTache(['title' => 'Pas commencée', 'status' => 'todo']);

        $this->getJson('/api/tasks?status=in_progress')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'En cours');
    }

    public function test_on_peut_filtrer_par_priorite(): void
    {
        $this->maTache(['title' => 'Urgente', 'priority' => 'urgent']);
        $this->maTache(['title' => 'Basse', 'priority' => 'low']);

        $this->getJson('/api/tasks?priority=urgent')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Urgente');
    }

    public function test_on_peut_lister_les_taches_en_retard(): void
    {
        $this->maTache(['title' => 'En retard', 'due_date' => $this->jour(-3)]);
        $this->maTache(['title' => 'Terminée', 'due_date' => $this->jour(-3), 'status' => 'done']);
        $this->maTache(['title' => 'À venir', 'due_date' => $this->jour(3)]);
        $this->maTache(['title' => 'Sans date']);

        $this->getJson('/api/tasks?overdue=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'En retard');
    }

    public function test_on_peut_combiner_les_filtres(): void
    {
        $this->maTache(['title' => 'Urgente en cours', 'priority' => 'urgent', 'status' => 'in_progress']);
        $this->maTache(['title' => 'Urgente à faire', 'priority' => 'urgent', 'status' => 'todo']);
        $this->maTache(['title' => 'Basse en cours', 'priority' => 'low', 'status' => 'in_progress']);

        $this->getJson('/api/tasks?priority=urgent&status=in_progress')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Urgente en cours');
    }

    public function test_on_peut_rechercher_dans_le_titre_et_la_description(): void
    {
        $this->maTache(['title' => 'Post LinkedIn', 'description' => null]);
        $this->maTache(['title' => 'Autre chose', 'description' => 'Partager sur LinkedIn']);
        $this->maTache(['title' => 'Faire les courses', 'description' => null]);

        $this->getJson('/api/tasks?search=linkedin')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_la_recherche_ne_montre_jamais_les_taches_des_autres(): void
    {
        // Le piège du "OR" (voir TaskController::index) : ce test le surveille.
        $this->maTache(['title' => 'Ma tâche LinkedIn']);
        Task::factory()->create(['title' => 'Secret', 'description' => 'LinkedIn d\'un autre']);

        $this->getJson('/api/tasks?search=linkedin')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Ma tâche LinkedIn');
    }

    public function test_on_peut_trier_par_date_limite(): void
    {
        $this->maTache(['title' => 'Sans date', 'due_date' => null]);
        $this->maTache(['title' => 'Dans 10 jours', 'due_date' => $this->jour(10)]);
        $this->maTache(['title' => 'Demain', 'due_date' => $this->jour(1)]);

        $titres = $this->getJson('/api/tasks?sort=due_date')->json('data.*.title');

        $this->assertSame(['Demain', 'Dans 10 jours', 'Sans date'], $titres);
    }

    public function test_un_filtre_invalide_renvoie_422(): void
    {
        $this->getJson('/api/tasks?status=nimportequoi&per_page=500')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status', 'per_page']);
    }

    // ── La pagination ──────────────────────────────────────────────

    public function test_la_liste_est_paginee_par_10(): void
    {
        Task::factory()->count(15)->for($this->user)->create();

        // Page 1 : 10 tâches, et les infos pour naviguer
        $this->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJson([
                'current_page' => 1,
                'last_page' => 2,
                'per_page' => 10,
                'total' => 15,
            ]);

        // Page 2 : les 5 restantes
        $this->getJson('/api/tasks?page=2')
            ->assertJsonCount(5, 'data')
            ->assertJson(['current_page' => 2]);
    }

    public function test_on_peut_choisir_le_nombre_de_taches_par_page(): void
    {
        Task::factory()->count(7)->for($this->user)->create(['status' => 'todo']);

        $this->getJson('/api/tasks?per_page=3&status=todo')
            ->assertJsonCount(3, 'data')
            ->assertJson(['last_page' => 3, 'total' => 7])
            // Le lien "page suivante" garde les filtres
            ->assertJsonPath('next_page_url', fn (string $url) => str_contains($url, 'status=todo')
                && str_contains($url, 'per_page=3')
                && str_contains($url, 'page=2'));
    }
}
