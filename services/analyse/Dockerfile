# @ Author: Ibra Le Jorgo
# @ Email: ibralejorgo@gmail.com
# @ Create Time: Mardi 29 Décembre 2026 21:34
# @ Description: Service d'analyse des photos : PaddleOCR, zbar et le modèle de nudité. Sans accès à la base ni aux secrets.
FROM node:22-bookworm-slim
RUN apt-get update \
    && apt-get install -y --no-install-recommends zbar-tools fonts-dejavu-core \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /srv
COPY package.json package-lock.json ./
# Pas de carte graphique : on évite 1 Go de téléchargement
RUN ONNXRUNTIME_NODE_INSTALL_CUDA=skip npm ci --omit=dev --no-audit --no-fund
COPY src ./src
USER node
HEALTHCHECK --interval=5s --timeout=3s --retries=12 CMD ["node", "-e", "fetch('http://localhost:8090/health').then(r=>process.exit(r.ok?0:1),()=>process.exit(1))"]
CMD ["node", "src/server.js"]
