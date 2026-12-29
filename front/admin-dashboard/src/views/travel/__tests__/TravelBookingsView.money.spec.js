import { createApp, nextTick } from 'vue'
import { formatMinor } from '@/services/travel'
import TravelBookingsView from '../TravelBookingsView.vue'

const viewMocks = vi.hoisted(() => ({
  locale: 'fr',
  listTravel: vi.fn(),
  getTravel: vi.fn(),
}))

vi.mock('@/i18n/index.js', () => ({
  translate: (_locale, _key, fallback) => fallback,
}))

vi.mock('@/stores/locale.js', () => ({
  useLocaleStore: () => ({ current: viewMocks.locale }),
}))

vi.mock('@/stores/travel', () => ({
  useTravelStore: () => ({
    isReady: true,
    noTenantContext: false,
    flagActive: true,
    checkFlag: vi.fn().mockResolvedValue(undefined),
  }),
}))

vi.mock('@/services/travel', async () => {
  const actual = await vi.importActual('@/services/travel')
  return {
    ...actual,
    listTravel: viewMocks.listTravel,
    getTravel: viewMocks.getTravel,
  }
})

vi.mock('@/components/travel/TravelGate.vue', async () => {
  const { defineComponent, h } = await import('vue')
  return { default: defineComponent({ setup: () => () => h('div') }) }
})

vi.mock('@/components/travel/TravelFormModal.vue', async () => {
  const { defineComponent, h } = await import('vue')
  return { default: defineComponent({ setup: () => () => h('div') }) }
})

vi.mock('@/components/travel/TravelSeatMap.vue', async () => {
  const { defineComponent, h } = await import('vue')
  return { default: defineComponent({ setup: () => () => h('div') }) }
})

vi.mock('@/components/common/StatusBadge.vue', async () => {
  const { defineComponent, h } = await import('vue')
  return { default: defineComponent({ setup: () => () => h('span') }) }
})

vi.mock('@/components/common/ConfirmDialog.vue', async () => {
  const { defineComponent, h } = await import('vue')
  return { default: defineComponent({ setup: () => () => h('div') }) }
})

vi.mock('@/components/common/RowActionButton.vue', async () => {
  const { defineComponent, h } = await import('vue')
  return {
    default: defineComponent({
      props: ['label', 'disabled'],
      emits: ['click'],
      setup(props, { emit }) {
        return () => h('button', {
          disabled: props.disabled,
          onClick: () => emit('click'),
        }, props.label)
      },
    }),
  }
})

vi.mock('@/components/common/DataTable.vue', async () => {
  const { defineComponent, h } = await import('vue')
  return {
    default: defineComponent({
      props: ['rows'],
      setup(props, { slots }) {
        return () => h('section', (props.rows || []).map((row) => h('article', { key: row.id }, [
          h('div', { class: 'booking-list-total' }, slots['cell-total_amount_minor']?.({
            value: row.total_amount_minor,
            row,
          })),
          h('div', slots['row-actions']?.({ row })),
        ])))
      },
    }),
  }
})

function bookingDetail() {
  return {
    id: 41,
    reference: 'GV-BOOKING-41',
    trip_id: 7,
    status: 'confirmed',
    payment_status: 'confirmed',
    booking_source: 'office',
    passenger_count: 1,
    total_amount_minor: 12500,
    currency: 'TND',
    passengers: [{
      id: 1,
      full_name: 'Awa Test',
      age_category: 'adult',
      unit_price_minor: 12500,
      seat_number: null,
    }],
    tickets: [],
  }
}

async function flushView() {
  await Promise.resolve()
  await nextTick()
  await Promise.resolve()
  await nextTick()
}

describe('TravelBookingsView montants', () => {
  afterEach(() => {
    vi.clearAllMocks()
  })

  it.each(['fr', 'en', 'tr', 'ar'].flatMap((locale) => [
    ['XOF', locale],
    ['EUR', locale],
    ['TND', locale],
  ]))('formate liste, détail et passager en %s (%s)', async (currency, locale) => {
    viewMocks.locale = locale
    const booking = { ...bookingDetail(), currency }
    viewMocks.listTravel.mockImplementation((resource) => Promise.resolve(
      resource === 'trips' ? { data: [{ id: 7, code: 'TR-7' }] } : { data: [booking] },
    ))
    viewMocks.getTravel.mockResolvedValue({ data: booking })

    const root = document.createElement('div')
    document.body.appendChild(root)
    const app = createApp(TravelBookingsView)
    app.mount(root)

    try {
      await flushView()
      const expected = formatMinor(12500, currency, locale)
      expect(root.querySelector('.booking-list-total')?.textContent).toContain(expected)

      const detailButton = Array.from(root.querySelectorAll('button'))
        .find((button) => button.textContent === 'Détail')
      detailButton?.click()
      await flushView()

      expect(root.textContent.match(new RegExp(expected, 'g'))?.length).toBe(3)
    } finally {
      app.unmount()
      root.remove()
    }
  })

  it('garde zéro visible et masque une devise inconnue dans la liste et le détail', async () => {
    viewMocks.locale = 'fr'
    const booking = {
      ...bookingDetail(),
      total_amount_minor: 0,
      currency: 'ZZZ',
      passengers: [{ ...bookingDetail().passengers[0], unit_price_minor: 0 }],
    }
    viewMocks.listTravel.mockImplementation((resource) => Promise.resolve(
      resource === 'trips' ? { data: [{ id: 7, code: 'TR-7' }] } : { data: [booking] },
    ))
    viewMocks.getTravel.mockResolvedValue({ data: booking })

    const root = document.createElement('div')
    document.body.appendChild(root)
    const app = createApp(TravelBookingsView)
    app.mount(root)

    try {
      await flushView()
      expect(formatMinor(0, 'EUR', 'fr')).toBe('0,00 EUR')
      expect(root.querySelector('.booking-list-total')?.textContent).toBe('—')

      Array.from(root.querySelectorAll('button'))
        .find((button) => button.textContent === 'Détail')
        ?.click()
      await flushView()

      expect(root.textContent).not.toContain('ZZZ')
      expect(root.textContent.match(/—/g)?.length).toBeGreaterThanOrEqual(3)
    } finally {
      app.unmount()
      root.remove()
    }
  })
})
