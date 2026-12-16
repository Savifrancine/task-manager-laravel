/*
| labels.js — les mots et les couleurs affichés pour chaque valeur de l'API.
|
| L'API parle "technique" (urgent, in_progress…), l'écran parle français.
| On rassemble ces correspondances ICI, à un seul endroit : si on change
| une couleur, elle change partout (tableau de bord, liste, formulaire).
*/

export const PRIORITIES = {
  low: { label: 'Basse', badge: 'bg-slate-100 text-slate-600' },
  medium: { label: 'Moyenne', badge: 'bg-amber-50 text-amber-700' },
  urgent: { label: 'Urgente', badge: 'bg-red-50 text-red-700' },
}

export const STATUSES = {
  todo: { label: 'À faire', badge: 'bg-slate-100 text-slate-600', dot: 'bg-slate-400' },
  in_progress: { label: 'En cours', badge: 'bg-sky-50 text-sky-700', dot: 'bg-sky-500' },
  done: { label: 'Terminée', badge: 'bg-emerald-50 text-emerald-700', dot: 'bg-emerald-500' },
}

/** "2026-12-31" → "31 déc. 2026" */
export function formatDate(isoDate, { year = true } = {}) {
  if (!isoDate) return ''
  // On ajoute l'heure (midi) pour éviter qu'un fuseau horaire ne recule la date d'un jour
  return new Date(`${isoDate}T12:00:00`).toLocaleDateString('fr-FR', {
    day: 'numeric',
    month: 'short',
    ...(year ? { year: 'numeric' } : {}),
  })
}
