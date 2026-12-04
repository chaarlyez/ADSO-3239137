import { NavLink, Outlet, useNavigate } from 'react-router-dom';
import { useAuth } from '../auth.jsx';

// Shell of the authenticated app: a bar with role-based navigation and sign-out. The content of
// each page enters through <Outlet/>. The report only appears for admin (the server enforces 403 anyway).
export default function Layout() {
  const { role, isAdmin, logout } = useAuth();
  const navigate = useNavigate();

  const onLogout = () => {
    logout();
    navigate('/login', { replace: true });
  };

  return (
    <div className="app-shell">
      <header className="topbar">
        <div className="brand">
          <span className="brand-mark">AV</span>
          <span className="brand-text">Equipos audiovisuales</span>
        </div>
        <nav className="nav">
          <NavLink to="/catalogo">Catálogo</NavLink>
          <NavLink to="/docentes">Docentes</NavLink>
          <NavLink to="/prestamos">Préstamos</NavLink>
          <NavLink to="/vencidos">Vencidos</NavLink>
          {isAdmin && <NavLink to="/reporte">Reporte</NavLink>}
        </nav>
        <div className="session">
          <span className="role-badge" data-role={role}>{role === 'admin' ? 'Administrador' : 'Auxiliar'}</span>
          <button className="btn btn-ghost" onClick={onLogout}>Salir</button>
        </div>
      </header>
      <main className="content">
        <Outlet />
      </main>
    </div>
  );
}
