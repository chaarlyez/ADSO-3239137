import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// La SPA se sirve en el puerto 5173 (infra/docker-compose.yml). `host: true` la expone
// fuera del contenedor. La base de la API llega por `VITE_API_BASE` (import.meta.env).
export default defineConfig({
  plugins: [react()],
  server: { host: true, port: 5173 },
  preview: { host: true, port: 5173 },
});
