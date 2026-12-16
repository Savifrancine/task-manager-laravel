<script setup>
/*
| Une fenêtre "Es-tu sûre ?" avant une action qu'on ne peut pas annuler.
|
| Utilisation, depuis la page :
|   const ok = await confirmDialog.value.ask('Supprimer « Mon CV » ?')
|   if (ok) { ... }
|
| ask() renvoie une "promesse" : le code attend que la personne clique
| sur "Supprimer" (true) ou "Annuler" (false), puis continue.
*/
import { ref } from 'vue'

const dialog = ref(null)
const message = ref('')
let answer = () => {}

function ask(text) {
  message.value = text
  dialog.value.showModal()
  return new Promise((resolve) => (answer = resolve))
}

function reply(value) {
  dialog.value.close()
  answer(value)
}

defineExpose({ ask })
</script>

<template>
  <!-- @cancel : touche Échap = "Annuler" -->
  <dialog
    ref="dialog"
    class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-2xl p-6 shadow-2xl backdrop:bg-slate-900/50"
    @cancel.prevent="reply(false)"
  >
    <p class="font-semibold text-slate-900">{{ message }}</p>
    <p class="mt-1 text-sm text-slate-500">Cette action est définitive.</p>
    <div class="mt-6 flex justify-end gap-3">
      <button type="button" class="rounded-lg px-4 py-2 font-medium text-slate-600 hover:bg-slate-100" @click="reply(false)">Annuler</button>
      <button type="button" class="rounded-lg bg-red-600 px-4 py-2 font-semibold text-white hover:bg-red-700" @click="reply(true)">Supprimer</button>
    </div>
  </dialog>
</template>
