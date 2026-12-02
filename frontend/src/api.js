/*
| api.js — le "facteur" de l'interface.
|
| Toutes les requêtes vers l'API passent par ici. C'est exactement ce que
| faisait Postman, mais en code :
|   - l'adresse                    →  /api/...
|   - le header Accept             →  "je veux du JSON"
|   - le header Authorization      →  "Bearer <mon jeton>" si je suis connectée
*/

const TOKEN_KEY = 'task-manager.token'

/*
| Le jeton est gardé dans le localStorage du navigateur : il survit
| quand on recharge la page. Simple et suffisant pour cette démo.
| (En production, on étudierait aussi les cookies de session de Sanctum.)
*/
export const tokenStorage = {
  get: () => localStorage.getItem(TOKEN_KEY),
  set: (token) => localStorage.setItem(TOKEN_KEY, token),
  clear: () => localStorage.removeItem(TOKEN_KEY),
}

/** Une erreur de l'API, avec son code HTTP (401, 422…) et ses détails. */
export class ApiError extends Error {
  constructor(status, body) {
    super(body?.message || `Erreur ${status}`)
    this.status = status
    this.errors = body?.errors || {} // erreurs de validation (422), champ par champ
  }
}

/** Fonction appelée quand l'API répond 401 (jeton expiré ou supprimé). */
let onUnauthorized = () => {}
export function setUnauthorizedHandler(handler) {
  onUnauthorized = handler
}

/**
 * Envoie une requête à l'API et renvoie la réponse JSON.
 *   await api('/tasks')                                   // GET
 *   await api('/login', { method: 'POST', body: {...} })  // POST avec données
 */
export async function api(path, { method = 'GET', body } = {}) {
  const headers = { Accept: 'application/json' }
  const token = tokenStorage.get()

  if (token) headers.Authorization = `Bearer ${token}`
  if (body) headers['Content-Type'] = 'application/json'

  const response = await fetch(`/api${path}`, {
    method,
    headers,
    body: body ? JSON.stringify(body) : undefined,
  })

  const data = await response.json().catch(() => null)

  if (!response.ok) {
    // 401 sur une route protégée : le jeton n'est plus valable → on déconnecte.
    // (Sur /login, un 401 veut juste dire "mauvais mot de passe".)
    if (response.status === 401 && path !== '/login') onUnauthorized()
    throw new ApiError(response.status, data)
  }

  return data
}
