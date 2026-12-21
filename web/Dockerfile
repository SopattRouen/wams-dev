FROM oven/bun:1.2 AS build-stage

WORKDIR /usr/src/app

COPY package.json bun.lock ./
RUN bun install --ignore-scripts

COPY . .

# Web settings come from build args in docker-compose.<env>.yml.
# Vite builds these VITE_* values into the app.
ARG VITE_API_URL
ARG VITE_FILE_URL
ARG VITE_ENVIRONMENT
ARG VITE_SOCKET_URL=""
ARG VITE_MAP_STYLE_URL=""
RUN test -n "$VITE_API_URL" || { echo "ERROR: VITE_API_URL is not set (build with docker compose -f docker-compose.<env>.yml)"; exit 1; } \
    && rm -f .env .env.* \
    && printf '%s\n' \
        "VITE_API_URL=$VITE_API_URL" \
        "VITE_FILE_URL=$VITE_FILE_URL" \
        "VITE_ENVIRONMENT=$VITE_ENVIRONMENT" \
        "VITE_SOCKET_URL=$VITE_SOCKET_URL" \
        "VITE_MAP_STYLE_URL=$VITE_MAP_STYLE_URL" \
        > .env

RUN ulimit -n 65536 && bun run build

FROM nginx:alpine AS production-stage

COPY --from=build-stage /usr/src/app/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build-stage /usr/src/app/dist /usr/share/nginx/html
EXPOSE 80
CMD ["nginx", "-g", "daemon off;"]
