# syntax=docker/dockerfile:1
# Shared image for the Nuxt SSR sites (control-site, tenant-site).
# Build from the repo root:  docker build -f deployment/nuxt.Dockerfile control-site/

ARG NODE_VERSION=26

# --- Build ------------------------------------------------------------------
FROM node:${NODE_VERSION}-slim AS build
WORKDIR /app
COPY package.json package-lock.json ./
# Skip the `nuxt prepare` postinstall: nuxt.config isn't copied yet, and
# `nuxt build` generates .nuxt itself.
RUN npm ci --ignore-scripts
COPY . .
RUN npm run build

# --- Runtime ----------------------------------------------------------------
# Nitro bundles its server dependencies into .output, so no node_modules here.
FROM node:${NODE_VERSION}-slim AS runtime
WORKDIR /app
ENV NODE_ENV=production \
    HOST=0.0.0.0 \
    PORT=3000
COPY --from=build --chown=node:node /app/.output ./
USER node
EXPOSE 3000
CMD ["node", "server/index.mjs"]
