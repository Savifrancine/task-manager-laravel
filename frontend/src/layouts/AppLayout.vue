<script setup>
/*
| Le cadre de l'application : le menu à gauche + la barre du haut.
| Le contenu de la page change au milieu (<RouterView />), le cadre reste.
| Comme un classeur : la couverture ne bouge pas, on tourne les pages.
*/
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { auth } from '../auth'
import AppLogo from '../components/AppLogo.vue'
import AppIcon from '../components/AppIcon.vue'

const route = useRoute()
const router = useRouter()

const menu = [
  { to: { name: 'dashboard' }, label: 'Tableau de bord', icon: 'dashboard' },
  { to: { name: 'tasks' }, label: 'Mes tâches', icon: 'tasks' },
]

// Sur téléphone, le menu est caché et s'ouvre avec le bouton ☰
const menuOpen = ref(false)
watch(() => route.fullPath, () => (menuOpen.value = false)) // on le referme en changeant de page

// "Francine" → "F" : la pastille avec l'initiale
const initials = computed(() => (auth.user?.name || '?').slice(0, 1).toUpperCase())

// "mercredi 2 décembre" → "Mercredi 2 décembre" (en français, le mois reste en minuscule)
const date = new Date().toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' })
const today = date.charAt(0).toUpperCase() + date.slice(1)

const loggingOut = ref(false)
async function logout() {
  loggingOut.value = true
  await auth.logout()
  router.push({ name: 'login' })
}
</script>

<template>
  <div class="min-h-screen lg:pl-64">
    <!-- Fond sombre derrière le menu ouvert, sur téléphone -->
    <div v-if="menuOpen" class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden" @click="menuOpen = false"></div>

    <!-- ── Le menu de gauche ─────────────────────────────── -->
    <aside
      class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-slate-200 bg-white px-4 py-6 transition-transform lg:translate-x-0"
      :class="menuOpen ? 'translate-x-0' : '-translate-x-full'"
    >
      <div class="flex items-center justify-between px-2">
        <AppLogo />
        <button class="rounded-md p-1 text-slate-500 lg:hidden" aria-label="Fermer le menu" @click="menuOpen = false">
          <AppIcon name="close" class="size-5" />
        </button>
      </div>

      <p class="mt-10 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">Menu</p>
      <nav class="mt-3 space-y-1">
        <!-- RouterLink : un lien qui change de page SANS recharger le site -->
        <RouterLink
          v-for="item in menu" :key="item.label" :to="item.to"
          class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-[15px] font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
          exact-active-class="!bg-brand-50 !text-brand-700"
        >
          <AppIcon :name="item.icon" class="size-5" />
          {{ item.label }}
        </RouterLink>
      </nav>

      <!-- En bas : qui est connecté + déconnexion -->
      <div class="mt-auto border-t border-slate-200 pt-4">
        <div class="flex items-center gap-3 px-2">
          <span class="grid size-10 place-items-center rounded-full bg-brand-100 font-bold text-brand-700">{{ initials }}</span>
          <div class="min-w-0">
            <p class="truncate font-semibold text-slate-900">{{ auth.user?.name }}</p>
            <p class="truncate text-sm text-slate-500">{{ auth.user?.email }}</p>
          </div>
        </div>
        <button
          class="mt-4 flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-[15px] font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-700 disabled:opacity-60"
          :disabled="loggingOut" @click="logout"
        >
          <AppIcon name="logout" class="size-5" />
          {{ loggingOut ? 'Déconnexion…' : 'Se déconnecter' }}
        </button>
      </div>
    </aside>

    <!-- ── La barre du haut ───────────────────────────────── -->
    <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/80 px-4 backdrop-blur sm:px-8">
      <button class="-ml-1 rounded-md p-1.5 text-slate-600 lg:hidden" aria-label="Ouvrir le menu" @click="menuOpen = true">
        <AppIcon name="menu" class="size-6" />
      </button>
      <h1 class="text-lg font-semibold text-slate-900">{{ route.meta.title }}</h1>
      <p class="ml-auto hidden text-sm text-slate-500 sm:block">{{ today }}</p>
      <span class="ml-auto grid size-9 place-items-center rounded-full bg-brand-100 text-sm font-bold text-brand-700 sm:ml-4">{{ initials }}</span>
    </header>

    <!-- ── Le contenu de la page ──────────────────────────── -->
    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-8">
      <RouterView />
    </main>
  </div>
</template>
