<?php

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    // Permet Task::factory() : fabriquer des tâches de test en une ligne.
    use HasFactory;

    /**
     * Champs modifiables via create() / update().
     *
     * "user_id" n'y figure PAS volontairement : le propriétaire est
     * toujours l'utilisateur connecté, jamais une valeur envoyée par le client.
     * Sinon, n'importe qui pourrait créer une tâche au nom d'un autre.
     */
    protected $fillable = [
        'title',
        'description',
        'priority',
        'status',
        'due_date',
    ];

    /**
     * Valeurs par défaut (cohérentes avec la migration).
     */
    protected $attributes = [
        'priority' => 'medium',
        'status' => 'todo',
    ];

    /**
     * "is_overdue" n'existe pas en base : il est CALCULÉ (voir isOverdue()
     * plus bas) et ajouté automatiquement au JSON de chaque tâche.
     */
    protected $appends = ['is_overdue'];

    /**
     * Relation : une tâche appartient à un utilisateur.
     * Exemple : $task->user  → son propriétaire.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Conversion des types entre la base et PHP :
     * - priority / status : texte en base  →  enum en PHP (valeurs contrôlées)
     * - due_date          : texte en base  →  vraie date en PHP,
     *                       renvoyée au format "2026-12-31" dans le JSON
     */
    protected function casts(): array
    {
        return [
            'priority' => TaskPriority::class,
            'status' => TaskStatus::class,
            'due_date' => 'date:Y-m-d',
        ];
    }

    /**
     * Une tâche est EN RETARD si :
     *   elle a une date limite, ET cette date est passée, ET elle n'est pas terminée.
     */
    protected function isOverdue(): Attribute
    {
        return Attribute::get(fn (): bool => $this->due_date !== null
            && $this->due_date->isBefore(today())
            && $this->status !== TaskStatus::Done);
    }

    /**
     * La MÊME règle, mais traduite en SQL pour filtrer en base.
     * Utilisation : $user->tasks()->overdue()->get()
     *
     * Un "scope" est un filtre réutilisable, qu'on appelle comme une méthode.
     */
    public function scopeOverdue(Builder $query): void
    {
        $query->whereNotNull('due_date')
            ->whereDate('due_date', '<', today())
            ->where('status', '!=', TaskStatus::Done);
    }
}
