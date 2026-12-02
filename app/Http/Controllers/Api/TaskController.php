<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * TaskController — le "C" de MVC.
 *
 * Le contrôleur reçoit la requête HTTP, demande au modèle (Task)
 * de lire ou d'écrire en base, puis renvoie une réponse JSON.
 * Une méthode = une action de l'API.
 *
 * Démo #02 : toutes ces routes sont protégées (middleware auth:sanctum).
 * $request->user() est donc toujours l'utilisateur connecté.
 */
class TaskController extends Controller
{
    /**
     * GET /api/tasks — Lister MES tâches, avec filtres et pagination.
     *
     * Exemples :
     *   /api/tasks?status=in_progress           les tâches en cours
     *   /api/tasks?priority=urgent&overdue=1    les urgentes en retard
     *   /api/tasks?search=linkedin              le mot "linkedin" dans le titre ou la description
     *   /api/tasks?sort=due_date                la date limite la plus proche d'abord
     *   /api/tasks?page=2&per_page=5            la 2e page, 5 tâches par page
     */
    public function index(Request $request): JsonResponse
    {
        // 1. On vérifie aussi les paramètres de l'URL : ?status=nimportequoi → 422
        $filters = $request->validate([
            'status'   => ['nullable', Rule::enum(TaskStatus::class)],
            'priority' => ['nullable', Rule::enum(TaskPriority::class)],
            'overdue'  => ['nullable', 'boolean'],
            'search'   => ['nullable', 'string', 'max:100'],
            'sort'     => ['nullable', 'in:recent,due_date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        // 2. On part TOUJOURS de l'utilisateur connecté : impossible de voir
        //    les tâches des autres, même avec des filtres.
        //    when(condition, ...) = "n'ajoute ce filtre QUE si le paramètre est présent".
        $tasks = $request->user()->tasks()
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['priority'] ?? null, fn ($q, $priority) => $q->where('priority', $priority))
            ->when($request->boolean('overdue'), fn ($q) => $q->overdue())
            ->when($filters['search'] ?? null, function ($q, $search) {
                // ⚠️ Piège : les parenthèses comptent !
                // Sans ce where(function…), le SQL deviendrait :
                //   user_id = 1 AND title LIKE … OR description LIKE …
                // et le "OR" laisserait passer les tâches des AUTRES utilisateurs.
                // Avec : user_id = 1 AND (title LIKE … OR description LIKE …)
                $q->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when(
                ($filters['sort'] ?? 'recent') === 'due_date',
                // Date la plus proche d'abord ; les tâches SANS date à la fin
                fn ($q) => $q->orderByRaw('due_date IS NULL')->orderBy('due_date'),
                // Par défaut : les plus récentes d'abord
                fn ($q) => $q->latest()->latest('id'),
            )
            // 3. La pagination : au lieu de TOUT renvoyer (imagine 10 000 tâches),
            //    on renvoie une page à la fois, avec les infos pour naviguer
            //    (total, page actuelle, dernière page…).
            //    withQueryString() garde les filtres dans les liens "page suivante".
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return response()->json($tasks);
    }

    /**
     * POST /api/tasks — Créer une tâche.
     */
    public function store(Request $request): JsonResponse
    {
        // 1. On valide les données AVANT de toucher à la base.
        //    Si une règle échoue, Laravel répond automatiquement 422.
        //    Rule::enum : seules les valeurs listées dans l'enum sont acceptées.
        $data = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority'    => ['sometimes', Rule::enum(TaskPriority::class)],
            'status'      => ['sometimes', Rule::enum(TaskStatus::class)],
            'due_date'    => 'nullable|date_format:Y-m-d',
        ]);

        // 2. On crée la tâche VIA la relation : Laravel remplit
        //    user_id automatiquement avec l'id de l'utilisateur connecté.
        $task = $request->user()->tasks()->create($data);

        // 3. 201 Created : le code HTTP standard pour une création réussie.
        //    fresh() relit la tâche en base : la réponse contient ainsi TOUS
        //    les champs (ex. "due_date": null), même ceux qui n'ont pas été envoyés.
        //    Un écran pourra toujours compter sur la même forme de réponse.
        return response()->json($task->fresh(), 201);
    }

    /**
     * GET /api/tasks/{id} — Afficher une tâche.
     */
    public function show(Task $task): JsonResponse
    {
        // Vérifie la règle "manage" de TaskPolicy : 403 si ce n'est pas ma tâche.
        Gate::authorize('manage', $task);

        return response()->json($task);
    }

    /**
     * PUT/PATCH /api/tasks/{id} — Modifier une tâche.
     */
    public function update(Request $request, Task $task): JsonResponse
    {
        Gate::authorize('manage', $task);

        // "sometimes" = la règle ne s'applique que si le champ est envoyé.
        $data = $request->validate([
            'title'       => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'priority'    => ['sometimes', Rule::enum(TaskPriority::class)],
            'status'      => ['sometimes', Rule::enum(TaskStatus::class)],
            'due_date'    => 'nullable|date_format:Y-m-d',
        ]);

        $task->update($data);

        return response()->json($task);
    }

    /**
     * PATCH /api/tasks/{id}/complete — Marquer une tâche comme terminée.
     */
    public function complete(Task $task): JsonResponse
    {
        Gate::authorize('manage', $task);

        $task->update(['status' => TaskStatus::Done]);

        return response()->json($task);
    }

    /**
     * DELETE /api/tasks/{id} — Supprimer une tâche.
     */
    public function destroy(Task $task): JsonResponse
    {
        Gate::authorize('manage', $task);

        $task->delete();

        return response()->json([
            'message' => 'Tâche supprimée avec succès.',
        ]);
    }
}
