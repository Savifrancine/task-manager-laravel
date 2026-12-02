<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Démo #04 : la tâche devient plus riche.
 *
 *   + priority  : low / medium / urgent       (par défaut : medium)
 *   + status    : todo / in_progress / done   (par défaut : todo)
 *   + due_date  : date limite, facultative
 *   - completed : remplacé par "status"
 *
 * Point important : la base contient DÉJÀ des tâches (en local, dans Docker…).
 * On ne doit rien perdre : une tâche qui était "completed = true"
 * doit devenir "status = done". On convertit donc les données
 * AVANT de supprimer l'ancienne colonne.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Ajouter les nouvelles colonnes
        Schema::table('tasks', function (Blueprint $table) {
            $table->string('priority', 20)->default('medium')->after('description');
            $table->string('status', 20)->default('todo')->after('priority');
            $table->date('due_date')->nullable()->after('status');
        });

        // 2. Recopier l'ancienne information dans la nouvelle colonne
        DB::table('tasks')->where('completed', true)->update(['status' => 'done']);

        // 3. Supprimer l'ancienne colonne, devenue inutile
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('completed');
        });
    }

    /**
     * Retour en arrière (php artisan migrate:rollback) : le chemin inverse.
     * "En cours" n'existait pas avant : ces tâches redeviennent "non terminées".
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->boolean('completed')->default(false)->after('description');
        });

        DB::table('tasks')->where('status', 'done')->update(['completed' => true]);

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['priority', 'status', 'due_date']);
        });
    }
};
