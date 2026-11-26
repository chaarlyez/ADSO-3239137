import { useState } from 'react';
import { api } from '../api.js';
import { Alert, Empty, Card } from '../components/ui.jsx';

// HU-10 · Reporte de más solicitados (solo admin). Rango obligatorio; una fila por equipo,
// con las veces prestado de mayor a menor, leída de los valores congelados (CA-10.4).
export default function ReportPage() {
  const today = new Date().toISOString().slice(0, 10);
  const monthAgo = new Date(Date.now() - 30 * 86400000).toISOString().slice(0, 10);
  const [from, setFrom] = useState(monthAgo);
  const [to, setTo] = useState(today);
  const [result, setResult] = useState(null);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  const onRun = async (e) => {
    e.preventDefault();
    setError('');
    setBusy(true);
    try {
      const res = await api.mostRequested({
        from: from + 'T00:00:00Z',
        to: to + 'T23:59:59Z',
      });
      setResult(res);
    } catch (err) {
      setResult(null);
      setError(err.message);
    } finally {
      setBusy(false);
    }
  };

  const max = result && result.data.length ? Math.max(...result.data.map((r) => r.times)) : 0;

  return (
    <div className="page">
      <div className="page-head">
        <h1>Equipos más solicitados</h1>
      </div>

      <Alert kind="error" onClose={() => setError('')}>{error}</Alert>

      <Card title="Rango del reporte">
        <form className="toolbar" onSubmit={onRun}>
          <label className="field-inline">
            <span>Desde</span>
            <input type="date" value={from} onChange={(e) => setFrom(e.target.value)} required />
          </label>
          <label className="field-inline">
            <span>Hasta</span>
            <input type="date" value={to} onChange={(e) => setTo(e.target.value)} required />
          </label>
          <button className="btn btn-primary" type="submit" disabled={busy}>
            {busy ? 'Generando…' : 'Generar'}
          </button>
        </form>
      </Card>

      {result && (
        <Card title="Resultado">
          {result.data.length === 0 ? (
            <Empty>No hubo préstamos en ese rango.</Empty>
          ) : (
            <table className="table">
              <thead>
                <tr>
                  <th>Equipo</th>
                  <th>Categoría</th>
                  <th className="num">Veces</th>
                  <th className="bar-col">Frecuencia</th>
                </tr>
              </thead>
              <tbody>
                {result.data.map((r) => (
                  <tr key={r.equipmentId}>
                    <td>{r.equipmentName}</td>
                    <td>{r.categoryName}</td>
                    <td className="num"><strong>{r.times}</strong></td>
                    <td className="bar-col">
                      <div className="bar" style={{ width: max ? (r.times / max) * 100 + '%' : '0%' }} />
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          )}
        </Card>
      )}
    </div>
  );
}
