/*
| auth.js — la "mémoire" de la connexion, partagée par toutes les pages.
|
| reactive() : quand auth.user change, chaque écran qui l'affiche
| (le menu, le bonjour du tableau de bord…) se met à jour tout seul.
*/
import { reactive } from 'vue'
import { api, tokenStorage } from './api'

export const auth = reactive({
  user: null, // { id, name, email } quand on est connectée

  /** A-t-on un jeton ? (même si on ne connaît pas encore l'utilisateur) */
  get hasToken() {
    return tokenStorage.get() !== null
  },

  /** POST /api/login : on envoie e-mail + mot de passe, on reçoit un jeton. */
  async login(email, password) {
    const data = await api('/login', { method: 'POST', body: { email, password } })
    tokenStorage.set(data.token)
    this.user = data.user
  },

  /** GET /api/me : "qui suis-je ?", utile après un rechargement de page. */
  async loadUser() {
    this.user = await api('/me')
  },

  /** POST /api/logout : l'API détruit le jeton, puis on l'oublie ici aussi. */
  async logout() {
    try {
      await api('/logout', { method: 'POST' })
    } finally {
      // Même si l'API ne répond pas, on se déconnecte côté interface.
      this.forget()
    }
  },

  /** Oublier la session, sans appeler l'API (jeton déjà invalide). */
  forget() {
    tokenStorage.clear()
    this.user = null
  },
})
