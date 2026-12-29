import { beforeEach, describe, expect, it, vi } from 'vitest'

const api = vi.hoisted(() => ({ get: vi.fn() }))

vi.mock('@/services/api', () => ({ default: api }))

import { listAllTravelSubPages } from '@/services/travel'

describe('listAllTravelSubPages', () => {
  beforeEach(() => {
    api.get.mockReset()
  })

  it('suit toutes les pages bornées sans perdre ni répéter de ligne', async () => {
    const rows = Array.from({ length: 205 }, (_, index) => ({ id: index + 1 }))
    api.get.mockImplementation(async (_path, { params }) => {
      const start = (params.page - 1) * 100

      return {
        data: {
          data: rows.slice(start, start + 100),
          meta: { last_page: 3 },
        },
      }
    })

    const received = await listAllTravelSubPages('trips', 42, 'prices')

    expect(api.get).toHaveBeenCalledTimes(3)
    expect(api.get).toHaveBeenNthCalledWith(1, '/travel/trips/42/prices', {
      params: { page: 1, per_page: 100 },
    })
    expect(received).toEqual(rows)
  })

  it('refuse une métadonnée de dernière page invalide', async () => {
    api.get.mockResolvedValue({
      data: { data: [{ id: 1 }], meta: { last_page: 0 } },
    })

    await expect(listAllTravelSubPages('trips', 42, 'prices'))
      .rejects.toThrow('La pagination de trips/42/prices a renvoyé une dernière page invalide.')
  })
})
