<script setup>
/*
| La barre de pagination, sous le tableau.
| Elle utilise directement les infos renvoyées par l'API (démo #04) :
|   current_page, last_page, from, to, total
*/
import { computed } from 'vue'

const props = defineProps({ meta: { type: Object, required: true } })
const emit = defineEmits(['change'])

/*
| Les numéros à afficher. Avec beaucoup de pages, on n'affiche pas tout :
|   1 … 4 5 6 … 20   (la première, la dernière, et les voisines de la page actuelle)
*/
const pages = computed(() => {
  const { current_page: current, last_page: last } = props.meta
  const list = []
  for (let p = 1; p <= last; p++) {
    if (p === 1 || p === last || Math.abs(p - current) <= 1) list.push(p)
    else if (list.at(-1) !== '…') list.push('…')
  }
  return list
})

const btn = 'grid h-9 min-w-9 place-items-center rounded-lg px-2 text-sm font-medium transition'
</script>

<template>
  <nav class="flex flex-wrap items-center justify-between gap-3" aria-label="Pagination">
    <p class="text-sm text-slate-500">
      <template v-if="meta.total">Affichage de {{ meta.from }} à {{ meta.to }} sur {{ meta.total }} tâches</template>
    </p>

    <div v-if="meta.last_page > 1" class="flex items-center gap-1">
      <button
        :class="[btn, 'text-slate-600 hover:bg-slate-100 disabled:opacity-40']"
        :disabled="meta.current_page === 1" aria-label="Page précédente"
        @click="emit('change', meta.current_page - 1)"
      >‹</button>

      <template v-for="(p, i) in pages" :key="i">
        <span v-if="p === '…'" class="px-1 text-slate-400">…</span>
        <button
          v-else
          :class="[btn, p === meta.current_page ? 'bg-brand-500 text-white' : 'text-slate-600 hover:bg-slate-100']"
          :aria-current="p === meta.current_page ? 'page' : undefined"
          @click="emit('change', p)"
        >{{ p }}</button>
      </template>

      <button
        :class="[btn, 'text-slate-600 hover:bg-slate-100 disabled:opacity-40']"
        :disabled="meta.current_page === meta.last_page" aria-label="Page suivante"
        @click="emit('change', meta.current_page + 1)"
      >›</button>
    </div>
  </nav>
</template>
