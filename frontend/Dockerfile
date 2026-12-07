# =====================================================================
# Frontend Angular — multi-stage build bằng Node rồi phục vụ bằng Nginx.
# Máy đích không cần cài Node: chạy trực tiếp qua docker compose.
# Nginx vừa phục vụ SPA vừa proxy /api/ -> backend:8000 (không phát sinh CORS).
# =====================================================================

# ---------- Stage 1: build Angular (cấu hình docker: apiBaseUrl = '/api') ----------
FROM node:24-alpine AS build
WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
RUN npm run build:docker

# ---------- Stage 2: Nginx phục vụ file tĩnh ----------
FROM nginx:1.27-alpine

COPY nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /app/dist/frontend/browser /usr/share/nginx/html

EXPOSE 80
