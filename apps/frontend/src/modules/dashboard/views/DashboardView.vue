<script setup lang="ts">
import SystemStatusPanel from '../components/SystemStatusPanel.vue'
import { useSystemHealth } from '../composables/useSystemHealth'

const { health, error, loading, refresh } = useSystemHealth()
</script>

<template>
  <section class="max-w-4xl space-y-6">
    <header>
      <h1 class="text-2xl font-semibold tracking-tight">Overview</h1>
      <p class="mt-1 text-sm text-slate-600">
        Foundation build. Compliance, assessment and security sections appear in the navigation as
        they are delivered.
      </p>
    </header>

    <SystemStatusPanel :health="health" :error="error" :loading="loading" @refresh="refresh" />
  </section>
</template>
