import { useState } from 'react'
import { Link } from 'react-router-dom'
import { solicitarRecuperacion } from '../api/password'

export default function ForgotPassword() {
  const [email, setEmail] = useState('')
  const [cargando, setCargando] = useState(false)
  const [mensaje, setMensaje] = useState('')
  const [error, setError] = useState('')

  async function enviar(e) {
    e.preventDefault()
    setError(''); setMensaje('')

    if (!email.trim()) {
      setError('Ingresa tu correo.')
      return
    }

    setCargando(true)
    try {
      const r = await solicitarRecuperacion(email)
      // El backend responde generico (no dice si el correo existe).
      setMensaje(r.message || 'Si el correo está registrado, te enviamos un enlace.')
    } catch (err) {
      setError(err.response?.data?.message || 'No se pudo procesar la solicitud.')
    } finally {
      setCargando(false)
    }
  }

  return (
    <main className="login-contenedor">
      <form className="login-tarjeta" onSubmit={enviar} noValidate>
        <h1 className="login-titulo">Recuperar contraseña</h1>
        <p className="login-sub">Te enviaremos un enlace para crear una nueva contraseña.</p>

        {mensaje && <div className="alerta alerta-info" role="status">{mensaje}</div>}
        {error && <div className="alerta alerta-error" role="alert">{error}</div>}

        <label className="campo">
          <span>Correo</span>
          <input
            name="email"
            type="email"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            autoComplete="email"
            autoFocus
          />
        </label>

        <button className="btn btn-primario" type="submit" disabled={cargando}>
          {cargando ? 'Enviando…' : 'Enviar enlace'}
        </button>

        <p className="login-pie">
          <Link to="/login" className="enlace-pendiente">Volver a iniciar sesión</Link>
        </p>
      </form>
    </main>
  )
}
