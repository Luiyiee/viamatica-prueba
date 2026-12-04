import api, { csrf } from './axios'

// Sube el archivo CSV/XLSX y devuelve el reporte { total, creados, fallidos, errores }.
// No fijamos Content-Type: el navegador pone multipart/form-data con su boundary.
export async function subirCargaMasiva(file) {
  await csrf()
  const form = new FormData()
  form.append('archivo', file)
  const r = await api.post('/api/usuarios/carga-masiva', form)
  return r.data
}
