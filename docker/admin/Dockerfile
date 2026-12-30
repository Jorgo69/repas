# @ Author: Ibra Le Jorgo
# @ Create Time: Mercredi 30 Décembre 2026
# @ Description: Image du back-office : de simples fichiers servis par nginx. À construire depuis la racine du projet.
FROM node:22-bookworm-slim AS build
# Adresse de l'API, écrite dans les fichiers à la construction
ARG VITE_API_URL
WORKDIR /app
COPY package.json package-lock.json ./
COPY apps/web/package.json apps/web/
COPY apps/admin/package.json apps/admin/
COPY packages/ui/package.json packages/ui/
COPY packages/contracts/package.json packages/contracts/
COPY e2e/package.json e2e/
RUN npm ci --no-audit --no-fund
COPY . .
RUN test -n "$VITE_API_URL" && npm run build -w @repas/admin

FROM nginxinc/nginx-unprivileged:1.29-alpine
ARG VITE_API_URL
COPY --from=build /app/apps/admin/dist /usr/share/nginx/html
COPY docker/admin/nginx.conf /etc/nginx/conf.d/default.conf
USER root
RUN sed -i "s#__API__#${VITE_API_URL}#g" /etc/nginx/conf.d/default.conf
USER nginx
EXPOSE 8080
HEALTHCHECK --interval=15s --timeout=5s CMD ["wget", "-q", "--spider", "http://127.0.0.1:8080/"]
