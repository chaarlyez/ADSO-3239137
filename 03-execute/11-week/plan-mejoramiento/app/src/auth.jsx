import { createContext, useContext, useState, useCallback } from 'react';
import { api, getToken, getRole, saveSession, clearSession } from './api.js';

// Session context: it holds the token and the role, and exposes login/logout. The role decides
// which admin links and actions are shown (api-contract.md §1; the server validates anyway).

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [token, setToken] = useState(() => getToken());
  const [role, setRole] = useState(() => getRole());

  const login = useCallback(async (username, password) => {
    const session = await api.login(username, password);
    saveSession(session.token, session.role);
    setToken(session.token);
    setRole(session.role);
    return session;
  }, []);

  const logout = useCallback(() => {
    clearSession();
    setToken(null);
    setRole(null);
  }, []);

  const value = { token, role, isAuthenticated: Boolean(token), isAdmin: role === 'admin', login, logout };
  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  const ctx = useContext(AuthContext);
  if (!ctx) throw new Error('useAuth debe usarse dentro de <AuthProvider>.');
  return ctx;
}
