import { onBeforeUnmount, onMounted, ref } from 'vue'

import { ApiError } from '@/services/api/client'

import { fetchSystemHealth, type SystemHealth } from '../api/systemHealth'

/** Loads API health on mount and exposes a refresh function. */
export function useSystemHealth() {
  const health = ref<SystemHealth | null>(null)
  const error = ref<string | null>(null)
  const loading = ref(false)
  let controller: AbortController | null = null

  async function refresh(): Promise<void> {
    controller?.abort()
    const current = new AbortController()
    controller = current

    loading.value = true
    error.value = null

    try {
      health.value = await fetchSystemHealth(current.signal)
    } catch (cause) {
      if (current.signal.aborted) {
        return
      }

      health.value = null
      error.value = describeError(cause)
    } finally {
      // A newer refresh owns the loading state once this one has been replaced.
      if (controller === current) {
        loading.value = false
      }
    }
  }

  onMounted(() => {
    void refresh()
  })

  onBeforeUnmount(() => {
    controller?.abort()
  })

  return { health, error, loading, refresh }
}

function describeError(cause: unknown): string {
  if (cause instanceof ApiError) {
    return cause.correlationId
      ? `${cause.message} Reference: ${cause.correlationId}`
      : cause.message
  }

  return 'Unexpected error while checking the API.'
}
