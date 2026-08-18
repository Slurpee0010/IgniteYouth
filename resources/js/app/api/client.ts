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
