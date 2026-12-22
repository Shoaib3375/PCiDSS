import type { ApiErrorEnvelope, ApiSuccess } from '@/types/api'

export const API_BASE_URL: string = import.meta.env.VITE_API_BASE_URL ?? '/api/v1'

/** An API failure, built from the error envelope when the server returned one. */
export class ApiError extends Error {
  constructor(
    readonly status: number,
    readonly code: string,
    message: string,
    readonly correlationId: string | null,
    readonly details?: Record<string, unknown>,
  ) {
    super(message)
    this.name = 'ApiError'
  }
}

export interface RequestOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'
  body?: unknown
  signal?: AbortSignal
  /** Non-2xx statuses whose body is still a success envelope, such as 503 from /health. */
  acceptStatuses?: readonly number[]
}

/**
 * Calls the SecureScope API and returns its success envelope.
 *
 * @throws {ApiError} for error responses, unexpected bodies and network failures
 */
export async function apiRequest<T>(
  path: string,
  options: RequestOptions = {},
): Promise<ApiSuccess<T>> {
  const headers: Record<string, string> = { Accept: 'application/json' }
  let body: string | undefined

  if (options.body !== undefined) {
    headers['Content-Type'] = 'application/json'
    body = JSON.stringify(options.body)
  }

  let response: Response

  try {
    response = await fetch(`${API_BASE_URL}${path}`, {
      method: options.method ?? 'GET',
      headers,
      body,
      credentials: 'same-origin',
      signal: options.signal,
    })
  } catch (cause) {
    if (options.signal?.aborted) {
      throw cause
    }

    throw new ApiError(0, 'network_error', 'The API could not be reached.', null)
  }

  const correlationId = response.headers.get('X-Correlation-ID')
  const payload: unknown = await response.json().catch(() => null)

  if (response.ok || options.acceptStatuses?.includes(response.status)) {
    if (isSuccessEnvelope<T>(payload)) {
      return payload
    }

    throw new ApiError(
      response.status,
      'invalid_response',
      'The API returned an unexpected response.',
      correlationId,
    )
  }

  if (isErrorEnvelope(payload)) {
    const { code, message, details, correlation_id } = payload.error

    throw new ApiError(response.status, code, message, correlation_id ?? correlationId, details)
  }

  throw new ApiError(
    response.status,
    'http_error',
    `The request failed with status ${response.status}.`,
    correlationId,
  )
}

function isSuccessEnvelope<T>(value: unknown): value is ApiSuccess<T> {
  return typeof value === 'object' && value !== null && 'data' in value
}

function isErrorEnvelope(value: unknown): value is ApiErrorEnvelope {
  if (typeof value !== 'object' || value === null || !('error' in value)) {
    return false
  }

  const { error } = value as { error: unknown }

  return (
    typeof error === 'object' &&
    error !== null &&
    typeof (error as { code?: unknown }).code === 'string' &&
    typeof (error as { message?: unknown }).message === 'string'
  )
}
