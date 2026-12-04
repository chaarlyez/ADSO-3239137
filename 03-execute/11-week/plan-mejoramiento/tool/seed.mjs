#!/usr/bin/env node
// Demo data seeder. It loads EVERYTHING **through the API** (constitution Art. V: it never
// writes to the database directly). It is idempotent against duplicates: a 409 is treated as
// "already exists" and it continues. Usage:
//   API_BASE=http://localhost:8080/api ADMIN_USER=admin ADMIN_PASS=dev-admin-local node seed.mjs

const API_BASE = process.env.API_BASE || 'http://localhost:8080/api';
const ADMIN_USER = process.env.ADMIN_USER || 'admin';
const ADMIN_PASS = process.env.ADMIN_PASS || 'dev-admin-local';

let token = null;

async function call(method, path, body) {
  const headers = {};
  if (token) headers['Authorization'] = 'Bearer ' + token;
  if (body !== undefined) headers['Content-Type'] = 'application/json';
  const res = await fetch(API_BASE + path, {
    method,
    headers,
    body: body !== undefined ? JSON.stringify(body) : undefined,
  });
  const text = await res.text();
  let data = null;
  if (text) {
    try {
      data = JSON.parse(text);
    } catch {
      data = text;
    }
  }
  return { status: res.status, data };
}

async function waitForApi(retries = 30) {
  for (let i = 0; i < retries; i++) {
    try {
      const res = await fetch(API_BASE + '/health');
      if (res.ok) return;
    } catch {
      /* not responding yet */
    }
    process.stdout.write('.');
    await new Promise((r) => setTimeout(r, 2000));
  }
  throw new Error(`La API no respondió en ${API_BASE}/health`);
}

async function login() {
  const { status, data } = await call('POST', '/auth/login', { username: ADMIN_USER, password: ADMIN_PASS });
  if (status !== 200) throw new Error(`Login admin falló (${status}): ${JSON.stringify(data)}`);
  token = data.token;
  console.log(`\n✓ Sesión admin (expira ${data.expiresAt}).`);
}

// Creates a resource and tolerates the 409 (already exists). Returns the created body or null if it already existed.
async function create(label, path, payload) {
  const { status, data } = await call('POST', path, payload);
  if (status === 201) {
    console.log(`  + ${label}`);
    return data;
  }
  if (status === 409) {
    console.log(`  = ${label} (ya existía)`);
    return null;
  }
  console.warn(`  ! ${label} → ${status}: ${JSON.stringify(data)}`);
  return null;
}

const TEACHERS = [
  { name: 'Carlos Pérez', document: '1075111222' },
  { name: 'María Gómez', document: '1075333444' },
  { name: 'Andrés Rojas', document: '1075555666' },
  { name: 'Laura Martínez', document: '1075777888' },
  { name: 'Diego Sánchez', document: '1075999000' },
  { name: 'Valentina Ortiz', document: '1076121212' },
];

const EQUIPMENT = [
  { name: 'Cámara Sony A7 III', reference: 'cam-a7-01', categoryId: 1, totalUnits: 4 },
  { name: 'Cámara Canon EOS R6', reference: 'cam-r6-02', categoryId: 1, totalUnits: 3 },
  { name: 'Cámara GoPro Hero 12', reference: 'cam-gp-03', categoryId: 1, totalUnits: 5 },
  { name: 'Micrófono Rode VideoMic', reference: 'mic-rode-01', categoryId: 2, totalUnits: 6 },
  { name: 'Micrófono de solapa Lavalier', reference: 'mic-lav-02', categoryId: 2, totalUnits: 8 },
  { name: 'Luz LED Godox SL60', reference: 'luz-sl60-01', categoryId: 3, totalUnits: 4 },
  { name: 'Panel LED Aputure 120D', reference: 'luz-ap120-02', categoryId: 3, totalUnits: 2 },
  { name: 'Proyector Epson PowerLite', reference: 'proy-ep-01', categoryId: 4, totalUnits: 3 },
  { name: 'Proyector BenQ TH585', reference: 'proy-bq-02', categoryId: 4, totalUnits: 2 },
  { name: 'Trípode Manfrotto 290', reference: 'trip-mf-01', categoryId: 5, totalUnits: 7 },
  { name: 'Trípode Benro Slim', reference: 'trip-bn-02', categoryId: 5, totalUnits: 5 },
];

async function main() {
  console.log(`Sembrando av-equipment en ${API_BASE}`);
  process.stdout.write('Esperando a la API ');
  await waitForApi();
  await login();

  console.log('\nDocentes:');
  const teacherIds = [];
  for (const t of TEACHERS) {
    const created = await create(t.name, '/teachers', t);
    if (created) teacherIds.push(created.id);
  }

  console.log('\nEquipos:');
  const equipmentIds = [];
  for (const e of EQUIPMENT) {
    const created = await create(e.name, '/equipment', e);
    if (created) equipmentIds.push(created.id);
  }

  // If they already existed (re-run), we fetch ids through the API so we can lend.
  if (teacherIds.length === 0 || equipmentIds.length === 0) {
    const t = await call('GET', '/teachers?size=50');
    const e = await call('GET', '/equipment?size=50');
    (t.data?.data || []).forEach((x) => teacherIds.push(x.id));
    (e.data?.data || []).forEach((x) => equipmentIds.push(x.id));
  }

  console.log('\nPréstamos de ejemplo (alimentan el reporte de más solicitados):');
  // Several loans of the first equipment item so it tops the report; it respects the cap of 2 per teacher.
  const plan = [
    { teacher: 0, equipment: [0, 3] },
    { teacher: 1, equipment: [0, 5] },
    { teacher: 2, equipment: [0] },
    { teacher: 3, equipment: [3, 9] },
    { teacher: 4, equipment: [7] },
  ];
  let count = 0;
  for (const p of plan) {
    const teacherId = teacherIds[p.teacher];
    const ids = p.equipment.map((i) => equipmentIds[i]).filter(Boolean);
    if (!teacherId || ids.length === 0) continue;
    const { status, data } = await call('POST', '/loans', { teacherId, equipmentIds: ids });
    if (status === 201) {
      count++;
      console.log(`  + Préstamo #${data.id} a docente ${teacherId} (${ids.length} equipo/s)`);
    } else {
      console.log(`  ! Préstamo a docente ${teacherId} → ${status}: ${data?.error?.message || ''}`);
    }
  }

  console.log(`\n✓ Listo. ${teacherIds.length} docentes, ${equipmentIds.length} equipos, ${count} préstamos nuevos.`);
  console.log('   Entrá a la app con el usuario admin para ver el catálogo y el reporte.');
}

main().catch((err) => {
  console.error('\n✗ Error en el sembrador:', err.message);
  process.exit(1);
});
