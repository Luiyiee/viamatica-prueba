import api, { csrf } from './axios'

// Listado con paginacion/filtros/orden. Devuelve { data, links, meta }.
export async function listarUsuarios(params) {
  const r = await api.get('/api/usuarios', { params })
  return r.data
}

export async function crearUsuario(datos) {
  await csrf()
  const r = await api.post('/api/usuarios', datos)
  return r.data.data
}

export async function actualizarUsuario(id, datos) {
  await csrf()
  const r = await api.put(`/api/usuarios/${id}`, datos)
  return r.data.data
}

export async function eliminarUsuario(id) {
  await csrf()
  await api.delete(`/api/usuarios/${id}`)
}

export async function desbloquearUsuario(id) {
  await csrf()
  await api.post(`/api/usuarios/${id}/desbloquear`)
}

export async function listarRoles() {
  const r = await api.get('/api/roles')
  return r.data
}
