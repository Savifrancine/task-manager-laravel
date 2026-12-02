<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Données de démonstration : php artisan db:seed
 *   (ou, pour tout effacer et recommencer : php artisan migrate:fresh --seed)
 *
 * Deux utilisateurs, chacun avec ses propres tâches,
 * pour tester qu'on ne peut pas accéder aux tâches d'un autre.
 * Mot de passe des deux comptes : password123
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $francine = User::factory()->create([
            'name' => 'Francine',
            'email' => 'francine@example.com',
            'password' => 'password123',
        ]);

        $alex = User::factory()->create([
            'name' => 'Alex',
            'email' => 'alex@example.com',
            'password' => 'password123',
        ]);

        // Les dates sont calculées à partir d'AUJOURD'HUI : il y aura donc
        // toujours des tâches en retard et d'autres à venir, quel que soit
        // le jour où l'on lance le seeder.
        $jour = fn (int $decalage) => today()->addDays($decalage)->toDateString();

        // Tâches 1 à 3 (les mêmes ids que dans les démos précédentes)
        $francine->tasks()->createMany([
            ['title' => 'Maîtriser Laravel', 'description' => 'Créer ma première API REST', 'priority' => 'medium', 'status' => 'done', 'due_date' => $jour(-20)],
            ['title' => 'Ajouter l\'authentification', 'description' => 'Démonstration #02 avec Sanctum', 'priority' => 'urgent', 'status' => 'done', 'due_date' => $jour(-10)],
            ['title' => 'Préparer mon post LinkedIn', 'description' => 'Expliquer les filtres simplement', 'priority' => 'urgent', 'status' => 'in_progress', 'due_date' => $jour(2)],
        ]);

        // Tâche 4 : celle d'Alex, pour tester le 403
        $alex->tasks()->create([
            'title' => 'Tâche privée d\'Alex',
            'description' => 'Francine ne doit pas pouvoir la voir',
        ]);

        // Tâches 5 et suivantes : de quoi tester les filtres et avoir 2 pages
        $francine->tasks()->createMany([
            ['title' => 'Lancer le projet avec Docker', 'description' => 'Démonstration #03', 'priority' => 'medium', 'status' => 'done', 'due_date' => $jour(-5)],
            ['title' => 'Répondre aux commentaires LinkedIn', 'priority' => 'urgent', 'status' => 'todo', 'due_date' => $jour(-2)],
            ['title' => 'Mettre à jour mon CV', 'description' => 'Ajouter Docker et Laravel', 'priority' => 'urgent', 'status' => 'in_progress', 'due_date' => $jour(-1)],
            ['title' => 'Ajouter priorités et dates limites', 'description' => 'Démonstration #04', 'priority' => 'medium', 'status' => 'in_progress', 'due_date' => $jour(1)],
            ['title' => 'Choisir un outil pour l\'interface', 'description' => 'Vue.js ou React ?', 'priority' => 'medium', 'status' => 'todo', 'due_date' => $jour(5)],
            ['title' => 'Dessiner la maquette du tableau de bord', 'priority' => 'low', 'status' => 'todo', 'due_date' => $jour(7)],
            ['title' => 'Lire la documentation de Tailwind CSS', 'priority' => 'low', 'status' => 'todo', 'due_date' => null],
            ['title' => 'Mettre l\'API en ligne', 'description' => 'Pour que tout le monde puisse la tester', 'priority' => 'medium', 'status' => 'todo', 'due_date' => $jour(21)],
            ['title' => 'Ranger mes captures d\'écran', 'priority' => 'low', 'status' => 'todo', 'due_date' => $jour(-3)],
        ]);
    }
}
