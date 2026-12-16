<script setup>
/*
| La page "Mes tâches" : le tableau complet.
|
| Idée clé : les filtres sont rangés DANS L'ADRESSE de la page.
|   /taches?status=in_progress&priority=urgent&page=2
| Avantages : on peut recharger la page, revenir en arrière, ou partager
| le lien, et on retrouve exactement la même vue. Et l'interface n'a
| qu'à recopier ces paramètres vers l'API : /api/tasks?status=...
*/
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../api'
import { formatDate, PRIORITIES, STATUSES } from '../labels'
import AppIcon from '../components/AppIcon.vue'
import AppPagination from '../components/AppPagination.vue'
import ConfirmDialog from '../components/ConfirmDialog.vue'
import TaskBadge from '../components/TaskBadge.vue'
import TaskFormDialog from '../components/TaskFormDialog.vue'

const route = useRoute()
const router = useRouter()

const tasks = ref([])
const meta = ref({ current_page: 1, last_page: 1, total: 0 })
const loading = ref(true)
const error = ref('')
const toast = ref('')

const formDialog = ref(null)
const confirmDialog = ref(null)

// ── Les filtres, lus depuis l'adresse ───────────────────────────────
const filters = computed(() => ({
  status: route.query.status || '',
  priority: route.query.priority || '',
  overdue: route.query.overdue === '1',
  search: route.query.search || '',
  sort: route.query.sort || 'recent',
  page: Number(route.query.page) || 1,
}))

const hasFilters = computed(() => {
  const f = filters.value
  return Boolean(f.status || f.priority || f.overdue || f.search)
})

/** Change un ou plusieurs filtres dans l'adresse (et revient à la page 1). */
function setFilters(changes) {
  const query = { ...route.query, page: undefined, ...changes }
  // On retire les valeurs vides pour garder une adresse propre
  for (const key of Object.keys(query)) {
    if (query[key] === '' || query[key] === undefined || query[key] === false) delete query[key]
  }
  router.replace({ query })
}

function resetFilters() {
  search.value = ''
  router.replace({ query: {} })
}

const statusTabs = [
  { value: '', label: 'Toutes' },
  { value: 'todo', label: 'À faire' },
  { value: 'in_progress', label: 'En cours' },
  { value: 'done', label: 'Terminées' },
]

// ── La recherche : on attend que la personne arrête de taper ────────
// Sinon, taper "linkedin" enverrait 8 requêtes (l, li, lin, link…).
const search = ref(filters.value.search)
let searchTimer
watch(search, (value) => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => setFilters({ search: value.trim() }), 300)
})
onBeforeUnmount(() => clearTimeout(searchTimer))

// ── Charger les tâches depuis l'API ─────────────────────────────────
/*
| Piège : si deux requêtes partent coup sur coup, la PREMIÈRE peut
| revenir APRÈS la seconde, et afficher de vieux résultats.
| On numérote donc chaque requête et on ignore les réponses périmées.
*/
let lastRequest = 0

async function load() {
  const requestId = ++lastRequest
  loading.value = true
  error.value = ''

  const f = filters.value
  const params = new URLSearchParams({ page: f.page, sort: f.sort })
  if (f.status) params.set('status', f.status)
  if (f.priority) params.set('priority', f.priority)
  if (f.overdue) params.set('overdue', '1')
  if (f.search) params.set('search', f.search)

  try {
    const data = await api(`/tasks?${params}`)
    if (requestId !== lastRequest) return // une requête plus récente est partie entre-temps

    // Page vide (ex. on vient de supprimer la dernière tâche de la page 3) → page précédente
    if (data.data.length === 0 && f.page > 1) return setFilters({ page: f.page - 1 })

    tasks.value = data.data
    meta.value = data
  } catch (e) {
    if (requestId === lastRequest) error.value = e.message
  } finally {
    if (requestId === lastRequest) loading.value = false
  }
}

// Dès que l'adresse change (filtre, page…), on recharge. immediate : aussi au premier affichage.
// (On vérifie qu'on est toujours sur cette page : en la quittant, l'adresse change aussi.)
watch(() => route.query, () => route.name === 'tasks' && load(), { immediate: true })

// Bouton « Retour » du navigateur : la case de recherche suit l'adresse
watch(() => route.query.search, (value) => { if ((value || '') !== search.value.trim()) search.value = value || '' })

