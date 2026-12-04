import { createContext, useContext, useEffect, useState } from 'react'
import api, { csrf } from '../api/axios'

const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [cargando, setCargando] = useState(true)

  // Al iniciar, intenta recuperar la sesion si hay una cookie valida.
  useEffect(() => {
    api.get('/api/me')
      .then((r) => setUser(r.data.user))
      .catch(() => setUser(null))
      .finally(() => setCargando(false))
  }, [])

  async function login(credenciales) {
    await csrf() // obtiene la cookie CSRF antes del POST
    const r = await api.post('/api/login', credenciales)
    setUser(r.data.user)
    return r.data.user
  }

  async function logout() {
    try {
      await api.post('/api/logout')
    } finally {
      setUser(null)
    }
  }

  // Recarga el perfil desde el servidor (p. ej. tras editar "Mi Perfil").
  async function refrescar() {
    const r = await api.get('/api/me')
    setUser(r.data.user)
    return r.data.user
  }

  return (
    <AuthContext.Provider value={{ user, cargando, login, logout, setUser, refrescar }}>
      {children}
    </AuthContext.Provider>
  )
}

export function useAuth() {
  const ctx = useContext(AuthContext)
  if (!ctx) throw new Error('useAuth debe usarse dentro de <AuthProvider>')
  return ctx
}
