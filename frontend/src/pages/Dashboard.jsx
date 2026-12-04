import { useCallback, useEffect, useState } from 'react'
import { obtenerIndicadores } from '../api/dashboard'

const n = (v) => Number(v ?? 0)

export default function Dashboard() {
  const [ind, setInd] = useState(null)
  const [dias, setDias] = useState(7)
  const [cargando, setCargando] = useState(true)
  const [error, setError] = useState('')

  const cargar = useCallback(async () => {
    setCargando(true); setError('')
    try {
      setInd(await obtenerIndicadores(dias))
    } catch {
      setError('No se pudieron cargar los indicadores.')
    } finally {
      setCargando(false)
    }
  }, [dias])

  useEffect(() => { cargar() }, [cargar])

  if (cargando) return <p className="vacio">Cargando indicadores…</p>
  if (error) return <div className="alerta alerta-error">{error}</div>
  if (!ind) return null

  const total = n(ind.total_usuarios)
  const estados = [
    { label: 'Activos', valor: n(ind.activos), clase: 'activo' },
    { label: 'Inactivos', valor: n(ind.inactivos), clase: 'inactivo' },
    { label: 'Bloqueados', valor: n(ind.bloqueados), clase: 'bloqueado' },
  ]

  const kpis = [
    { label: 'Usuarios totales', valor: total, hint: 'sin contar eliminados' },
    { label: 'Activos', valor: n(ind.activos) },
    { label: 'Inactivos', valor: n(ind.inactivos) },
    { label: 'Bloqueados', valor: n(ind.bloqueados), alerta: n(ind.bloqueados) > 0 },
    { label: 'Sesiones activas', valor: n(ind.sesiones_activas) },
    { label: `Intentos fallidos (${dias} d)`, valor: n(ind.intentos_fallidos), alerta: n(ind.intentos_fallidos) > 0 },
  ]

  return (
    <section>
      <div className="cabecera-pagina">
        <h2>Dashboard</h2>
        <label className="campo-inline">
          Intentos fallidos:
          <select value={dias} onChange={(e) => setDias(Number(e.target.value))}>
            <option value={7}>Últimos 7 días</option>
            <option value={15}>Últimos 15 días</option>
            <option value={30}>Últimos 30 días</option>
          </select>
        </label>
      </div>

      {/* --- Tarjetas de indicadores --- */}
      <div className="kpi-grid">
        {kpis.map((k) => (
          <div key={k.label} className={`kpi ${k.alerta ? 'kpi-alerta' : ''}`}>
            <span className="kpi-valor">{k.valor}</span>
            <span className="kpi-label">{k.label}</span>
            {k.hint && <span className="kpi-hint">{k.hint}</span>}
          </div>
        ))}
      </div>

      {/* --- Distribución por estado --- */}
      <div className="tarjeta">
        <h2>Distribución por estado</h2>
        {total === 0 ? (
          <p className="vacio">Aún no hay usuarios.</p>
        ) : (
          <ul className="barras">
            {estados.map((e) => {
              const pct = Math.round((e.valor / total) * 100)
              return (
                <li key={e.label} className="barra-fila">
                  <span className="barra-label">{e.label}</span>
                  <div className="barra-track">
                    <div className={`barra-fill fill-${e.clase}`} style={{ width: `${pct}%` }} />
                  </div>
                  <span className="barra-valor">{e.valor} ({pct}%)</span>
                </li>
              )
            })}
          </ul>
        )}
      </div>
    </section>
  )
}
