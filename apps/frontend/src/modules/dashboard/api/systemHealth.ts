import { apiRequest } from '@/services/api/client'

export type HealthStatus = 'pass' | 'fail'

/** Body of GET /api/v1/health (see packages/api-contracts/openapi.yaml). */
export interface SystemHealth {
  status: HealthStatus
  checks: Record<string, HealthStatus>
}

/** Fetches API health. A 503 still carries the per-check results, so it is not an error here. */
export async function fetchSystemHealth(signal?: AbortSignal): Promise<SystemHealth> {
  const { data } = await apiRequest<SystemHealth>('/health', { signal, acceptStatuses: [503] })

  return data
}
