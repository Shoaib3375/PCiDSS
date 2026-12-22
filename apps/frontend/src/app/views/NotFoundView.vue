<template>
  <section class="max-w-xl">
    <h1 class="text-2xl font-semibold tracking-tight">Page not found</h1>
    <p class="mt-2 text-sm text-slate-600">
      This page does not exist, or the section has not been built yet.
    </p>
    <RouterLink
      :to="{ name: 'dashboard' }"
      class="mt-4 inline-block text-sm font-medium text-sky-700 hover:underline"
    >
      Back to the dashboard
    </RouterLink>
  </section>
</template>
