// Cliente único de la API. Centraliza la base, el token Bearer y el cuerpo de error
// único del contrato (api-contract.md §2): `{ error: { code, message, details } }`.

const BASE = import.meta.env.VITE_API_BASE || 'http://localhost:8080/api';
const TOKEN_KEY = 'av.token';
const ROLE_KEY = 'av.role';

export function getToken() {
  try {
    return localStorage.getItem(TOKEN_KEY);
  } catch {
    return null;
  }
}

export function getRole() {
  try {
    return localStorage.getItem(ROLE_KEY);
  } catch {
    return null;
  }
}

export function saveSession(token, role) {
  try {
    localStorage.setItem(TOKEN_KEY, token);
    localStorage.setItem(ROLE_KEY, role);
  } catch {
    /* almacenamiento no disponible: la sesión vive solo en memoria de la página */
  }
}

export function clearSession() {
  try {
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(ROLE_KEY);
  } catch {
    /* sin almacenamiento */
  }
}

/** Error con el `code` y `details` del cuerpo único, para que la UI reaccione al tipo. */
export class ApiError extends Error {
  constructor(status, code, message, details) {
    super(message || 'Error inesperado.');
    this.status = status;
    this.code = code;
    this.details = details;
  }
}

async function request(method, path, { body, query } = {}) {
  let url = BASE + path;
  if (query) {
    const qs = new URLSearchParams();
    for (const [k, v] of Object.entries(query)) {
      if (v !== undefined && v !== null && v !== '') qs.append(k, String(v));
    }
    const s = qs.toString();
    if (s) url += '?' + s;
  }

  const headers = {};
  const token = getToken();
  if (token) headers['Authorization'] = 'Bearer ' + token;
  if (body !== undefined) headers['Content-Type'] = 'application/json';

  let res;
  try {
    res = await fetch(url, {
      method,
      headers,
      body: body !== undefined ? JSON.stringify(body) : undefined,
    });
  } catch {
    throw new ApiError(0, 'network_error', 'No se pudo conectar con el servidor. ¿Está arriba la API?');
  }

  if (res.status === 204) return null;

  let data = null;
  const text = await res.text();
  if (text) {
    try {
      data = JSON.parse(text);
    } catch {
      data = null;
    }
  }

  if (!res.ok) {
    const err = (data && data.error) || {};
    throw new ApiError(res.status, err.code || 'error', err.message || 'Error inesperado.', err.details);
  }

  return data;
}

export const api = {
  // Sesión
  login: (username, password) => request('POST', '/auth/login', { body: { username, password } }),

  // Usuarios (admin)
  createUser: (payload) => request('POST', '/users', { body: payload }),

  // Equipos
  listEquipment: (query) => request('GET', '/equipment', { query }),
  getEquipment: (id) => request('GET', '/equipment/' + id),
  createEquipment: (payload) => request('POST', '/equipment', { body: payload }),
  updateEquipment: (id, payload) => request('PATCH', '/equipment/' + id, { body: payload }),
  deleteEquipment: (id) => request('DELETE', '/equipment/' + id),

  // Docentes
  listTeachers: (query) => request('GET', '/teachers', { query }),
  createTeacher: (payload) => request('POST', '/teachers', { body: payload }),

  // Préstamos
  getLoan: (id) => request('GET', '/loans/' + id),
  createLoan: (payload) => request('POST', '/loans', { body: payload }),
  returnLine: (lineId) => request('POST', '/loan-lines/' + lineId + '/return'),

  // Vencidos y reporte
  overdue: () => request('GET', '/overdue'),
  mostRequested: (query) => request('GET', '/reports/most-requested', { query }),
};

// Catálogo cerrado de categorías (data-model §2; semilla fija de la migración).
export const CATEGORIES = [
  { id: 1, name: 'Cámaras' },
  { id: 2, name: 'Micrófonos' },
  { id: 3, name: 'Luces' },
  { id: 4, name: 'Proyectores' },
  { id: 5, name: 'Trípodes' },
];

export function categoryName(id) {
  const c = CATEGORIES.find((x) => x.id === Number(id));
  return c ? c.name : '—';
}
