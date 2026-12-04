import { useEffect, useState, useCallback } from 'react';
import { api } from '../api.js';
import { Alert, Empty, Card } from '../components/ui.jsx';

// HU-09 · Overdue: unreturned lines whose term has already passed, most days late first.
export default function OverduePage() {
  const [rows, setRows] = useState([]);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const res = await api.overdue();
      setRows(res.data || []);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  return (
    <div className="page">
      <div className="page-head">
        <h1>Equipos vencidos</h1>
        <button className="btn" onClick={load}>Actualizar</button>
      </div>

      <Alert kind="error" onClose={() => setError('')}>{error}</Alert>

      <Card>
        {loading ? (
          <Empty>Cargando…</Empty>
        ) : rows.length === 0 ? (
          <Empty>No hay equipos vencidos. ✓</Empty>
        ) : (
          <table className="table">
            <thead>
              <tr>
                <th>Equipo</th>
                <th>Referencia</th>
                <th>Docente</th>
                <th>Documento</th>
                <th>Vencía</th>
                <th className="num">Días de retraso</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((r) => (
                <tr key={r.lineId}>
                  <td>{r.equipmentName}</td>
                  <td><code>{r.equipmentReference}</code></td>
                  <td>{r.teacherName}</td>
                  <td><code>{r.teacherDocument}</code></td>
                  <td>{formatDate(r.dueAt)}</td>
                  <td className="num">
                    <span className="pill pill-danger">{r.daysLate}</span>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </Card>
    </div>
  );
}

function formatDate(iso) {
  if (!iso) return '—';
  try {
    return new Date(iso).toLocaleString('es-CO', { dateStyle: 'medium', timeStyle: 'short' });
  } catch {
    return iso;
  }
}
