import axios from 'axios'

// Cliente HTTP configurado para la autenticacion por cookie (Sanctum SPA).
const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://localhost:8000',
  withCredentials: true,  // envia/recibe la cookie de sesion HttpOnly
  withXSRFToken: true,    // adjunta el header X-XSRF-TOKEN (proteccion CSRF)
  headers: { Accept: 'application/json' },
})

// Antes de cualquier login/escritura hay que pedir la cookie CSRF.
export async function csrf() {
  await api.get('/sanctum/csrf-cookie')
}

// Manejo global de sesion expirada/no autenticada (requisito).
api.interceptors.response.use(
  (resp) => resp,
  (error) => {
    const status = error.response?.status
    if ((status === 401 || status === 419) && !window.location.pathname.startsWith('/login')) {
      window.location.href = '/login?expired=1'
    }
    return Promise.reject(error)
  }
)

export default api
