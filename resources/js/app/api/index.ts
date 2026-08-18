import { api } from './client';
import type {
  AnakPa,
  ApiUser,
  AttendanceReport,
  AuditLog,
  AsyncOption,
  Blesscomn,
  BlesscomnSplit,
  Buku,
  DashboardData,
  LaporanPa,
  PaginatedResponse,
  Pembimbing,
  PemuridanReports,
  Wilayah,
} from '../types';

function unwrapResource<T>(payload: { data?: T } | T): T {
  return (payload as { data?: T }).data ?? (payload as T);
}

export async function fetchDashboard(params: Record<string, unknown> = {}) {
  const response = await api.get<{ data?: DashboardData } | DashboardData>(
    '/dashboard',
    { params },
  );

  return unwrapResource(response.data);
}

export async function fetchBlesscomns(
  params: Record<string, unknown> = {},
  deleted = false,
) {
  const response = await api.get<PaginatedResponse<Blesscomn>>(
    deleted ? '/blesscomns/deleted' : '/blesscomns',
    { params },
  );

  return response.data;
}

export async function fetchBlesscomn(id: string | number) {
  const response = await api.get<{ data?: Blesscomn } | Blesscomn>(
    `/blesscomns/${id}`,
  );

  return unwrapResource(response.data);
}

export async function saveBlesscomn(
  payload: Record<string, unknown>,
  id?: string | number,
) {
  const response = id
    ? await api.put<{ data?: Blesscomn } | Blesscomn>(`/blesscomns/${id}`, payload)
    : await api.post<{ data?: Blesscomn } | Blesscomn>('/blesscomns', payload);

  return unwrapResource(response.data);
}

export async function deleteBlesscomn(id: number) {
  await api.delete(`/blesscomns/${id}`);
}

export async function restoreBlesscomn(id: number) {
  const response = await api.post<{ data?: Blesscomn } | Blesscomn>(
    `/blesscomns/${id}/restore`,
  );

  return unwrapResource(response.data);
}

export async function fetchAttendance(params: Record<string, unknown> = {}) {
  const response = await api.get<PaginatedResponse<AttendanceReport>>(
    '/attendance',
    { params },
  );

  return response.data;
}

export async function fetchAttendanceReport(id: string | number) {
  const response = await api.get<{ data?: AttendanceReport } | AttendanceReport>(
    `/attendance/${id}`,
  );

  return unwrapResource(response.data);
}

export async function saveAttendance(
  payload: Record<string, unknown>,
  id?: string | number,
) {
  const response = id
    ? await api.put<{ data?: AttendanceReport } | AttendanceReport>(
        `/attendance/${id}`,
        payload,
      )
    : await api.post<{ data?: AttendanceReport } | AttendanceReport>(
        '/attendance',
        payload,
      );

  return unwrapResource(response.data);
}

export async function deleteAttendance(id: number) {
  await api.delete(`/attendance/${id}`);
}

export async function fetchSplits(params: Record<string, unknown> = {}) {
  const response = await api.get<PaginatedResponse<BlesscomnSplit>>('/splits', {
    params,
  });

  return response.data;
}

export async function createSplit(payload: Record<string, unknown>) {
  const response = await api.post<{ data?: BlesscomnSplit } | BlesscomnSplit>(
    '/splits',
    payload,
  );

  return unwrapResource(response.data);
}

export async function fetchUsers(params: Record<string, unknown> = {}) {
  const response = await api.get<PaginatedResponse<ApiUser>>('/users', {
    params,
  });

  return response.data;
}

export async function saveUser(
  payload: Record<string, unknown>,
  id?: number,
) {
  const response = id
    ? await api.put<{ data?: ApiUser } | ApiUser>(`/users/${id}`, payload)
    : await api.post<{ data?: ApiUser } | ApiUser>('/users', payload);

  return unwrapResource(response.data);
}

export async function deactivateUser(id: number) {
  await api.delete(`/users/${id}`);
}

export async function fetchAuditLogs(params: Record<string, unknown> = {}) {
  const response = await api.get<PaginatedResponse<AuditLog>>('/audit-logs', {
    params,
  });

  return response.data;
}

export async function fetchWilayahs(params: Record<string, unknown> = {}) {
  const response = await api.get<{ data?: Wilayah[] } | Wilayah[]>('/wilayahs', {
    params,
  });

  return unwrapResource(response.data);
}

export async function fetchWilayah(id: string | number) {
  const response = await api.get<{ data?: Wilayah } | Wilayah>(`/wilayahs/${id}`);

  return unwrapResource(response.data);
}

export async function saveWilayah(payload: Record<string, unknown>, id?: string | number) {
  const response = id
    ? await api.put<{ data?: Wilayah } | Wilayah>(`/wilayahs/${id}`, payload)
    : await api.post<{ data?: Wilayah } | Wilayah>('/wilayahs', payload);

  return unwrapResource(response.data);
}

export async function deleteWilayah(id: number) {
  await api.delete(`/wilayahs/${id}`);
}

export async function fetchBuku(
  params: Record<string, unknown> = {},
  deleted = false,
) {
  const response = await api.get<PaginatedResponse<Buku>>(
    deleted ? '/buku/deleted' : '/buku',
    { params },
  );

  return response.data;
}

