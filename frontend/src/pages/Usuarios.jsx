import { useCallback, useEffect, useState } from 'react'
import {
  listarUsuarios, crearUsuario, actualizarUsuario, eliminarUsuario, desbloquearUsuario,
} from '../api/usuarios'
import { useAuth } from '../auth/AuthContext'
import { useToast } from '../components/Toast'
import Modal from '../components/Modal'
import ConfirmModal from '../components/ConfirmModal'
import UsuarioForm from '../components/UsuarioForm'

export default function Usuarios() {
  const { user } = useAuth()
  const toast = useToast()
  const [confirmar, setConfirmar] = useState(null) // usuario pendiente de eliminar
  const [lista, setLista] = useState([])
  const [meta, setMeta] = useState(null)
  const [buscar, setBuscar] = useState('')
  const [status, setStatus] = useState('')
  const [page, setPage] = useState(1)
  const [cargando, setCargando] = useState(true)
  const [error, setError] = useState('')
  const [modal, setModal] = useState(null)
  const [guardando, setGuardando] = useState(false)
  const [erroresForm, setErroresForm] = useState({})

  const cargar = useCallback(async () => {
    setCargando(true); setError('')
    try {
      const r = await listarUsuarios({ buscar, status, page, per_page: 10 })
      setLista(r.data); setMeta(r.meta)
    } catch {
      setError('No se pudieron cargar los usuarios.')
    } finally {
      setCargando(false)
    }
  }, [buscar, status, page])

  useEffect(() => { cargar() }, [cargar])

  function abrirCrear() { setErroresForm({}); setModal({ modo: 'crear', usuario: null }) }
  function abrirEditar(u) { setErroresForm({}); setModal({ modo: 'editar', usuario: u }) }

  async function guardar(datos) {
    setGuardando(true); setErroresForm({})
    try {
      if (modal.modo === 'crear') await crearUsuario(datos)
      else await actualizarUsuario(modal.usuario.id, datos)
      toast.exito(modal.modo === 'crear' ? 'Usuario creado.' : 'Cambios guardados.')
      setModal(null); cargar()
    } catch (e) {
      if (e.response?.status === 422) setErroresForm(e.response.data.errors || {})
      else setErroresForm({ general: ['No se pudo guardar.'] })
    } finally {
      setGuardando(false)
    }
  }

  async function confirmarBorrado() {
    const u = confirmar
    setConfirmar(null)
    try {
      await eliminarUsuario(u.id)
      toast.exito(`${u.username} eliminado.`)
      cargar()
    } catch {
      toast.error('No se pudo eliminar.')
    }
  }

  async function desbloquear(u) {
    try {
      await desbloquearUsuario(u.id)
      toast.exito(`${u.username} desbloqueado.`)
      cargar()
    } catch {
      toast.error('No se pudo desbloquear.')
    }
  }

  const esAdmin = (u) => u.roles?.includes('Administrador')

  return (
    <section>
      <div className="cabecera-pagina">
        <h2>Usuarios</h2>
        <button className="btn btn-primario" onClick={abrirCrear}>+ Nuevo usuario</button>
      </div>

      <div className="filtros">
        <input
          type="search"
          placeholder="Buscar por nombre, usuario o correo…"
          value={buscar}
          onChange={(e) => { setPage(1); setBuscar(e.target.value) }}
          aria-label="Buscar usuarios"
        />
        <select value={status} onChange={(e) => { setPage(1); setStatus(e.target.value) }} aria-label="Filtrar por estado">
          <option value="">Activos (todos)</option>
          <option value="activo">Activo</option>
          <option value="inactivo">Inactivo</option>
          <option value="bloqueado">Bloqueado</option>
          <option value="eliminado">Eliminado (historial)</option>
        </select>
      </div>

      {error && <div className="alerta alerta-error">{error}</div>}

      {cargando ? (
        <p className="vacio">Cargando…</p>
      ) : lista.length === 0 ? (
        <p className="vacio">No hay usuarios que coincidan.</p>
      ) : (
        <div className="tabla-wrap">
          <table className="tabla">
            <thead>
              <tr>
                <th>Usuario</th><th>Nombre</th><th>Correo</th><th>Roles</th><th>Estado</th><th>Acciones</th>
              </tr>
            </thead>
            <tbody>
              {lista.map((u) => (
                <tr key={u.id}>
                  <td>{u.username}</td>
                  <td>{u.persona?.nombres} {u.persona?.apellidos}</td>
                  <td>{u.email}</td>
                  <td>{u.roles?.join(', ')}</td>
                  <td><span className={`badge badge-${u.status}`}>{u.status}</span></td>
                  <td className="acciones">
                    {esAdmin(u) || u.status === 'eliminado' ? (
                      <span className="vacio">—</span>
                    ) : (
                      <>
                        <button className="btn-link" onClick={() => abrirEditar(u)}>Editar</button>
                        {u.status === 'bloqueado' && (
                          <button className="btn-link" onClick={() => desbloquear(u)}>Desbloquear</button>
                        )}
                        {u.id !== user.id && (
                          <button className="btn-link peligro" onClick={() => setConfirmar(u)}>Eliminar</button>
                        )}
                      </>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {meta && meta.last_page > 1 && (
        <div className="paginacion">
          <button className="btn btn-secundario" disabled={page <= 1} onClick={() => setPage(page - 1)}>
            Anterior
          </button>
          <span>Página {meta.current_page} de {meta.last_page}</span>
          <button className="btn btn-secundario" disabled={page >= meta.last_page} onClick={() => setPage(page + 1)}>
            Siguiente
          </button>
        </div>
      )}

      {modal && (
        <Modal
          titulo={modal.modo === 'crear' ? 'Nuevo usuario' : 'Editar usuario'}
          onClose={() => setModal(null)}
        >
          <UsuarioForm
            usuario={modal.usuario}
            esEdicion={modal.modo === 'editar'}
            onGuardar={guardar}
            onCancelar={() => setModal(null)}
            guardando={guardando}
            errores={erroresForm}
          />
        </Modal>
      )}

      {confirmar && (
        <ConfirmModal
          titulo="Eliminar usuario"
          mensaje={`¿Eliminar a ${confirmar.username}? Se marcará como "eliminado" y se conservará el historial.`}
          textoConfirmar="Eliminar"
          peligro
          onConfirmar={confirmarBorrado}
          onCancelar={() => setConfirmar(null)}
        />
      )}
    </section>
  )
}
