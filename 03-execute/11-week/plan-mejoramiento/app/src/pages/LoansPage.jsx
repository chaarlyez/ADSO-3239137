import { useState } from 'react';
import { api, categoryName } from '../api.js';
import { Alert, Empty, Card } from '../components/ui.jsx';

// HU-06 crear préstamo (1–2 equipos, docente) · HU-08 ver préstamo · HU-07 devolver línea.
export default function LoansPage() {
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const [teacher, setTeacher] = useState(null);
  const [basket, setBasket] = useState([]); // equipos elegidos, máx 2
  const [loan, setLoan] = useState(null);
  const [lookupId, setLookupId] = useState('');
  const [busy, setBusy] = useState(false);

  const addEquipment = (eq) => {
    setError('');
    if (basket.some((x) => x.id === eq.id)) {
      setError('Ese equipo ya está en el préstamo (no se puede repetir).');
      return;
    }
    if (basket.length >= 2) {
      setError('Un préstamo admite máximo 2 equipos.');
      return;
    }
    setBasket([...basket, eq]);
  };

  const removeEquipment = (id) => setBasket(basket.filter((x) => x.id !== id));

  const onCreate = async () => {
    setError('');
    setNotice('');
    if (!teacher) return setError('Elegí un docente.');
    if (basket.length === 0) return setError('Agregá al menos un equipo.');
    setBusy(true);
    try {
      const created = await api.createLoan({ teacherId: teacher.id, equipmentIds: basket.map((x) => x.id) });
      setLoan(created);
      setNotice(`Préstamo #${created.id} registrado.`);
      setTeacher(null);
      setBasket([]);
    } catch (err) {
      setError(err.message);
    } finally {
      setBusy(false);
    }
  };

  const onLookup = async (e) => {
    e.preventDefault();
    setError('');
    setNotice('');
    const id = Number(lookupId);
    if (!Number.isInteger(id) || id < 1) return setError('Ingresá un número de préstamo válido.');
    setBusy(true);
    try {
      setLoan(await api.getLoan(id));
    } catch (err) {
      setLoan(null);
      setError(err.message);
    } finally {
      setBusy(false);
    }
  };

  const onReturn = async (line) => {
    setError('');
    setNotice('');
    try {
      await api.returnLine(line.id);
      setNotice(`«${line.equipmentName}» devuelto.`);
      setLoan(await api.getLoan(loan.id));
    } catch (err) {
      setError(err.message);
    }
  };

  return (
    <div className="page">
      <div className="page-head">
        <h1>Préstamos</h1>
      </div>

      <Alert kind="error" onClose={() => setError('')}>{error}</Alert>
      <Alert kind="success" onClose={() => setNotice('')}>{notice}</Alert>

      <div className="two-col">
        <Card title="Nuevo préstamo">
          <div className="field">
            <span>Docente</span>
            {teacher ? (
              <div className="chosen">
                <span>{teacher.name} · <code>{teacher.document}</code></span>
                <button className="btn btn-sm" onClick={() => setTeacher(null)}>Cambiar</button>
              </div>
            ) : (
              <Picker
                placeholder="Buscar docente…"
                search={(q) => api.listTeachers({ q, size: 5 })}
                render={(t) => `${t.name} · ${t.document}`}
                onPick={setTeacher}
                onError={setError}
              />
            )}
          </div>

          <div className="field">
            <span>Equipos (máx. 2)</span>
            {basket.length > 0 && (
              <ul className="basket">
                {basket.map((eq) => (
                  <li key={eq.id}>
                    <span>{eq.name} · <code>{eq.reference}</code></span>
                    <button className="btn btn-sm btn-danger" onClick={() => removeEquipment(eq.id)}>Quitar</button>
                  </li>
                ))}
              </ul>
            )}
            {basket.length < 2 && (
              <Picker
                placeholder="Buscar equipo disponible…"
                search={(q) => api.listEquipment({ q, size: 5 })}
                render={(eq) => `${eq.name} · ${eq.reference} (${eq.availableUnits} disp.)`}
                onPick={addEquipment}
                onError={setError}
              />
            )}
          </div>

          <div className="form-actions">
            <button className="btn btn-primary" onClick={onCreate} disabled={busy}>
              {busy ? 'Registrando…' : 'Registrar préstamo'}
            </button>
          </div>
        </Card>

        <Card title="Consultar préstamo">
          <form className="toolbar" onSubmit={onLookup}>
            <input
              type="number"
              min="1"
              placeholder="N.º de préstamo"
              value={lookupId}
              onChange={(e) => setLookupId(e.target.value)}
            />
            <button className="btn" type="submit">Ver</button>
          </form>
        </Card>
      </div>

      {loan && <LoanDetail loan={loan} onReturn={onReturn} />}
    </div>
  );
}

const STATUS_LABEL = { open: 'Abierto', overdue: 'Vencido', closed: 'Cerrado', returned: 'Devuelto' };

function LoanDetail({ loan, onReturn }) {
  return (
    <Card title={`Préstamo #${loan.id}`}>
      <div className="detail-meta">
        <div><span className="muted">Docente</span><strong>#{loan.teacherId}</strong></div>
        <div><span className="muted">Prestado</span><strong>{formatDate(loan.loanedAt)}</strong></div>
        <div><span className="muted">Vence</span><strong>{formatDate(loan.dueAt)}</strong></div>
        <div>
          <span className="muted">Estado</span>
          <span className={'pill pill-status pill-' + loan.status}>{STATUS_LABEL[loan.status] || loan.status}</span>
        </div>
      </div>
      <table className="table">
        <thead>
          <tr>
            <th>Equipo</th>
            <th>Referencia</th>
            <th>Categoría</th>
            <th>Estado</th>
            <th>Devuelto</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          {loan.lines.map((line) => (
            <tr key={line.id}>
              <td>{line.equipmentName}</td>
              <td><code>{line.equipmentReference}</code></td>
              <td>{line.categoryName}</td>
              <td>
                <span className={'pill pill-status pill-' + line.status}>{STATUS_LABEL[line.status] || line.status}</span>
              </td>
              <td>{line.returnedAt ? formatDate(line.returnedAt) : '—'}</td>
              <td>
                {line.returnedAt ? (
                  <span className="muted">Devuelto</span>
                ) : (
                  <button className="btn btn-sm btn-primary" onClick={() => onReturn(line)}>Devolver</button>
                )}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </Card>
  );
}

// Buscador con lista desplegable: teclea, muestra hasta 5 resultados, elegís uno.
function Picker({ placeholder, search, render, onPick, onError }) {
  const [q, setQ] = useState('');
  const [items, setItems] = useState([]);
  const [open, setOpen] = useState(false);

  const run = async (value) => {
    setQ(value);
    if (value.trim().length === 0) {
      setItems([]);
      setOpen(false);
      return;
    }
    try {
      const res = await search(value.trim());
      setItems(res.data || []);
      setOpen(true);
    } catch (err) {
      onError(err.message);
    }
  };

  return (
    <div className="picker">
      <input
        type="search"
        placeholder={placeholder}
        value={q}
        onChange={(e) => run(e.target.value)}
        onFocus={() => items.length && setOpen(true)}
      />
      {open && (
        <ul className="picker-list">
          {items.length === 0 ? (
            <li className="picker-empty">Sin resultados</li>
          ) : (
            items.map((it) => (
              <li key={it.id}>
                <button
                  type="button"
                  onClick={() => {
                    onPick(it);
                    setQ('');
                    setItems([]);
                    setOpen(false);
                  }}
                >
                  {render(it)}
                </button>
              </li>
            ))
          )}
        </ul>
      )}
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
