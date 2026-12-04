import { useState } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { useAuth } from '../auth/AuthContext'

export default function Login() {
  const { login } = useAuth()
  const navigate = useNavigate()
  const [params] = useSearchParams()

  const [form, setForm] = useState({ login: '', password: '' })
  const [error, setError] = useState('')
  const [cargando, setCargando] = useState(false)

  const expirada = params.get('expired') === '1'

  function cambiar(e) {
    setForm({ ...form, [e.target.name]: e.target.value })
  }

  async function enviar(e) {
    e.preventDefault()
    setError('')

    // Validacion basica en cliente.
    if (!form.login.trim() || !form.password) {
      setError('Ingresa tu usuario/correo y tu contraseña.')
      return
    }

    setCargando(true)
    try {
      await login(form)
      navigate('/bienvenida')
    } catch (err) {
      setError(err.response?.data?.message || 'No se pudo iniciar sesión.')
    } finally {
      setCargando(false)
    }
  }

  return (
    <main className="login-contenedor">
      <form className="login-tarjeta" onSubmit={enviar} noValidate>
        <h1 className="login-titulo">Iniciar sesión</h1>
        <p className="login-sub">Sistema de administración de usuarios</p>

        {expirada && (
          <div className="alerta alerta-info" role="status">
            Tu sesión expiró. Inicia sesión de nuevo.
          </div>
        )}
        {error && (
          <div className="alerta alerta-error" role="alert">
            {error}
          </div>
        )}

        <label className="campo">
          <span>Usuario o correo</span>
          <input
            name="login"
            type="text"
            value={form.login}
            onChange={cambiar}
            autoComplete="username"
            autoFocus
          />
        </label>

        <label className="campo">
          <span>Contraseña</span>
          <input
            name="password"
            type="password"
            value={form.password}
            onChange={cambiar}
            autoComplete="current-password"
          />
        </label>

        <button className="btn btn-primario" type="submit" disabled={cargando}>
          {cargando ? 'Ingresando…' : 'Ingresar'}
        </button>

        <p className="login-pie">
          ¿Olvidaste tu contraseña? <Link to="/forgot-password" className="enlace-pendiente">Recuperar</Link>
        </p>
      </form>
    </main>
  )
}
