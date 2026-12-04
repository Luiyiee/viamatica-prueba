// Convierte una fecha ISO (UTC, como la manda Laravel) a texto local y legible.
// Ej: "2026-12-04T18:04:40.000000Z" -> "4 dic 2026, 13:04" (en hora del navegador).
export function formatearFechaHora(iso) {
  if (!iso) return '—'
  const d = new Date(iso)
  if (isNaN(d)) return iso // por si viniera un valor inesperado
  return d.toLocaleString('es-EC', { dateStyle: 'medium', timeStyle: 'short' })
}
