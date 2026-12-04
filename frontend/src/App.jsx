import { Routes, Route, Navigate } from 'react-router-dom'
import Login from './pages/Login'
import Bienvenida from './pages/Bienvenida'
import Usuarios from './pages/Usuarios'
import Dashboard from './pages/Dashboard'
import Layout from './components/Layout'
import Placeholder from './components/Placeholder'
import ProtectedRoute from './components/ProtectedRoute'

export default function App() {
  return (
    <Routes>
      <Route path="/login" element={<Login />} />

      {/* Rutas privadas dentro del layout con menú */}
      <Route
        element={
          <ProtectedRoute>
            <Layout />
          </ProtectedRoute>
        }
      >
        <Route path="/bienvenida" element={<Bienvenida />} />
        <Route path="/perfil" element={<Placeholder titulo="Mi Perfil" />} />
        <Route
          path="/usuarios"
          element={
            <ProtectedRoute soloAdmin>
              <Usuarios />
            </ProtectedRoute>
          }
        />
        <Route
          path="/dashboard"
          element={
            <ProtectedRoute soloAdmin>
              <Dashboard />
            </ProtectedRoute>
          }
        />
        <Route
          path="/carga-masiva"
          element={
            <ProtectedRoute soloAdmin>
              <Placeholder titulo="Carga Masiva" />
            </ProtectedRoute>
          }
        />
      </Route>

      <Route path="*" element={<Navigate to="/bienvenida" replace />} />
    </Routes>
  )
}
