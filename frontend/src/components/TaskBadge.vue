<script setup>
/*
| Un badge de couleur pour une priorité ou un statut.
|   <TaskBadge kind="priority" value="urgent" />  →  [ Urgente ] en rouge
|   <TaskBadge kind="status" value="done" />      →  [ ● Terminée ] en vert
*/
import { computed } from 'vue'
import { PRIORITIES, STATUSES } from '../labels'

const props = defineProps({
  kind: { type: String, required: true }, // 'priority' ou 'status'
  value: { type: String, required: true },
})

const info = computed(() => (props.kind === 'priority' ? PRIORITIES : STATUSES)[props.value])
</script>

<template>
  <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-md px-2 py-0.5 text-xs font-semibold" :class="info.badge">
    <span v-if="info.dot" class="size-1.5 rounded-full" :class="info.dot"></span>
    {{ info.label }}
  </span>
</template>
