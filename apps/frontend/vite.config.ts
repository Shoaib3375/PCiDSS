import { fileURLToPath, URL } from 'node:url'

import tailwindcss from '@tailwindcss/vite'
import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vite'
import vueDevTools from 'vite-plugin-vue-devtools'

// https://vite.dev/config/
export default defineConfig({
  plugins: [vue(), vueDevTools(), tailwindcss()],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
  server: {
    watch: {
      // Bind mounts from Windows hosts do not deliver file-change events to containers.
      usePolling: process.env.VITE_USE_POLLING === 'true',
      interval: 300,
    },
    proxy: {
      // Only used when running `npm run dev` on the host. In Docker, nginx routes /api
      // to the backend before requests reach Vite.
      '/api': {
        target: process.env.VITE_API_PROXY_TARGET ?? 'http://localhost:8088',
      },
    },
  },
})
