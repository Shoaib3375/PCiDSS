import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'

import { ApiError } from '@/services/api/client'

import { fetchSystemHealth, type SystemHealth } from '../api/systemHealth'
import DashboardView from '../views/DashboardView.vue'

vi.mock('../api/systemHealth', () => ({
  fetchSystemHealth: vi.fn<(signal?: AbortSignal) => Promise<SystemHealth>>(),
}))

const fetchSystemHealthMock = vi.mocked(fetchSystemHealth)

describe('DashboardView', () => {
  afterEach(() => {
    vi.resetAllMocks()
  })

  it('shows the status of every dependency reported by the API', async () => {
    fetchSystemHealthMock.mockResolvedValue({
      status: 'fail',
      checks: { database: 'pass', redis: 'fail' },
    })

    const wrapper = mount(DashboardView)
    await flushPromises()

    expect(wrapper.get('[data-testid="status-api"]').text()).toContain('Operational')
    expect(wrapper.get('[data-testid="status-database"]').text()).toContain('PostgreSQL')
    expect(wrapper.get('[data-testid="status-database"]').text()).toContain('Operational')
    expect(wrapper.get('[data-testid="status-redis"]').text()).toContain('Unavailable')
    expect(wrapper.find('[role="alert"]').exists()).toBe(false)
  })

  it('shows the error with its reference when the API cannot be reached', async () => {
    fetchSystemHealthMock.mockRejectedValue(
      new ApiError(502, 'http_error', 'The request failed with status 502.', 'ref-123'),
    )

    const wrapper = mount(DashboardView)
    await flushPromises()

    expect(wrapper.get('[data-testid="status-api"]').text()).toContain('Unavailable')
    expect(wrapper.get('[role="alert"]').text()).toBe(
      'The request failed with status 502. Reference: ref-123',
    )
  })

  it('checks again when Refresh is clicked', async () => {
    fetchSystemHealthMock.mockResolvedValue({ status: 'pass', checks: { database: 'pass' } })

    const wrapper = mount(DashboardView)
    await flushPromises()
    await wrapper.get('button').trigger('click')
    await flushPromises()

    expect(fetchSystemHealthMock).toHaveBeenCalledTimes(2)
  })
})
