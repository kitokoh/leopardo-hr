import { apiFetch } from '@/lib/api-client';

type AttendancePage<T> = {
  data?: T[];
  meta?: {
    per_page?: number;
    total?: number;
  };
};

const ATTENDANCE_PAGE_SIZE = 100;
const MAX_ATTENDANCE_PAGES = 10000;

/** Charge toutes les pages pour conserver le roster complet. */
export async function fetchAllPages<T>(path: string): Promise<T[]> {
  const firstUrl = `${path}${path.includes('?') ? '&' : '?'}per_page=${ATTENDANCE_PAGE_SIZE}`;
  const firstResponse = await apiFetch(firstUrl);
  if (!firstResponse.ok) {
    throw new Error('Attendance history could not be loaded.');
  }

  const firstPage = (await firstResponse.json()) as AttendancePage<T>;
  const firstRows = Array.isArray(firstPage.data) ? firstPage.data : [];
  const total = Number(firstPage.meta?.total ?? firstRows.length);
  const pageSize = Number(firstPage.meta?.per_page ?? (firstRows.length || 1));

  if (!Number.isSafeInteger(total) || total < firstRows.length || !Number.isSafeInteger(pageSize) || pageSize < 1) {
    throw new Error('Attendance pagination metadata is invalid.');
  }

  const pageCount = Math.ceil(total / pageSize);
  if (pageCount > MAX_ATTENDANCE_PAGES) {
    throw new Error('Attendance history exceeds the safe page limit.');
  }

  const rows = [...firstRows];
  for (let page = 2; page <= pageCount; page += 1) {
    const response = await apiFetch(`${path}${path.includes('?') ? '&' : '?'}per_page=${ATTENDANCE_PAGE_SIZE}&page=${page}`);
    if (!response.ok) {
      throw new Error('Attendance history could not be loaded.');
    }

    const nextPage = (await response.json()) as AttendancePage<T>;
    if (!Array.isArray(nextPage.data) || nextPage.data.length === 0) {
      throw new Error('Attendance history ended before all records were read.');
    }
    rows.push(...nextPage.data);
  }

  if (rows.length < total) {
    throw new Error('Attendance history ended before all records were read.');
  }

  return rows;
}