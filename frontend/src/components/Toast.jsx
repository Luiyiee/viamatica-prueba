import { createContext, useCallback, useContext, useState } from 'react'

const ToastContext = createContext(null)

// Proveedor de notificaciones. Envuelve la app una sola vez (ver main.jsx).
export function ToastProvider({ children }) {
  const [toasts, setToasts] = useState([])

  const quitar = useCallback((id) => {
    setToasts((lista) => lista.filter((t) => t.id !== id))
  }, [])

  const mostrar = useCallback((mensaje, tipo) => {
    const id = Date.now() + Math.random()
    setToasts((lista) => [...lista, { id, mensaje, tipo }])
    setTimeout(() => quitar(id), 3500) // se va solo a los 3.5 s
  }, [quitar])

  // API que consumen las pantallas: toast.exito(...), toast.error(...), toast.info(...)
  const toast = {
    exito: (m) => mostrar(m, 'exito'),
    error: (m) => mostrar(m, 'error'),
    info: (m) => mostrar(m, 'info'),
  }

  return (
    <ToastContext.Provider value={toast}>
      {children}
      <div className="toast-contenedor" aria-live="polite">
        {toasts.map((t) => (
          <div
            key={t.id}
            className={`toast toast-${t.tipo}`}
            role="status"
            onClick={() => quitar(t.id)}
          >
            {t.mensaje}
          </div>
        ))}
      </div>
    </ToastContext.Provider>
  )
}

export function useToast() {
  const ctx = useContext(ToastContext)
  if (!ctx) throw new Error('useToast debe usarse dentro de <ToastProvider>')
  return ctx
}
