<script setup>
/*
| La fenêtre "Nouvelle tâche" / "Modifier la tâche".
|
| On utilise la balise HTML <dialog> : le navigateur gère tout seul
| le fond assombri, la touche Échap pour fermer, et le clavier.
|
| Un seul formulaire pour deux usages :
|   open()      → création     (POST /api/tasks)
|   open(task)  → modification (PUT  /api/tasks/{id})
*/
import { computed, nextTick, ref } from 'vue'
import { api } from '../api'
import { PRIORITIES, STATUSES } from '../labels'

const emit = defineEmits(['saved'])

const dialog = ref(null)
const titleInput = ref(null)
const editing = ref(null) // la tâche modifiée, ou null pour une création
const form = ref({})
const errors = ref({})
const saving = ref(false)

const isNew = computed(() => editing.value === null)

/** Appelée par la page parente : formDialog.value.open(task) */
async function open(task = null) {
  editing.value = task
  errors.value = {}
  form.value = {
    title: task?.title ?? '',
    description: task?.description ?? '',
    priority: task?.priority ?? 'medium',
    status: task?.status ?? 'todo',
    due_date: task?.due_date ?? '',
  }
  dialog.value.showModal()
  await nextTick()
  titleInput.value.focus()
}

function close() {
  dialog.value.close()
}

async function submit() {
  saving.value = true
  errors.value = {}

  // Un champ vide devient null : "pas de date limite", "pas de description"
  const body = { ...form.value, due_date: form.value.due_date || null, description: form.value.description || null }

  try {
    const task = isNew.value
      ? await api('/tasks', { method: 'POST', body })
      : await api(`/tasks/${editing.value.id}`, { method: 'PUT', body })
    close()
    emit('saved', task, isNew.value)
  } catch (e) {
    // 422 : l'API dit quel champ ne va pas, en français → on l'affiche sous le champ
    errors.value = e.status === 422 ? e.errors : { general: [e.message] }
  } finally {
    saving.value = false
  }
}

defineExpose({ open })

const input =
  'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100'
</script>

<template>
  <dialog
    ref="dialog"
    class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl p-0 shadow-2xl backdrop:bg-slate-900/50"
    aria-labelledby="task-form-title"
  >
    <form class="p-6" novalidate @submit.prevent="submit">
      <h2 id="task-form-title" class="text-lg font-semibold text-slate-900">
        {{ isNew ? 'Nouvelle tâche' : 'Modifier la tâche' }}
      </h2>

      <p v-if="errors.general" class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ errors.general[0] }}</p>

      <div class="mt-5 space-y-4">
        <div>
          <label for="f-title" class="mb-1 block text-sm font-medium text-slate-700">Titre <span class="text-red-500">*</span></label>
          <input id="f-title" ref="titleInput" v-model="form.title" :class="input" placeholder="Ex. : Préparer mon post LinkedIn" />
          <p v-if="errors.title" class="mt-1 text-sm text-red-600">{{ errors.title[0] }}</p>
        </div>

        <div>
          <label for="f-desc" class="mb-1 block text-sm font-medium text-slate-700">Description</label>
          <textarea id="f-desc" v-model="form.description" rows="3" :class="input" placeholder="Facultatif"></textarea>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
          <div>
            <label for="f-priority" class="mb-1 block text-sm font-medium text-slate-700">Priorité</label>
            <select id="f-priority" v-model="form.priority" :class="input">
              <option v-for="(p, value) in PRIORITIES" :key="value" :value="value">{{ p.label }}</option>
            </select>
          </div>
          <div>
            <label for="f-status" class="mb-1 block text-sm font-medium text-slate-700">Statut</label>
            <select id="f-status" v-model="form.status" :class="input">
              <option v-for="(s, value) in STATUSES" :key="value" :value="value">{{ s.label }}</option>
            </select>
          </div>
          <div>
            <label for="f-due" class="mb-1 block text-sm font-medium text-slate-700">Date limite</label>
            <input id="f-due" v-model="form.due_date" type="date" :class="input" />
            <p v-if="errors.due_date" class="mt-1 text-sm text-red-600">{{ errors.due_date[0] }}</p>
          </div>
        </div>
      </div>

      <div class="mt-6 flex justify-end gap-3">
        <button type="button" class="rounded-lg px-4 py-2 font-medium text-slate-600 hover:bg-slate-100" @click="close">Annuler</button>
        <button
          type="submit" :disabled="saving"
          class="rounded-lg bg-brand-500 px-4 py-2 font-semibold text-white shadow-sm hover:bg-brand-600 disabled:opacity-60"
        >
          {{ saving ? 'Enregistrement…' : isNew ? 'Créer la tâche' : 'Enregistrer' }}
        </button>
      </div>
    </form>
  </dialog>
</template>
