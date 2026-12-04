import { NavLink, Outlet, useNavigate } from 'react-router-dom'
import { useAuth } from '../auth/AuthContext'

export default function Layout() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()

  async function salir() {
    await logout()
    navigate('/login')
  }

  return (
    <div className="layout">
      <aside className="sidebar">
        <div className="sidebar-marca">Viamática</div>
        <nav className="sidebar-nav" aria-label="Menú principal">
          {user?.menu?.map((op) => (
            <NavLink
              key={op.id}
              to={op.ruta}
              className={({ isActive }) => (isActive ? 'nav-item activo' : 'nav-item')}
            >
              {op.nombre}
            </NavLink>
          ))}
        </nav>
      </aside>

      <div className="contenido">
        <header className="topbar">
          <span className="topbar-usuario">
            {user?.nombres} {user?.apellidos}
            <small> · {user?.roles?.join(', ')}</small>
          </span>
          <button className="btn btn-secundario" onClick={salir}>
            Cerrar sesión
          </button>
        </header>

        <main className="area">
          <Outlet />
        </main>
      </div>
    </div>
  )
}
