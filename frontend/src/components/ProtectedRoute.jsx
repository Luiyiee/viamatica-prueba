import { Navigate } from 'react-router-dom'
import { useAuth } from '../auth/AuthContext'

// Protege rutas: si no hay sesion, redirige al login.
export default function ProtectedRoute({ children, soloAdmin = false }) {
  const { user, cargando } = useAuth()

  if (cargando) {
    return <div className="centro-pantalla">Cargando…</div>
  }
  if (!user) {
    return <Navigate to="/login" replace />
  }
  if (soloAdmin && !user.roles?.includes('Administrador')) {
    return <Navigate to="/bienvenida" replace />
  }
  return children
}
