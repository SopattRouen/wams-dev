FROM oven/bun:1.2 AS build-stage

WORKDIR /usr/src/app

COPY package.json bun.lock ./
RUN bun install --ignore-scripts

# Copies the source and web/.env; Vite builds the VITE_* values from .env into the app.
COPY . .

RUN ulimit -n 65536 && bun run build

FROM nginx:alpine AS production-stage

COPY --from=build-stage /usr/src/app/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build-stage /usr/src/app/dist /usr/share/nginx/html
EXPOSE 80
CMD ["nginx", "-g", "daemon off;"]
