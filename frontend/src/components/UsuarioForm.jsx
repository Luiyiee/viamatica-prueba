import { useState } from 'react'

const VACIO = {
  nombres: '', apellidos: '', identificacion: '', fecha_nacimiento: '',
  username: '', password: '', status: 'activo',
}

export default function UsuarioForm({ usuario, esEdicion, onGuardar, onCancelar, guardando, errores }) {
  const [form, setForm] = useState(() => {
    if (!usuario) return VACIO
    return {
      nombres: usuario.persona?.nombres || '',
      apellidos: usuario.persona?.apellidos || '',
      identificacion: usuario.persona?.identificacion || '',
      fecha_nacimiento: usuario.persona?.fecha_nacimiento || '',
      username: usuario.username || '',
      password: '',
      status: usuario.status || 'activo',
    }
  })

  function cambiar(e) {
    setForm({ ...form, [e.target.name]: e.target.value })
  }

  function enviar(e) {
    e.preventDefault()
    const datos = { ...form }
    if (esEdicion) {
      delete datos.identificacion          // la identificacion no se edita
      if (!datos.password) delete datos.password // no cambiar la clave si va vacia
    }
    onGuardar(datos)
  }

  const err = (campo) => errores?.[campo]?.[0]

  return (
    <form onSubmit={enviar} className="form" noValidate>
      {errores?.general && <div className="alerta alerta-error">{errores.general[0]}</div>}

      <div className="form-grid">
        <Campo label="Nombres" name="nombres" value={form.nombres} onChange={cambiar} error={err('nombres')} />
        <Campo label="Apellidos" name="apellidos" value={form.apellidos} onChange={cambiar} error={err('apellidos')} />
        <Campo label="Identificación" name="identificacion" value={form.identificacion} onChange={cambiar} error={err('identificacion')} disabled={esEdicion} />
        <Campo label="Fecha de nacimiento" name="fecha_nacimiento" type="date" value={form.fecha_nacimiento} onChange={cambiar} error={err('fecha_nacimiento')} />
        <Campo label="Usuario" name="username" value={form.username} onChange={cambiar} error={err('username')} />
        <Campo label={esEdicion ? 'Nueva contraseña (opcional)' : 'Contraseña'} name="password" type="password" value={form.password} onChange={cambiar} error={err('password')} />

        {esEdicion && (
          <label className="campo">
            <span>Estado</span>
            <select name="status" value={form.status} onChange={cambiar}>
              <option value="activo">Activo</option>
              <option value="inactivo">Inactivo</option>
              <option value="bloqueado">Bloqueado</option>
            </select>
            {err('status') && <small className="error-campo">{err('status')}</small>}
          </label>
        )}
      </div>

      <div className="form-acciones">
        <button type="button" className="btn btn-secundario" onClick={onCancelar}>Cancelar</button>
        <button type="submit" className="btn btn-primario" disabled={guardando}>
          {guardando ? 'Guardando…' : 'Guardar'}
        </button>
      </div>
    </form>
  )
}

function Campo({ label, error, ...props }) {
  return (
    <label className="campo">
      <span>{label}</span>
      <input {...props} />
      {error && <small className="error-campo">{error}</small>}
    </label>
  )
}
