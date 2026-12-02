<?php

namespace App\Enums;

/**
 * Les statuts possibles d'une tâche.
 *
 * Avant (démos #01 à #03), une tâche était seulement "terminée" ou non
 * (completed = true/false). Dans la vraie vie, il y a une étape entre les deux :
 * "je suis dessus". D'où 3 statuts.
 */
enum TaskStatus: string
{
    case Todo = 'todo';               // pas commencée
    case InProgress = 'in_progress';  // en cours
    case Done = 'done';               // terminée

    /** Libellé en français, pratique pour un futur écran. */
    public function label(): string
    {
        return match ($this) {
            self::Todo => 'Pas commencée',
            self::InProgress => 'En cours',
            self::Done => 'Terminée',
        };
    }
}
