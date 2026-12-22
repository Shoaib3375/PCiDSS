import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'

import AppLayout from '../layouts/AppLayout.vue'
import { navigation } from '../navigation'

describe('AppLayout', () => {
  it('links built sections and marks planned sections as disabled', async () => {
    const router = createRouter({
      history: createMemoryHistory(),
      routes: [{ path: '/', name: 'dashboard', component: { render: () => null } }],
    })
    await router.push('/')

    const wrapper = mount(AppLayout, { global: { plugins: [router] } })

    expect(wrapper.get('nav a[href="/"]').text()).toBe('Dashboard')

    const planned = wrapper.findAll('nav [aria-disabled="true"]')
    expect(planned).toHaveLength(navigation.filter((item) => !item.routeName).length)
    expect(planned[0]?.text()).toContain('Compliance')
  })
})
