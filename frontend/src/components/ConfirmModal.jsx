import Modal from './Modal'

// Diálogo de confirmación reutilizable (reemplaza window.confirm), montado sobre Modal.
export default function ConfirmModal({
  titulo = 'Confirmar',
  mensaje,
  textoConfirmar = 'Confirmar',
  peligro = false,
  onConfirmar,
  onCancelar,
}) {
  return (
    <Modal titulo={titulo} onClose={onCancelar}>
      <p style={{ marginTop: 0 }}>{mensaje}</p>
      <div className="form-acciones">
        <button className="btn btn-secundario" onClick={onCancelar}>Cancelar</button>
        <button
          className={`btn ${peligro ? 'btn-peligro' : 'btn-primario'}`}
          onClick={onConfirmar}
        >
          {textoConfirmar}
        </button>
      </div>
    </Modal>
  )
}
