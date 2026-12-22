<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{
  status: 'pass' | 'fail' | 'unknown'
}>()

const STYLES = {
  pass: { label: 'Operational', classes: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' },
  fail: { label: 'Unavailable', classes: 'bg-red-50 text-red-700 ring-red-600/20' },
  unknown: { label: 'Unknown', classes: 'bg-slate-100 text-slate-600 ring-slate-500/20' },
} as const

const style = computed(() => STYLES[props.status])
</script>

<template>
  <span
    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset"
    :class="style.classes"
  >
    {{ style.label }}
  </span>
</template>
