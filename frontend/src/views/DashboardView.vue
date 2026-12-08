<script setup>
/*
| Le tableau de bord : les premiers VRAIS chiffres venus de l'API.
|
| On réutilise les filtres de la démo #04. Avec per_page=1, l'API
| renvoie une seule tâche… mais aussi "total" : le nombre de résultats.
|   /tasks?per_page=1              → total de mes tâches
|   /tasks?status=done&per_page=1  → combien sont terminées
|   /tasks?overdue=1&per_page=1    → combien sont en retard
*/
import { computed, onMounted, ref } from 'vue'
import { api } from '../api'
import { auth } from '../auth'
import AppIcon from '../components/AppIcon.vue'

const loading = ref(true)
const error = ref('')
const stats = ref({ total: 0, done: 0, overdue: 0 })
const lateTasks = ref([])

const completionRate = computed(() =>
  stats.value.total ? Math.round((stats.value.done / stats.value.total) * 100) : 0,
)

const cards = computed(() => [
  { label: 'Tâches au total', value: stats.value.total, icon: 'list', color: 'bg-sky-50 text-sky-600', hint: 'Toutes périodes confondues' },
  { label: 'Terminées', value: stats.value.done, icon: 'check', color: 'bg-emerald-50 text-emerald-600', hint: `${completionRate.value} % de mes tâches` },
  { label: 'En retard', value: stats.value.overdue, icon: 'alert', color: 'bg-red-50 text-red-600', hint: stats.value.overdue ? 'À rattraper en priorité' : 'Rien en retard, bravo !' },
])

const priorityLabels = { low: 'Basse', medium: 'Moyenne', urgent: 'Urgente' }
const priorityColors = {
  low: 'bg-slate-100 text-slate-600',
  medium: 'bg-amber-50 text-amber-700',
  urgent: 'bg-red-50 text-red-700',
}
const formatDate = (d) => new Date(d).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' })

// onMounted : exécuté quand la page s'affiche
onMounted(async () => {
  try {
    // Promise.all : les 4 requêtes partent EN MÊME TEMPS, pas l'une après l'autre
    const [all, done, overdue, late] = await Promise.all([
      api('/tasks?per_page=1'),
      api('/tasks?status=done&per_page=1'),
      api('/tasks?overdue=1&per_page=1'),
      api('/tasks?overdue=1&sort=due_date&per_page=5'),
    ])
    stats.value = { total: all.total, done: done.total, overdue: overdue.total }
    lateTasks.value = late.data
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div>
    <h2 class="text-2xl font-bold text-slate-900">Bonjour {{ auth.user?.name }} 👋</h2>
    <p class="mt-1 text-slate-500">Voici où en sont tes tâches aujourd'hui.</p>

    <p v-if="error" class="mt-6 rounded-lg bg-red-50 px-4 py-3 text-red-700">{{ error }}</p>

    <!-- Les 3 cartes de chiffres -->
    <div class="mt-8 grid gap-4 sm:grid-cols-3">
      <div v-for="card in cards" :key="card.label" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex items-center gap-3">
          <span class="grid size-10 place-items-center rounded-lg" :class="card.color">
            <AppIcon :name="card.icon" class="size-5" />
          </span>
          <p class="text-sm font-medium text-slate-500">{{ card.label }}</p>
        </div>
        <p class="mt-4 text-3xl font-bold text-slate-900">
          <span v-if="loading" class="inline-block h-8 w-10 animate-pulse rounded bg-slate-100"></span>
          <template v-else>{{ card.value }}</template>
        </p>
        <p class="mt-3 border-t border-slate-100 pt-3 text-sm text-slate-500">{{ card.hint }}</p>
      </div>
    </div>

    <!-- Les tâches en retard -->
    <section class="mt-8 rounded-xl border border-slate-200 bg-white shadow-sm">
      <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
        <h3 class="font-semibold text-slate-900">À rattraper</h3>
        <RouterLink :to="{ name: 'tasks' }" class="text-sm font-medium text-brand-600 hover:underline">Voir mes tâches →</RouterLink>
      </div>

      <ul v-if="lateTasks.length" class="divide-y divide-slate-100">
        <li v-for="task in lateTasks" :key="task.id" class="flex flex-wrap items-center gap-3 px-5 py-3.5">
          <span class="min-w-0 flex-1 font-medium text-slate-800">{{ task.title }}</span>
          <span class="rounded-md px-2 py-0.5 text-xs font-semibold" :class="priorityColors[task.priority]">
            {{ priorityLabels[task.priority] }}
          </span>
          <span class="flex items-center gap-1 text-sm text-red-600">
            <AppIcon name="clock" class="size-4" /> {{ formatDate(task.due_date) }}
          </span>
        </li>
      </ul>
      <p v-else-if="!loading" class="px-5 py-8 text-center text-slate-500">Aucune tâche en retard 🎉</p>
    </section>
  </div>
</template>
