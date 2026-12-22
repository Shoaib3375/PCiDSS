<script setup lang="ts">
import { computed } from 'vue'

import StatusBadge from '@/components/ui/StatusBadge.vue'

import type { SystemHealth } from '../api/systemHealth'

const props = defineProps<{
  health: SystemHealth | null
  error: string | null
  loading: boolean
}>()

const emit = defineEmits<{
  refresh: []
}>()

interface StatusRow {
  name: string
  label: string
  status: 'pass' | 'fail' | 'unknown'
}

const CHECK_LABELS: Record<string, string> = {
  database: 'PostgreSQL',
  redis: 'Redis',
}

const rows = computed<StatusRow[]>(() => {
  // The API counts as reachable whenever it answered with a health report, even a 503.
  const api: StatusRow = {
    name: 'api',
    label: 'API',
    status: props.health ? 'pass' : props.error ? 'fail' : 'unknown',
  }

  const checks = Object.entries(props.health?.checks ?? {}).map(([name, status]): StatusRow => ({
    name,
    label: CHECK_LABELS[name] ?? name,
    status,
  }))

  return [api, ...checks]
})
</script>

<template>
  <div class="rounded-lg border border-slate-200 bg-white shadow-sm">
    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
      <div>
        <h2 class="text-base font-semibold">System status</h2>
        <p class="text-sm text-slate-500">Result of GET /api/v1/health</p>
      </div>
      <button
        type="button"
        class="rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-wait disabled:opacity-50"
        :disabled="loading"
        @click="emit('refresh')"
      >
        {{ loading ? 'Checking...' : 'Refresh' }}
      </button>
    </div>

    <ul class="divide-y divide-slate-100">
      <li
        v-for="row in rows"
        :key="row.name"
        class="flex items-center justify-between px-5 py-3 text-sm"
        :data-testid="`status-${row.name}`"
      >
        <span class="font-medium text-slate-700">{{ row.label }}</span>
        <StatusBadge :status="row.status" />
      </li>
    </ul>

    <p v-if="error" role="alert" class="border-t border-slate-200 px-5 py-3 text-sm text-red-700">
      {{ error }}
    </p>
  </div>
</template>