// ── Les actions ─────────────────────────────────────────────────────
function showToast(message) {
  toast.value = message
  setTimeout(() => (toast.value = ''), 2500)
}

function onSaved(task, isNew) {
  showToast(isNew ? `« ${task.title} » a été créée.` : 'Modifications enregistrées.')
  load()
}

async function complete(task) {
  await api(`/tasks/${task.id}/complete`, { method: 'PATCH' })
  showToast(`« ${task.title} » est terminée. Bravo ! 🎉`)
  load()
}

async function remove(task) {
  const ok = await confirmDialog.value.ask(`Supprimer « ${task.title} » ?`)
  if (!ok) return
  await api(`/tasks/${task.id}`, { method: 'DELETE' })
  showToast('Tâche supprimée.')
  load()
}

const control =
  'rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-brand-500 focus:ring-4 focus:ring-brand-100'
</script>

<template>
  <div>
    <!-- En-tête -->
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h2 class="text-2xl font-bold text-slate-900">Mes tâches</h2>
        <p class="mt-1 text-slate-500">Filtre, cherche, et garde le cap sur ce qui compte.</p>
      </div>
      <button
        class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2.5 font-semibold text-white shadow-sm hover:bg-brand-600"
        @click="formDialog.open()"
      >
        <span class="text-lg leading-none">+</span> Nouvelle tâche
      </button>
    </div>

    <!-- Onglets de statut -->
    <div class="mt-6 flex gap-1 overflow-x-auto border-b border-slate-200">
      <button
        v-for="tab in statusTabs" :key="tab.value"
        class="-mb-px whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition"
        :class="filters.status === tab.value ? 'border-brand-500 text-brand-700' : 'border-transparent text-slate-500 hover:text-slate-800'"
        @click="setFilters({ status: tab.value })"
      >{{ tab.label }}</button>
    </div>

    <!-- Barre de filtres -->
    <div class="mt-4 flex flex-wrap items-center gap-3">
      <input v-model="search" type="search" placeholder="🔍 Rechercher…" aria-label="Rechercher" :class="[control, 'w-full sm:w-64']" />

      <select :value="filters.priority" aria-label="Priorité" :class="control" @change="setFilters({ priority: $event.target.value })">
        <option value="">Toutes priorités</option>
        <option v-for="(p, value) in PRIORITIES" :key="value" :value="value">{{ p.label }}</option>
      </select>

      <select :value="filters.sort" aria-label="Tri" :class="control" @change="setFilters({ sort: $event.target.value === 'recent' ? '' : $event.target.value })">
        <option value="recent">Plus récentes</option>
        <option value="due_date">Date limite</option>
      </select>

      <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
        <input type="checkbox" class="size-4 accent-brand-500" :checked="filters.overdue" @change="setFilters({ overdue: $event.target.checked ? '1' : '' })" />
        En retard seulement
      </label>

      <button v-if="hasFilters" class="text-sm font-medium text-brand-600 hover:underline" @click="resetFilters">Effacer les filtres</button>
    </div>

    <p v-if="error" class="mt-6 rounded-lg bg-red-50 px-4 py-3 text-red-700">{{ error }}</p>

    <!-- Le tableau -->
    <div class="relative mt-4 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
      <!-- Pendant le chargement, on garde l'ancien contenu, juste un peu effacé -->
      <div :class="{ 'opacity-50 transition-opacity': loading }">
        <!-- Ordinateur : un vrai tableau -->
        <table v-if="tasks.length" class="hidden w-full text-left text-sm md:table">
          <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
            <tr>
              <th class="px-5 py-3 font-semibold">Tâche</th>
              <th class="px-3 py-3 font-semibold">Priorité</th>
              <th class="px-3 py-3 font-semibold">Statut</th>
              <th class="px-3 py-3 font-semibold">Date limite</th>
              <th class="px-5 py-3"><span class="sr-only">Actions</span></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="task in tasks" :key="task.id" class="group hover:bg-slate-50/70">
              <td class="max-w-sm px-5 py-3.5">
                <p class="font-semibold" :class="task.status === 'done' ? 'text-slate-400 line-through' : 'text-slate-800'">{{ task.title }}</p>
                <p v-if="task.description" class="truncate text-slate-500">{{ task.description }}</p>
              </td>
              <td class="px-3 py-3.5"><TaskBadge kind="priority" :value="task.priority" /></td>
              <td class="px-3 py-3.5"><TaskBadge kind="status" :value="task.status" /></td>
              <td class="whitespace-nowrap px-3 py-3.5">
                <span v-if="task.due_date" class="inline-flex items-center gap-1.5" :class="task.is_overdue ? 'font-semibold text-red-600' : 'text-slate-600'">
                  <AppIcon :name="task.is_overdue ? 'alert' : 'clock'" class="size-4" />
                  {{ formatDate(task.due_date) }}
                </span>
                <span v-else class="text-slate-400">—</span>
              </td>
              <td class="whitespace-nowrap px-5 py-3.5 text-right">
                <div class="flex justify-end gap-1">
                  <button v-if="task.status !== 'done'" class="rounded-md p-1.5 text-slate-400 hover:bg-emerald-50 hover:text-emerald-600" :title="`Terminer « ${task.title} »`" @click="complete(task)">
                    <AppIcon name="check" class="size-5" />
                  </button>
                  <button class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" :title="`Modifier « ${task.title} »`" @click="formDialog.open(task)">
                    <AppIcon name="edit" class="size-5" />
                  </button>
                  <button class="rounded-md p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" :title="`Supprimer « ${task.title} »`" @click="remove(task)">
                    <AppIcon name="trash" class="size-5" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>

        <!-- Téléphone : des cartes empilées (un tableau serait illisible) -->
        <ul v-if="tasks.length" class="divide-y divide-slate-100 md:hidden">
          <li v-for="task in tasks" :key="task.id" class="p-4">
            <div class="flex items-start gap-3">
              <div class="min-w-0 flex-1">
                <p class="font-semibold" :class="task.status === 'done' ? 'text-slate-400 line-through' : 'text-slate-800'">{{ task.title }}</p>
                <p v-if="task.description" class="mt-0.5 truncate text-sm text-slate-500">{{ task.description }}</p>
              </div>
              <button v-if="task.status !== 'done'" class="rounded-md p-1.5 text-slate-400 hover:text-emerald-600" :aria-label="`Terminer « ${task.title} »`" @click="complete(task)">
                <AppIcon name="check" class="size-5" />
              </button>
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-2">
              <TaskBadge kind="priority" :value="task.priority" />
              <TaskBadge kind="status" :value="task.status" />
              <span v-if="task.due_date" class="text-xs" :class="task.is_overdue ? 'font-semibold text-red-600' : 'text-slate-500'">
                {{ task.is_overdue ? '⚠ ' : '' }}{{ formatDate(task.due_date) }}
              </span>
              <span class="ml-auto flex gap-3 text-sm">
                <button class="font-medium text-slate-600" @click="formDialog.open(task)">Modifier</button>
                <button class="font-medium text-red-600" @click="remove(task)">Supprimer</button>
              </span>
            </div>
          </li>
        </ul>

        <!-- Rien à afficher -->
        <div v-if="!tasks.length && !loading" class="px-6 py-14 text-center">
          <p class="text-4xl">{{ hasFilters ? '🔍' : '📝' }}</p>
          <p class="mt-3 font-semibold text-slate-800">{{ hasFilters ? 'Aucune tâche ne correspond' : 'Aucune tâche pour le moment' }}</p>
          <p class="mt-1 text-sm text-slate-500">{{ hasFilters ? 'Essaie d\'autres filtres.' : 'Crée ta première tâche pour commencer.' }}</p>
          <button v-if="hasFilters" class="mt-4 text-sm font-medium text-brand-600 hover:underline" @click="resetFilters">Effacer les filtres</button>
        </div>
      </div>
    </div>

    <AppPagination class="mt-4" :meta="meta" @change="(page) => setFilters({ page: page > 1 ? page : undefined })" />

    <!-- Les fenêtres (invisibles tant qu'on ne les ouvre pas) -->
    <TaskFormDialog ref="formDialog" @saved="onSaved" />
    <ConfirmDialog ref="confirmDialog" />

    <!-- Petit message de confirmation en bas de l'écran -->
    <Transition enter-from-class="translate-y-4 opacity-0" leave-to-class="translate-y-4 opacity-0">
      <div
        v-if="toast" role="status"
        class="fixed bottom-6 left-1/2 z-50 -translate-x-1/2 rounded-lg bg-slate-900 px-4 py-3 text-sm font-medium text-white shadow-lg transition duration-200"
      >{{ toast }}</div>
    </Transition>
  </div>
</template>
