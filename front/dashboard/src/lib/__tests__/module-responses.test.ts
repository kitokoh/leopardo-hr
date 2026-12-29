import { mergePage, readPage, type PageMeta } from '../module-responses';

it('requires consistent pagination metadata before treating a collection as complete', () => {
  const first = readPage({ data: [{ id: 1 }], meta: { current_page: 1, last_page: 2, total: 2 } }, 1);
  const second = readPage({ data: [{ id: 2 }], meta: { current_page: 2, last_page: 2, total: 2 } }, 2);

  expect(first.next).toBe(2);
  expect(second.next).toBe(0);
  expect(mergePage(first.rows, [{ id: 1 }, ...second.rows])).toEqual([{ id: 1 }, { id: 2 }]);
});

const invalidPages: Array<[
  { data?: Array<{ id: number }>; meta?: PageMeta },
  number,
]> = [
  [{ data: [] }, 1],
  [{ data: [], meta: { current_page: 2, last_page: 2 } }, 1],
  [{ data: [], meta: { current_page: 2, last_page: 1 } }, 2],
  [{ data: [], meta: { current_page: 1, last_page: 1, total: -1 } }, 1],
];

it.each(invalidPages)('rejects malformed pagination metadata', (payload, page) => {
  expect(() => readPage(payload, page)).toThrow('Invalid page');
});

it('rejects invalid identifiers and duplicates within a page', () => {
  const meta = { current_page: 1, last_page: 1 };
  expect(() => readPage({ data: [{ id: 1 }, { id: 1 }], meta }, 1)).toThrow('Invalid page');
  expect(() => readPage({ data: [{ id: 0 }], meta }, 1)).toThrow('Invalid page');
});
