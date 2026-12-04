import { useEffect, useState, useCallback } from 'react';
import { api, CATEGORIES, categoryName } from '../api.js';
import { useAuth } from '../auth.jsx';
import { Alert, Pagination, Empty, Card } from '../components/ui.jsx';

const SIZE = 10;

// HU-04 search/view equipment · HU-03 (admin) create, adjust total and retire.
export default function CatalogPage() {
  const { isAdmin } = useAuth();
  const [q, setQ] = useState('');
  const [categoryId, setCategoryId] = useState('');
  const [page, setPage] = useState(1);
  const [result, setResult] = useState({ data: [], page: 1, size: SIZE, total: 0 });
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const [loading, setLoading] = useState(false);
  const [showForm, setShowForm] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const res = await api.listEquipment({ q, categoryId, page, size: SIZE });
      setResult(res);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, [q, categoryId, page]);

  useEffect(() => {
    load();
  }, [load]);

  const onSearch = (e) => {
    e.preventDefault();
    setPage(1);
    load();
  };

  const onDelete = async (eq) => {
    if (!window.confirm(`¿Dar de baja «${eq.name}»? Dejará de aparecer en el catálogo.`)) return;
    setError('');
    setNotice('');
    try {
      await api.deleteEquipment(eq.id);
      setNotice(`«${eq.name}» dado de baja.`);
      load();
    } catch (err) {
      setError(err.message);
    }
  };

  const onAdjust = async (eq) => {
    const raw = window.prompt(`Nuevo total de unidades para «${eq.name}» (actual ${eq.totalUnits}):`, String(eq.totalUnits));
    if (raw === null) return;
    const totalUnits = Number(raw);
    if (!Number.isInteger(totalUnits) || totalUnits < 1) {
      setError('El total debe ser un entero de 1 o más.');
      return;
    }
    setError('');
    setNotice('');
    try {
      await api.updateEquipment(eq.id, { totalUnits });
      setNotice(`Total de «${eq.name}» actualizado a ${totalUnits}.`);
      load();
    } catch (err) {
      setError(err.message);
    }
  };

  return (
    <div className="page">
      <div className="page-head">
        <h1>Catálogo de equipos</h1>
        {isAdmin && (
          <button className="btn btn-primary" onClick={() => setShowForm((v) => !v)}>
            {showForm ? 'Cerrar' : '+ Nuevo equipo'}
          </button>
        )}
      </div>

      <Alert kind="error" onClose={() => setError('')}>{error}</Alert>
      <Alert kind="success" onClose={() => setNotice('')}>{notice}</Alert>

      {isAdmin && showForm && (
        <NewEquipmentForm
          onCreated={(name) => {
            setShowForm(false);
            setNotice(`Equipo «${name}» creado.`);
            setPage(1);
            load();
          }}
          onError={setError}
        />
      )}

      <Card
        title="Buscar"
        actions={
          <form className="toolbar" onSubmit={onSearch}>
            <input
              type="search"
              placeholder="Nombre o referencia…"
              value={q}
              onChange={(e) => setQ(e.target.value)}
            />
            <select value={categoryId} onChange={(e) => setCategoryId(e.target.value)}>
              <option value="">Todas las categorías</option>
              {CATEGORIES.map((c) => (
                <option key={c.id} value={c.id}>{c.name}</option>
              ))}
            </select>
            <button className="btn" type="submit">Buscar</button>
          </form>
        }
      >
        {loading ? (
          <Empty>Cargando…</Empty>
        ) : result.data.length === 0 ? (
          <Empty>No hay equipos que coincidan.</Empty>
        ) : (
          <table className="table">
            <thead>
              <tr>
                <th>Nombre</th>
                <th>Referencia</th>
                <th>Categoría</th>
                <th className="num">Disponibles</th>
                <th className="num">Total</th>
                {isAdmin && <th>Acciones</th>}
              </tr>
            </thead>
            <tbody>
              {result.data.map((eq) => (
                <tr key={eq.id}>
                  <td>{eq.name}</td>
                  <td><code>{eq.reference}</code></td>
                  <td>{categoryName(eq.categoryId)}</td>
                  <td className="num">
                    <span className={'pill ' + (eq.availableUnits === 0 ? 'pill-danger' : 'pill-ok')}>
                      {eq.availableUnits}
                    </span>
                  </td>
                  <td className="num">{eq.totalUnits}</td>
                  {isAdmin && (
                    <td className="row-actions">
                      <button className="btn btn-sm" onClick={() => onAdjust(eq)}>Ajustar</button>
                      <button className="btn btn-sm btn-danger" onClick={() => onDelete(eq)}>Baja</button>
                    </td>
                  )}
                </tr>
              ))}
            </tbody>
          </table>
        )}
        <Pagination page={result.page} size={result.size} total={result.total} onPage={setPage} />
      </Card>
    </div>
  );
}

function NewEquipmentForm({ onCreated, onError }) {
  const [name, setName] = useState('');
  const [reference, setReference] = useState('');
  const [categoryId, setCategoryId] = useState(1);
  const [totalUnits, setTotalUnits] = useState(1);
  const [busy, setBusy] = useState(false);

  const onSubmit = async (e) => {
    e.preventDefault();
    setBusy(true);
    onError('');
    try {
      await api.createEquipment({
        name: name.trim(),
        reference: reference.trim(),
        categoryId: Number(categoryId),
        totalUnits: Number(totalUnits),
      });
      onCreated(name.trim());
    } catch (err) {
      onError(err.message);
    } finally {
      setBusy(false);
    }
  };

  return (
    <Card title="Nuevo equipo">
      <form className="form-grid" onSubmit={onSubmit}>
        <label className="field">
          <span>Nombre</span>
          <input value={name} onChange={(e) => setName(e.target.value)} required />
        </label>
        <label className="field">
          <span>Referencia</span>
          <input value={reference} onChange={(e) => setReference(e.target.value)} required placeholder="cam-a7-03" />
        </label>
        <label className="field">
          <span>Categoría</span>
          <select value={categoryId} onChange={(e) => setCategoryId(e.target.value)}>
            {CATEGORIES.map((c) => (
              <option key={c.id} value={c.id}>{c.name}</option>
            ))}
          </select>
        </label>
        <label className="field">
          <span>Unidades</span>
          <input type="number" min="1" value={totalUnits} onChange={(e) => setTotalUnits(e.target.value)} required />
        </label>
        <div className="form-actions">
          <button className="btn btn-primary" type="submit" disabled={busy}>
            {busy ? 'Guardando…' : 'Crear equipo'}
          </button>
        </div>
      </form>
    </Card>
  );
}
