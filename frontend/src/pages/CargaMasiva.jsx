import { useRef, useState } from 'react'
import { subirCargaMasiva } from '../api/cargaMasiva'

const ENCABEZADO = 'nombres,apellidos,identificacion,fecha_nacimiento,username,password'
const EJEMPLO = 'Juan,Perez,1710034065,1990-05-20,JuanP2026,Clave$2026'

export default function CargaMasiva() {
  const inputRef = useRef(null)
  const [archivo, setArchivo] = useState(null)
  const [subiendo, setSubiendo] = useState(false)
  const [reporte, setReporte] = useState(null)
  const [error, setError] = useState('')

  function descargarPlantilla() {
    const blob = new Blob([`${ENCABEZADO}\n${EJEMPLO}\n`], { type: 'text/csv;charset=utf-8;' })
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = 'plantilla_usuarios.csv'
    a.click()
    URL.revokeObjectURL(url)
  }

  async function subir() {
    if (!archivo) { setError('Selecciona un archivo primero.'); return }
    setSubiendo(true); setError(''); setReporte(null)
    try {
      setReporte(await subirCargaMasiva(archivo))
      setArchivo(null)
      if (inputRef.current) inputRef.current.value = ''
    } catch (e) {
      setError(e.response?.data?.message || 'No se pudo procesar el archivo.')
    } finally {
      setSubiendo(false)
    }
  }

  return (
    <section>
      <div className="cabecera-pagina">
        <h2>Carga masiva de usuarios</h2>
        <button className="btn btn-secundario" onClick={descargarPlantilla}>Descargar plantilla CSV</button>
      </div>

      <div className="tarjeta">
        <p className="vacio" style={{ marginTop: 0 }}>
          Sube un archivo <strong>CSV o XLSX</strong> con las columnas:
          <code> {ENCABEZADO}</code>. La fecha en formato <code>AAAA-MM-DD</code>.
          Cada fila se valida igual que el alta individual; las filas con errores se reportan sin detener el resto.
        </p>

        <div className="carga-controles">
          <input
            ref={inputRef}
            type="file"
            accept=".csv,.xlsx"
            onChange={(e) => setArchivo(e.target.files?.[0] || null)}
          />
          <button className="btn btn-primario" onClick={subir} disabled={subiendo}>
            {subiendo ? 'Procesando…' : 'Subir y procesar'}
          </button>
        </div>

        {error && <div className="alerta alerta-error" style={{ marginTop: '1rem' }}>{error}</div>}
      </div>

      {reporte && (
        <div className="tarjeta">
          <h2>Resultado</h2>
          <div className="kpi-grid">
            <div className="kpi"><span className="kpi-valor">{reporte.total}</span><span className="kpi-label">Filas procesadas</span></div>
            <div className="kpi"><span className="kpi-valor" style={{ color: 'var(--verde)' }}>{reporte.creados}</span><span className="kpi-label">Creados / reactivados</span></div>
            <div className={`kpi ${reporte.fallidos > 0 ? 'kpi-alerta' : ''}`}><span className="kpi-valor">{reporte.fallidos}</span><span className="kpi-label">Con errores</span></div>
          </div>

          {reporte.errores?.length > 0 && (
            <div className="tabla-wrap" style={{ marginTop: '1rem' }}>
              <table className="tabla">
                <thead><tr><th>Fila</th><th>Errores</th></tr></thead>
                <tbody>
                  {reporte.errores.map((e) => (
                    <tr key={e.fila}>
                      <td>{e.fila}</td>
                      <td style={{ whiteSpace: 'normal' }}>{e.errores.join(' · ')}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
      )}
    </section>
  )
}
