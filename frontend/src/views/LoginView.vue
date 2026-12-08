<script setup>
/*
| La page de connexion.
| ref() crée une valeur "réactive" : quand elle change, l'écran se met à jour.
| v-model relie un champ du formulaire à cette valeur, dans les deux sens.
*/
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { auth } from '../auth'
import AppLogo from '../components/AppLogo.vue'

const router = useRouter()
const route = useRoute()

const email = ref('')
const password = ref('')
const loading = ref(false)
const error = ref('')        // message général (ex. "Identifiants incorrects.")
const fieldErrors = ref({})  // erreurs par champ, renvoyées par l'API en 422

function fillDemo() {
  email.value = 'francine@example.com'
  password.value = 'password123'
}

async function submit() {
  loading.value = true
  error.value = ''
  fieldErrors.value = {}

  try {
    await auth.login(email.value, password.value)
    // Direction la page demandée au départ, sinon le tableau de bord
    router.push(route.query.redirect || { name: 'dashboard' })
  } catch (e) {
    // Les messages viennent directement de l'API, déjà en français
    if (e.status === 422) fieldErrors.value = e.errors
    else error.value = e.status ? e.message : 'Impossible de joindre l\'API. Est-elle bien lancée ?'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="grid min-h-screen lg:grid-cols-2">
    <!-- Colonne de gauche : présentation (cachée sur téléphone) -->
    <aside class="relative hidden overflow-hidden bg-slate-900 p-12 text-white lg:flex lg:flex-col">
      <AppLogo dark />
      <div class="my-auto max-w-md">
        <h1 class="text-4xl font-bold leading-tight">
          Organise tes journées,<br /><span class="text-brand-500">une tâche à la fois.</span>
        </h1>
        <p class="mt-4 text-lg text-slate-300">
          Priorités, dates limites, filtres : tout ce qu'il faut pour savoir quoi faire maintenant.
        </p>
        <ul class="mt-8 space-y-3 text-slate-300">
          <li class="flex items-center gap-3"><span class="text-brand-500">✓</span> API REST Laravel, sécurisée par jeton</li>
          <li class="flex items-center gap-3"><span class="text-brand-500">✓</span> Interface Vue.js + Tailwind CSS</li>
          <li class="flex items-center gap-3"><span class="text-brand-500">✓</span> Construite étape par étape, en public</li>
        </ul>
      </div>
      <p class="text-sm text-slate-500">Démo #05 · De la théorie à la pratique</p>
      <div class="pointer-events-none absolute -right-24 -top-24 size-72 rounded-full bg-brand-500/20 blur-3xl"></div>
    </aside>

    <!-- Colonne de droite : le formulaire -->
    <main class="flex items-center justify-center px-4 py-12 sm:px-8">
      <div class="w-full max-w-sm">
        <div class="mb-8 lg:hidden"><AppLogo /></div>

        <h2 class="text-2xl font-bold text-slate-900">Connexion</h2>
        <p class="mt-1 text-slate-500">Content de te revoir 👋</p>

        <!-- @submit.prevent : on gère l'envoi nous-mêmes, sans recharger la page -->
        <form class="mt-8 space-y-5" @submit.prevent="submit">
          <div
            v-if="error"
            role="alert"
            class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
          >
            {{ error }}
          </div>

          <div>
            <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">E-mail</label>
            <input
              id="email" v-model="email" type="email" autocomplete="email" required
              class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100"
              placeholder="toi@exemple.com"
            />
            <p v-if="fieldErrors.email" class="mt-1 text-sm text-red-600">{{ fieldErrors.email[0] }}</p>
          </div>

          <div>
            <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Mot de passe</label>
            <input
              id="password" v-model="password" type="password" autocomplete="current-password" required
              class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100"
              placeholder="••••••••"
            />
            <p v-if="fieldErrors.password" class="mt-1 text-sm text-red-600">{{ fieldErrors.password[0] }}</p>
          </div>

          <button
            type="submit" :disabled="loading"
            class="w-full rounded-lg bg-brand-500 px-4 py-2.5 font-semibold text-white shadow-sm transition hover:bg-brand-600 disabled:cursor-wait disabled:opacity-60"
          >
            {{ loading ? 'Connexion…' : 'Se connecter' }}
          </button>
        </form>

        <div class="mt-8 rounded-lg border border-dashed border-slate-300 p-4 text-sm text-slate-500">
          Compte de démonstration : <b class="text-slate-700">francine@example.com</b> / <b class="text-slate-700">password123</b>
          <button type="button" class="mt-2 block font-medium text-brand-600 hover:underline" @click="fillDemo">
            Remplir automatiquement
          </button>
        </div>
      </div>
    </main>
  </div>
</template>
