import { useEffect, useState, useCallback } from 'react';
import { api } from '../api.js';
import { Alert, Pagination, Empty, Card } from '../components/ui.jsx';

const SIZE = 10;

// HU-05 · Teachers: search and create. There is no teacher deletion (CA-05.3).
export default function TeachersPage() {
  const [q, setQ] = useState('');
  const [page, setPage] = useState(1);
  const [result, setResult] = useState({ data: [], page: 1, size: SIZE, total: 0 });
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const [loading, setLoading] = useState(false);
  const [name, setName] = useState('');
  const [document, setDocument] = useState('');
  const [busy, setBusy] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      setResult(await api.listTeachers({ q, page, size: SIZE }));
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, [q, page]);

  useEffect(() => {
    load();
  }, [load]);

  const onSearch = (e) => {
    e.preventDefault();
    setPage(1);
    load();
  };

  const onCreate = async (e) => {
    e.preventDefault();
    setBusy(true);
    setError('');
    setNotice('');
    try {
      await api.createTeacher({ name: name.trim(), document: document.trim() });
      setNotice(`Docente «${name.trim()}» registrado.`);
      setName('');
      setDocument('');
      setPage(1);
      load();
    } catch (err) {
      setError(err.message);
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="page">
      <div className="page-head">
        <h1>Docentes</h1>
      </div>

      <Alert kind="error" onClose={() => setError('')}>{error}</Alert>
      <Alert kind="success" onClose={() => setNotice('')}>{notice}</Alert>

      <Card title="Registrar docente">
        <form className="form-grid" onSubmit={onCreate}>
          <label className="field">
            <span>Nombre</span>
            <input value={name} onChange={(e) => setName(e.target.value)} required />
          </label>
          <label className="field">
            <span>Documento</span>
            <input value={document} onChange={(e) => setDocument(e.target.value)} required />
          </label>
          <div className="form-actions">
            <button className="btn btn-primary" type="submit" disabled={busy}>
              {busy ? 'Guardando…' : 'Registrar'}
            </button>
          </div>
        </form>
      </Card>

      <Card
        title="Buscar docentes"
        actions={
          <form className="toolbar" onSubmit={onSearch}>
            <input
              type="search"
              placeholder="Nombre o documento…"
              value={q}
              onChange={(e) => setQ(e.target.value)}
            />
            <button className="btn" type="submit">Buscar</button>
          </form>
        }
      >
        {loading ? (
          <Empty>Cargando…</Empty>
        ) : result.data.length === 0 ? (
          <Empty>No hay docentes que coincidan.</Empty>
        ) : (
          <table className="table">
            <thead>
              <tr>
                <th className="num">ID</th>
                <th>Nombre</th>
                <th>Documento</th>
              </tr>
            </thead>
            <tbody>
              {result.data.map((t) => (
                <tr key={t.id}>
                  <td className="num">{t.id}</td>
                  <td>{t.name}</td>
                  <td><code>{t.document}</code></td>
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
