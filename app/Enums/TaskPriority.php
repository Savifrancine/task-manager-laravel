<?php

namespace App\Enums;

/**
 * Les priorités possibles d'une tâche.
 *
 * Un "enum" (énumération) est une liste FERMÉE de valeurs autorisées.
 * Comme un menu au restaurant : on ne peut commander que ce qui est écrit.
 * Impossible d'enregistrer une priorité "super-urgente-vite" par erreur.
 *
 * La valeur entre guillemets ('low', 'medium'…) est celle stockée en base
 * et échangée dans le JSON de l'API.
 */
enum TaskPriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case Urgent = 'urgent';

    /** Libellé en français, pratique pour un futur écran. */
    public function label(): string
    {
        return match ($this) {
            self::Low => 'Basse',
            self::Medium => 'Moyenne',
            self::Urgent => 'Urgente',
        };
    }
}
