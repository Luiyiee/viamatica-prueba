import { Routes, Route, Navigate } from 'react-router-dom'
import Login from './pages/Login'
import ForgotPassword from './pages/ForgotPassword'
import ResetPassword from './pages/ResetPassword'
import Bienvenida from './pages/Bienvenida'
import Perfil from './pages/Perfil'
import Usuarios from './pages/Usuarios'
import Dashboard from './pages/Dashboard'
import CargaMasiva from './pages/CargaMasiva'
import Layout from './components/Layout'
import ProtectedRoute from './components/ProtectedRoute'

export default function App() {
  return (
    <Routes>
      <Route path="/login" element={<Login />} />
      <Route path="/forgot-password" element={<ForgotPassword />} />
      <Route path="/reset-password" element={<ResetPassword />} />

      {/* Rutas privadas dentro del layout con menú */}
      <Route
        element={
          <ProtectedRoute>
            <Layout />
          </ProtectedRoute>
        }
      >
        <Route path="/bienvenida" element={<Bienvenida />} />
        <Route path="/perfil" element={<Perfil />} />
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
              <CargaMasiva />
            </ProtectedRoute>
          }
        />
      </Route>

      <Route path="*" element={<Navigate to="/bienvenida" replace />} />
    </Routes>
  )
}
