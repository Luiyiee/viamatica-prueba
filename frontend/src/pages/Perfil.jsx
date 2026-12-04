import { useState } from 'react'
import { actualizarUsuario } from '../api/usuarios'
import { useAuth } from '../auth/AuthContext'
import { formatearFechaHora } from '../utils/fecha'

export default function Perfil() {
  const { user, refrescar } = useAuth()

  const [form, setForm] = useState({
    nombres: user?.nombres || '',
    apellidos: user?.apellidos || '',
    fecha_nacimiento: user?.fecha_nacimiento || '',
    username: user?.username || '',
    password: '',
  })
  const [guardando, setGuardando] = useState(false)
  const [errores, setErrores] = useState({})
  const [ok, setOk] = useState(false)

  function cambiar(e) {
    setForm({ ...form, [e.target.name]: e.target.value })
    setOk(false)
  }

  const err = (campo) => errores?.[campo]?.[0]

  async function guardar(e) {
    e.preventDefault()
    setGuardando(true); setErrores({}); setOk(false)

    const datos = {
      nombres: form.nombres,
      apellidos: form.apellidos,
      fecha_nacimiento: form.fecha_nacimiento,
      username: form.username,
    }
    if (form.password) datos.password = form.password // solo si quiere cambiarla

    try {
      await actualizarUsuario(user.id, datos)
      await refrescar()                 // actualiza el nombre en la barra lateral, etc.
      setForm({ ...form, password: '' })
      setOk(true)
    } catch (e) {
      if (e.response?.status === 422) setErrores(e.response.data.errors || {})
      else setErrores({ general: ['No se pudo guardar.'] })
    } finally {
      setGuardando(false)
    }
  }

  return (
    <section>
      <div className="cabecera-pagina"><h2>Mi Perfil</h2></div>

      {/* Datos no editables */}
      <div className="tarjeta">
        <h2>Cuenta</h2>
        <ul className="lista-datos">
          <li><strong>Identificación:</strong> {user?.identificacion || '—'}</li>
          <li><strong>Correo:</strong> {user?.email}</li>
          <li><strong>Roles:</strong> {user?.roles?.join(', ')}</li>
          <li><strong>Última sesión:</strong> {formatearFechaHora(user?.last_login_at)}</li>
        </ul>
      </div>

      {/* Datos editables por el propio usuario */}
      <div className="tarjeta">
        <h2>Editar mis datos</h2>

        {ok && <div className="alerta alerta-info">Datos actualizados correctamente.</div>}
        {errores?.general && <div className="alerta alerta-error">{errores.general[0]}</div>}

        <form onSubmit={guardar} noValidate>
          <div className="form-grid">
            <Campo label="Nombres" name="nombres" value={form.nombres} onChange={cambiar} error={err('nombres')} />
            <Campo label="Apellidos" name="apellidos" value={form.apellidos} onChange={cambiar} error={err('apellidos')} />
            <Campo label="Fecha de nacimiento" name="fecha_nacimiento" type="date" value={form.fecha_nacimiento} onChange={cambiar} error={err('fecha_nacimiento')} />
            <Campo label="Usuario" name="username" value={form.username} onChange={cambiar} error={err('username')} />
            <Campo label="Nueva contraseña (opcional)" name="password" type="password" value={form.password} onChange={cambiar} error={err('password')} />
          </div>

          <div className="form-acciones">
            <button type="submit" className="btn btn-primario" disabled={guardando}>
              {guardando ? 'Guardando…' : 'Guardar cambios'}
            </button>
          </div>
        </form>
      </div>
    </section>
  )
}

function Campo({ label, error, ...props }) {
  return (
    <label className="campo">
      <span>{label}</span>
      <input {...props} />
      {error && <small className="error-campo">{error}</small>}
    </label>
  )
}