export async function fetchBukuDetail(id: string | number) {
  const response = await api.get<{ data?: Buku } | Buku>(`/buku/${id}`);

  return unwrapResource(response.data);
}

export async function saveBuku(payload: Record<string, unknown>, id?: string | number) {
  const response = id
    ? await api.put<{ data?: Buku } | Buku>(`/buku/${id}`, payload)
    : await api.post<{ data?: Buku } | Buku>('/buku', payload);

  return unwrapResource(response.data);
}

export async function deleteBuku(id: number) {
  await api.delete(`/buku/${id}`);
}

export async function restoreBuku(id: number) {
  const response = await api.post<{ data?: Buku } | Buku>(`/buku/${id}/restore`);

  return unwrapResource(response.data);
}

export async function fetchPembimbings(
  params: Record<string, unknown> = {},
  deleted = false,
) {
  const response = await api.get<PaginatedResponse<Pembimbing>>(
    deleted ? '/pembimbing/deleted' : '/pembimbing',
    { params },
  );

  return response.data;
}

export async function fetchPembimbing(id: string | number) {
  const response = await api.get<{ data?: Pembimbing } | Pembimbing>(
    `/pembimbing/${id}`,
  );

  return unwrapResource(response.data);
}

export async function fetchPembimbingOptions(
  params: Record<string, unknown> = {},
) {
  const response = await api.get<{ data: AsyncOption[] }>('/pembimbing/options', {
    params,
  });

  return response.data.data;
}

export async function savePembimbing(
  payload: Record<string, unknown>,
  id?: string | number,
) {
  const response = id
    ? await api.put<{ data?: Pembimbing } | Pembimbing>(
        `/pembimbing/${id}`,
        payload,
      )
    : await api.post<{ data?: Pembimbing } | Pembimbing>('/pembimbing', payload);

  return unwrapResource(response.data);
}

export async function deletePembimbing(id: number) {
  await api.delete(`/pembimbing/${id}`);
}

export async function restorePembimbing(id: number) {
  const response = await api.post<{ data?: Pembimbing } | Pembimbing>(
    `/pembimbing/${id}/restore`,
  );

  return unwrapResource(response.data);
}

export async function fetchAnakPa(
  params: Record<string, unknown> = {},
  deleted = false,
) {
  const response = await api.get<PaginatedResponse<AnakPa>>(
    deleted ? '/anak-pa/deleted' : '/anak-pa',
    { params },
  );

  return response.data;
}

export async function fetchAnakPaDetail(id: string | number) {
  const response = await api.get<{ data?: AnakPa } | AnakPa>(`/anak-pa/${id}`);

  return unwrapResource(response.data);
}

export async function fetchAnakPaOptions(
  params: Record<string, unknown> = {},
) {
  const response = await api.get<{ data: AsyncOption[] }>('/anak-pa/options', {
    params,
  });

  return response.data.data;
}

export async function saveAnakPa(
  payload: Record<string, unknown>,
  id?: string | number,
) {
  const response = id
    ? await api.put<{ data?: AnakPa } | AnakPa>(`/anak-pa/${id}`, payload)
    : await api.post<{ data?: AnakPa } | AnakPa>('/anak-pa', payload);

  return unwrapResource(response.data);
}

export async function deleteAnakPa(id: number) {
  await api.delete(`/anak-pa/${id}`);
}

export async function restoreAnakPa(id: number) {
  const response = await api.post<{ data?: AnakPa } | AnakPa>(
    `/anak-pa/${id}/restore`,
  );

  return unwrapResource(response.data);
}

export async function fetchLaporanPa(
  params: Record<string, unknown> = {},
  deleted = false,
) {
  const response = await api.get<PaginatedResponse<LaporanPa>>(
    deleted ? '/laporan-pa/deleted' : '/laporan-pa',
    { params },
  );

  return response.data;
}

export async function fetchLaporanPaDetail(id: string | number) {
  const response = await api.get<{ data?: LaporanPa } | LaporanPa>(
    `/laporan-pa/${id}`,
  );

  return unwrapResource(response.data);
}

export async function saveLaporanPa(
  payload: Record<string, unknown>,
  id?: string | number,
) {
  const response = id
    ? await api.put<{ data?: LaporanPa } | LaporanPa>(
        `/laporan-pa/${id}`,
        payload,
      )
    : await api.post<{ data?: LaporanPa } | LaporanPa>('/laporan-pa', payload);

  return unwrapResource(response.data);
}

export async function deleteLaporanPa(id: number) {
  await api.delete(`/laporan-pa/${id}`);
}

export async function restoreLaporanPa(id: number) {
  const response = await api.post<{ data?: LaporanPa } | LaporanPa>(
    `/laporan-pa/${id}/restore`,
  );

  return unwrapResource(response.data);
}

export async function fetchPemuridanReports(
  params: Record<string, unknown> = {},
) {
  const response = await api.get<{ data?: PemuridanReports } | PemuridanReports>(
    '/pemuridan/reports',
    { params },
  );

  return unwrapResource(response.data);
}

export async function fetchReport(
  endpoint: string,
  params: Record<string, unknown> = {},
) {
  const response = await api.get<{ data: Array<Record<string, unknown>>; meta?: unknown }>(
    endpoint,
    { params },
  );

  return response.data;
}
