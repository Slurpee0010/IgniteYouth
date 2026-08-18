import {
  createContext,
  PropsWithChildren,
  useContext,
  useEffect,
  useMemo,
  useState,
} from 'react';
import { api, authStorageKey, getErrorMessage, setAuthToken } from '../api/client';
import type { ApiUser } from '../types';

type LoginPayload = {
  email: string;
  password: string;
};

type AuthContextValue = {
  user: ApiUser | null;
  token: string | null;
  isLoading: boolean;
  error: string | null;
  login: (payload: LoginPayload) => Promise<void>;
  logout: () => Promise<void>;
  hasAbility: (ability: string) => boolean;
};

const AuthContext = createContext<AuthContextValue | undefined>(undefined);

export function AuthProvider({ children }: PropsWithChildren) {
  const [user, setUser] = useState<ApiUser | null>(null);
  const [token, setToken] = useState<string | null>(
    window.localStorage.getItem(authStorageKey),
  );
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    const bootstrap = async () => {
      if (!token) {
        setIsLoading(false);
        return;
      }

      try {
        const response = await api.get<{ data?: ApiUser } | ApiUser>('/me');
        setUser((response.data as { data?: ApiUser }).data ?? (response.data as ApiUser));
      } catch {
        setAuthToken(null);
        setToken(null);
        setUser(null);
      } finally {
        setIsLoading(false);
      }
    };

    bootstrap();
  }, [token]);

  const value = useMemo<AuthContextValue>(
    () => ({
      user,
      token,
      isLoading,
      error,
      login: async (payload) => {
        setError(null);
        const response = await api.post<{ token: string; user: { data?: ApiUser } | ApiUser }>(
          '/login',
          payload,
        );
        const authToken = response.data.token;
        const authUser =
          (response.data.user as { data?: ApiUser }).data ??
          (response.data.user as ApiUser);

        setAuthToken(authToken);
        setToken(authToken);
        setUser(authUser);
      },
      logout: async () => {
        try {
          await api.post('/logout');
        } catch (logoutError) {
          console.warn(getErrorMessage(logoutError));
        } finally {
          setAuthToken(null);
          setToken(null);
          setUser(null);
        }
      },
      hasAbility: (ability: string) =>
        user?.abilities?.includes(ability) ?? false,
    }),
    [error, isLoading, token, user],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  const context = useContext(AuthContext);

  if (!context) {
    throw new Error('useAuth harus digunakan di dalam AuthProvider.');
  }

  return context;
}
