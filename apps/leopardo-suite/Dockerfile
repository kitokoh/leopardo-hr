# syntax=docker/dockerfile:1
#
# Image de production — Leopardo Business Suite.
#
# Choix : image `node:20-slim` (Debian) plutôt qu'Alpine. `sql.js` est du
# WebAssembly, donc aucune compilation native n'est nécessaire — mais le
# binaire WASM est sensible à la libc, et Debian est la cible testée en
# développement. On garde donc le même socle pour éviter les surprises.
#
# L'application n'a AUCUNE étape de build front (HTML/CSS/JS natifs) : le
# Dockerfile se contente d'installer les dépendances de production.

FROM node:20-slim AS deps

WORKDIR /app

# `npm ci` exige le lockfile : la construction échoue si package.json et
# package-lock.json divergent, ce qui est exactement le comportement voulu.
COPY package.json package-lock.json ./
RUN npm ci --omit=dev --no-audit --no-fund && npm cache clean --force


FROM node:20-slim AS runtime

ENV NODE_ENV=production \
    PORT=3000 \
    HOST=0.0.0.0 \
    LEOPARDO_DATA_DIR=/data

WORKDIR /app

# Utilisateur non privilégié : le processus n'a aucune raison d'être root.
RUN groupadd --system --gid 1001 leopardo \
 && useradd --system --uid 1001 --gid leopardo --create-home leopardo \
 && mkdir -p /data && chown -R leopardo:leopardo /data

COPY --from=deps --chown=leopardo:leopardo /app/node_modules ./node_modules
COPY --chown=leopardo:leopardo package.json ./
COPY --chown=leopardo:leopardo server ./server
COPY --chown=leopardo:leopardo public ./public
COPY --chown=leopardo:leopardo openapi.json ./

USER leopardo

# Le volume porte la base SQLite ET les fichiers téléversés : sans lui, tout
# est perdu au redéploiement.
VOLUME ["/data"]

EXPOSE 3000

# Sonde de disponibilité : `node` est déjà présent, inutile d'installer curl.
HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
  CMD node -e "fetch('http://127.0.0.1:'+(process.env.PORT||3000)+'/healthz').then(r=>process.exit(r.ok?0:1)).catch(()=>process.exit(1))"

CMD ["node", "server/index.js"]
