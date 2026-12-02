<script setup>
import AppIcon from '../components/AppIcon.vue'
</script>

<template>
  <!-- Cette page sera construite dans la démo #06 : le tableau complet des tâches -->
  <div class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
    <span class="mx-auto grid size-12 place-items-center rounded-full bg-brand-50 text-brand-600">
      <AppIcon name="tasks" class="size-6" />
    </span>
    <h2 class="mt-4 text-lg font-semibold text-slate-900">Le tableau des tâches arrive bientôt</h2>
    <p class="mx-auto mt-2 max-w-md text-slate-500">
      Prochaine étape (démo #06) : la liste complète avec les filtres, les badges de priorité et de statut,
      la pagination, et les formulaires pour créer ou modifier une tâche.
    </p>
  </div>
</template>
