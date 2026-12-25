import { beforeEach, describe, expect, it, vi } from 'vitest'

const apiGet = vi.hoisted(() => vi.fn())

vi.mock('@/services/api', () => ({ default: { get: apiGet } }))

import { listAdvertCatalog } from '../travel.js'

describe('listAdvertCatalog', () => {
  beforeEach(() => {
    apiGet.mockReset()
  })

  it('suit tous les curseurs et rend le catalogue complet sans troncature', async () => {
    apiGet
      .mockResolvedValueOnce({
        data: {
          data: [{ id: 1, code: 'position-001' }],
          meta: { next_cursor: 'cursor-two', has_more: true, per_page: 50 },
        },
      })
      .mockResolvedValueOnce({
        data: {
          data: [{ id: 2, code: 'position-002' }],
          meta: { next_cursor: null, has_more: false, per_page: 50 },
        },
      })

    const response = await listAdvertCatalog('advert-positions')

    expect(response.data.data.map((row) => row.code)).toEqual(['position-001', 'position-002'])
    expect(apiGet).toHaveBeenNthCalledWith(1, '/travel/advert-positions', { params: {} })
    expect(apiGet).toHaveBeenNthCalledWith(2, '/travel/advert-positions', { params: { cursor: 'cursor-two' } })
  })

  it('garde les réponses non paginées compatibles', async () => {
    apiGet.mockResolvedValueOnce({ data: { data: [{ id: 1, code: 'sponso' }] } })

    const response = await listAdvertCatalog('advert-types')

    expect(response.data.data).toEqual([{ id: 1, code: 'sponso' }])
    expect(apiGet).toHaveBeenCalledTimes(1)
  })

  it('refuse une pagination annoncée sans curseur exploitable', async () => {
    apiGet.mockResolvedValueOnce({ data: { data: [{ id: 1 }], meta: { has_more: true, next_cursor: null } } })

    await expect(listAdvertCatalog('advert-positions')).rejects.toThrow(/page suivante sans curseur/)
  })
})
