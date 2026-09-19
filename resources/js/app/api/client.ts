import axios from 'axios';
import '../../bootstrap';

export const authStorageKey = 'igniteyouth.auth.token';

export const api = axios.create({
  baseURL: '/api',
  headers: {
    Accept: 'application/json',
  },
});

export function setAuthToken(token?: string | null) {
  if (token) {
    api.defaults.headers.common.Authorization = `Bearer ${token}`;
    window.localStorage.setItem(authStorageKey, token);
    return;
  }

  delete api.defaults.headers.common.Authorization;
  window.localStorage.removeItem(authStorageKey);
}

const storedToken = window.localStorage.getItem(authStorageKey);

if (storedToken) {
  setAuthToken(storedToken);
}

export function getErrorMessage(error: unknown): string {
  if (axios.isAxiosError(error)) {
    if (!error.response) return 'Koneksi terputus. Periksa jaringan lalu coba lagi.';
    const messages: Record<number, string> = { 401: 'Sesi berakhir. Silakan masuk kembali.', 403: 'Anda tidak memiliki akses untuk tindakan ini.', 404: 'Data tidak ditemukan atau berada di luar wilayah Anda.', 429: 'Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.', 500: 'Terjadi kesalahan server. Silakan coba lagi.' };
    const supplied = (error.response.data as { message?: string })?.message;
    if (messages[error.response.status] && (!supplied || /^[A-Z][A-Za-z ]+\.$/.test(supplied))) return messages[error.response.status];
    return (
      (error.response?.data as { message?: string } | undefined)?.message ??
      error.message
    );
  }

  return 'Terjadi kesalahan. Silakan coba lagi.';
}

export function getValidationErrors(
  error: unknown,
): Record<string, string[]> {
  if (!axios.isAxiosError(error)) {
    return {};
  }

  return (
    (error.response?.data as { errors?: Record<string, string[]> } | undefined)
      ?.errors ?? {}
  );
}
