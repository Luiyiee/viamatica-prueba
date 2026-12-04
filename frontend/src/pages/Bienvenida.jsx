import { useAuth } from '../auth/AuthContext'
import { formatearFechaHora } from '../utils/fecha'

export default function Bienvenida() {
  const { user } = useAuth()

  return (
    <section className="tarjeta">
      <h2>Bienvenido, {user?.nombres || user?.username}</h2>
      <ul className="lista-datos">
        <li><strong>Usuario:</strong> {user?.username}</li>
        <li><strong>Correo:</strong> {user?.email}</li>
        <li><strong>Roles:</strong> {user?.roles?.join(', ')}</li>
        <li><strong>Última sesión:</strong> {formatearFechaHora(user?.last_login_at)}</li>
      </ul>
    </section>
  )
}
