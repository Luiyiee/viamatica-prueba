import api from './axios'

// Indicadores del dashboard (calculados en el server via procedimiento almacenado).
// `dias` controla la ventana de los intentos fallidos. Devuelve el objeto indicadores.
export async function obtenerIndicadores(dias = 7) {
  const r = await api.get('/api/dashboard/indicadores', { params: { dias } })
  return r.data.indicadores
}
