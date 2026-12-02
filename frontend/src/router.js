/*
| router.js — le "plan du site" : quelle adresse affiche quelle page.
|
|   /connexion   → la page de connexion (accessible à tous)
|   /            → le tableau de bord   (connexion obligatoire)
|   /taches      → mes tâches           (connexion obligatoire)
*/
import { createRouter, createWebHistory } from 'vue-router'
import { auth } from './auth'
import { setUnauthorizedHandler } from './api'
import AppLayout from './layouts/AppLayout.vue'
import LoginView from './views/LoginView.vue'
import DashboardView from './views/DashboardView.vue'
import TasksView from './views/TasksView.vue'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/connexion', name: 'login', component: LoginView, meta: { guestOnly: true } },
    {
      // Toutes ces pages partagent le même cadre : le menu à gauche + la barre du haut
      path: '/',
      component: AppLayout,
      meta: { requiresAuth: true },
      children: [
        { path: '', name: 'dashboard', component: DashboardView, meta: { title: 'Tableau de bord' } },
        { path: 'taches', name: 'tasks', component: TasksView, meta: { title: 'Mes tâches' } },
      ],
    },
    // Adresse inconnue → retour à l'accueil
    { path: '/:pathMatch(.*)*', redirect: '/' },
  ],
})

/*
| Le "garde" : il s'exécute AVANT chaque changement de page.
| C'est le videur à l'entrée : pas de jeton, pas d'entrée.
*/
router.beforeEach(async (to) => {
  if (to.meta.requiresAuth) {
    if (!auth.hasToken) {
      // On retient où la personne voulait aller, pour l'y emmener après connexion
      return { name: 'login', query: { redirect: to.fullPath } }
    }

    // Jeton présent mais page rechargée : on redemande "qui suis-je ?" à l'API
    if (!auth.user) {
      try {
        await auth.loadUser()
      } catch {
        auth.forget() // jeton refusé (401) → on repart de zéro
        return { name: 'login' }
      }
    }
  }

  // Déjà connectée ? Inutile de revoir la page de connexion.
  if (to.meta.guestOnly && auth.hasToken) return { name: 'dashboard' }
})

// Si l'API répond 401 en cours de route (jeton supprimé), retour à la connexion.
setUnauthorizedHandler(() => {
  auth.forget()
  router.push({ name: 'login' })
})

export default router
