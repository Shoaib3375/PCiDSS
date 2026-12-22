import { afterEach, describe, expect, it, vi } from 'vitest'

import { ApiError, apiRequest } from '../client'

function jsonResponse(body: unknown, status = 200, headers: Record<string, string> = {}): Response {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json', ...headers },
  })
}

describe('apiRequest', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('returns the success envelope from the versioned base path', async () => {
    const fetchMock = vi.fn<typeof fetch>().mockResolvedValue(jsonResponse({ data: { ok: true } }))
    vi.stubGlobal('fetch', fetchMock)

    await expect(apiRequest('/ping')).resolves.toEqual({ data: { ok: true } })
    expect(fetchMock).toHaveBeenCalledWith(
      '/api/v1/ping',
      expect.objectContaining({ method: 'GET', credentials: 'same-origin' }),
    )
  })

  it('sends JSON bodies with a content type', async () => {
    const fetchMock = vi.fn<typeof fetch>().mockResolvedValue(jsonResponse({ data: null }, 201))
    vi.stubGlobal('fetch', fetchMock)

    await apiRequest('/things', { method: 'POST', body: { name: 'example' } })

    const init = fetchMock.mock.calls[0]?.[1] as RequestInit
    expect(init.body).toBe('{"name":"example"}')
    expect(init.headers).toMatchObject({ 'Content-Type': 'application/json' })
  })

  it('throws an ApiError built from the error envelope', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn<typeof fetch>().mockResolvedValue(
        jsonResponse(
          {
            error: {
              code: 'not_found',
              message: 'The requested resource was not found.',
              correlation_id: '0194f1c6-3f3a-7c2b-9e5d-2b6a1c9d8e7f',
            },
          },
          404,
        ),
      ),
    )

    const error = await apiRequest('/missing').catch((cause: unknown) => cause)

    expect(error).toBeInstanceOf(ApiError)
    expect(error).toMatchObject({
      status: 404,
      code: 'not_found',
      message: 'The requested resource was not found.',
      correlationId: '0194f1c6-3f3a-7c2b-9e5d-2b6a1c9d8e7f',
    })
  })

  it('accepts listed non-2xx statuses that carry a success envelope', async () => {
    const body = { data: { status: 'fail', checks: { database: 'fail' } } }
    vi.stubGlobal('fetch', vi.fn<typeof fetch>().mockResolvedValue(jsonResponse(body, 503)))

    await expect(apiRequest('/health', { acceptStatuses: [503] })).resolves.toEqual(body)
  })

  it('falls back to the correlation header when the body is not an envelope', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn<typeof fetch>().mockResolvedValue(
        new Response('<html>Bad gateway</html>', {
          status: 502,
          headers: { 'X-Correlation-ID': 'header-id' },
        }),
      ),
    )

    await expect(apiRequest('/ping')).rejects.toMatchObject({
      status: 502,
      code: 'http_error',
      correlationId: 'header-id',
    })
  })

  it('reports network failures as network_error', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn<typeof fetch>().mockRejectedValue(new TypeError('Failed to fetch')),
    )

    await expect(apiRequest('/ping')).rejects.toMatchObject({ status: 0, code: 'network_error' })
  })
})
