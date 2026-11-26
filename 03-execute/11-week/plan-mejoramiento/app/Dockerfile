# SPA React (Vite). Construye el bundle y lo sirve estático en el puerto 5173.
# La base de la API se inyecta en build time con VITE_API_BASE (import.meta.env).
FROM node:22-alpine

WORKDIR /app

# Dependencias primero para aprovechar la caché de capas.
COPY package.json package-lock.json* ./
RUN npm install

COPY . .

ARG VITE_API_BASE=http://localhost:8080/api
ENV VITE_API_BASE=$VITE_API_BASE
RUN npm run build

EXPOSE 5173
CMD ["npm", "run", "preview", "--", "--host", "--port", "5173"]
