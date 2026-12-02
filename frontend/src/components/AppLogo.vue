<script setup>
// Un "composant" = un morceau d'interface réutilisable, comme une brique LEGO.
// Ce logo sert sur la page de connexion ET dans le menu.
// "dark" est une option (une "prop") : texte blanc sur fond sombre.
defineProps({ dark: Boolean })
</script>

<template>
  <div class="flex items-center gap-2.5">
    <span class="grid size-9 place-items-center rounded-lg bg-brand-500 shadow-sm">
      <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="white" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
        <path d="M5 12.5l4.5 4.5L19 7.5" />
      </svg>
    </span>
    <span class="text-lg font-bold tracking-tight" :class="dark ? 'text-white' : 'text-slate-900'">Task Manager</span>
  </div>
</template>
