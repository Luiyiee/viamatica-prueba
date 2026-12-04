import api, { csrf } from './axios'

// Pide el enlace de recuperacion. El backend responde SIEMPRE lo mismo
// (no revela si el correo existe), asi que solo devolvemos su mensaje.
export async function solicitarRecuperacion(email) {
  await csrf()
  const r = await api.post('/api/forgot-password', { email })
  return r.data
}

// Cambia la contrasena con el token que llego en el enlace del correo.
export async function restablecerContrasena({ token, email, password }) {
  await csrf()
  const r = await api.post('/api/reset-password', { token, email, password })
  return r.data
}
