<script setup lang="ts">
import { navigation } from '@/app/navigation'
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-900">
    <header class="border-b border-slate-200 bg-white">
      <div class="flex h-14 items-center gap-3 px-6">
        <span class="text-lg font-semibold tracking-tight">SecureScope</span>
        <span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">
          Community Edition (development)
        </span>
      </div>
    </header>

    <div class="flex">
      <nav
        aria-label="Main"
        class="min-h-[calc(100vh-3.5rem)] w-60 shrink-0 border-r border-slate-200 bg-white px-3 py-4"
      >
        <p class="px-3 pb-2 text-xs font-semibold tracking-wide text-slate-500 uppercase">
          Workspace
        </p>
        <ul class="space-y-1">
          <li v-for="item in navigation" :key="item.label">
            <RouterLink
              v-if="item.routeName"
              :to="{ name: item.routeName }"
              class="block rounded-md px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100"
              exact-active-class="bg-slate-100 text-slate-900"
            >
              {{ item.label }}
            </RouterLink>
            <span
              v-else
              aria-disabled="true"
              class="flex cursor-not-allowed items-center justify-between rounded-md px-3 py-2 text-sm text-slate-400"
            >
              {{ item.label }}
              <span class="text-[10px] font-medium tracking-wide uppercase">Planned</span>
            </span>
          </li>
        </ul>
      </nav>

      <main class="flex-1 px-8 py-6">
        <slot />
      </main>
    </div>
  </div>
</template>
