import React, { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { api, clearToken, hasToken, saveToken } from './api/client';

type AuthState = { authenticated: boolean; ready: boolean; role: string | null; login: (email: string, password: string, deviceName: string) => Promise<void>; logout: () => Promise<void> };
const AuthContext = createContext<AuthState | null>(null);

export function AuthProvider({ children }: React.PropsWithChildren) {
  const [authenticated, setAuthenticated] = useState(false);
  const [ready, setReady] = useState(false);
  const [role, setRole] = useState<string | null>(null);

  useEffect(() => {
    hasToken().then(async (stored) => {
      if (!stored) return;
      const { data } = await api.GET('/v1/auth/me');
      setAuthenticated(Boolean(data));
      if (data && 'role' in data.data) setRole(String(data.data.role));
      if (!data) await clearToken();
    }).catch(async () => { await clearToken(); }).finally(() => setReady(true));
  }, []);

  const login = useCallback(async (email: string, password: string, deviceName: string) => {
    const { data, error } = await api.POST('/v1/auth/login', { body: { email, password, device_name: deviceName } });
    if (error) throw new Error(error.message ?? 'Login gagal.');
    await saveToken(data.data.token);
    setRole(data.data.user.role);
    setAuthenticated(true);
  }, []);

  const logout = useCallback(async () => {
    try { await api.POST('/v1/auth/logout'); } finally { await clearToken(); setAuthenticated(false); setRole(null); }
  }, []);

  return <AuthContext.Provider value={{ authenticated, ready, role, login, logout }}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthState {
  const value = useContext(AuthContext);
  if (!value) throw new Error('AuthProvider is missing.');
  return value;
}
