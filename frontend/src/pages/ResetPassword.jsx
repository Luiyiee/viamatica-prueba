import { useState } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { restablecerContrasena } from '../api/password'

export default function ResetPassword() {
  const navigate = useNavigate()
  const [params] = useSearchParams()
  const token = params.get('token') || ''
  const email = params.get('email') || ''

  const [password, setPassword] = useState('')
  const [confirmar, setConfirmar] = useState('')
  const [cargando, setCargando] = useState(false)
  const [error, setError] = useState('')
  const [listo, setListo] = useState(false)

  // Enlace abierto sin token (p. ej. a mano): no tiene sentido mostrar el formulario.
  if (!token || !email) {
    return (
      <main className="login-contenedor">
        <div className="login-tarjeta">
          <h1 className="login-titulo">Enlace inválido</h1>
          <p className="login-sub">
            El enlace de recuperación está incompleto o expiró. Solicita uno nuevo.
          </p>
          <Link to="/forgot-password" className="btn btn-primario" style={{ textAlign: 'center' }}>
            Pedir nuevo enlace
          </Link>
        </div>
      </main>
    )
  }

  async function enviar(e) {
    e.preventDefault()
    setError('')

    if (password !== confirmar) {
      setError('Las contraseñas no coinciden.')
      return
    }

    setCargando(true)
    try {
      await restablecerContrasena({ token, email, password })
      setListo(true)
      setTimeout(() => navigate('/login'), 2000)
    } catch (err) {
      // 422: enlace invalido/expirado o contrasena que no cumple las reglas.
      const errs = err.response?.data?.errors
      setError(
        errs?.password?.[0] ||
        err.response?.data?.message ||
        'No se pudo actualizar la contraseña.'
      )
    } finally {
      setCargando(false)
    }
  }

  if (listo) {
    return (
      <main className="login-contenedor">
        <div className="login-tarjeta">
          <h1 className="login-titulo">¡Listo!</h1>
          <div className="alerta alerta-info" role="status">
            Contraseña actualizada. Redirigiendo al inicio de sesión…
          </div>
        </div>
      </main>
    )
  }

  return (
    <main className="login-contenedor">
      <form className="login-tarjeta" onSubmit={enviar} noValidate>
        <h1 className="login-titulo">Nueva contraseña</h1>
        <p className="login-sub">Para <strong>{email}</strong></p>

        {error && <div className="alerta alerta-error" role="alert">{error}</div>}

        <label className="campo">
          <span>Nueva contraseña</span>
          <input
            name="password"
            type="password"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            autoComplete="new-password"
            autoFocus
          />
        </label>

        <label className="campo">
          <span>Repetir contraseña</span>
          <input
            name="confirmar"
            type="password"
            value={confirmar}
            onChange={(e) => setConfirmar(e.target.value)}
            autoComplete="new-password"
          />
        </label>

        <small className="login-pie" style={{ textAlign: 'left', margin: 0 }}>
          Mínimo 8 caracteres, una mayúscula, un signo y sin espacios.
        </small>

        <button className="btn btn-primario" type="submit" disabled={cargando}>
          {cargando ? 'Guardando…' : 'Cambiar contraseña'}
        </button>

        <p className="login-pie">
          <Link to="/login" className="enlace-pendiente">Volver a iniciar sesión</Link>
        </p>
      </form>
    </main>
  )
}
