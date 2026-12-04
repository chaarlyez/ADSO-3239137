import { Routes, Route, Navigate } from 'react-router-dom';
import { useAuth } from './auth.jsx';
import Layout from './components/Layout.jsx';
import LoginPage from './pages/LoginPage.jsx';
import CatalogPage from './pages/CatalogPage.jsx';
import TeachersPage from './pages/TeachersPage.jsx';
import LoansPage from './pages/LoansPage.jsx';
import OverduePage from './pages/OverduePage.jsx';
import ReportPage from './pages/ReportPage.jsx';

// Route guard: with no session it sends to the login; `adminOnly` requires the admin role.
function Protected({ children, adminOnly = false }) {
  const { isAuthenticated, isAdmin } = useAuth();
  if (!isAuthenticated) return <Navigate to="/login" replace />;
  if (adminOnly && !isAdmin) return <Navigate to="/catalogo" replace />;
  return children;
}

export default function App() {
  const { isAuthenticated } = useAuth();

  return (
    <Routes>
      <Route path="/login" element={isAuthenticated ? <Navigate to="/catalogo" replace /> : <LoginPage />} />
      <Route
        element={
          <Protected>
            <Layout />
          </Protected>
        }
      >
        <Route path="/catalogo" element={<CatalogPage />} />
        <Route path="/docentes" element={<TeachersPage />} />
        <Route path="/prestamos" element={<LoansPage />} />
        <Route path="/vencidos" element={<OverduePage />} />
        <Route
          path="/reporte"
          element={
            <Protected adminOnly>
              <ReportPage />
            </Protected>
          }
        />
      </Route>
      <Route path="*" element={<Navigate to={isAuthenticated ? '/catalogo' : '/login'} replace />} />
    </Routes>
  );
}
