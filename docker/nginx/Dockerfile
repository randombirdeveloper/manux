FROM node:24-alpine AS asset-builder
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM nginx:1.27-alpine
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=asset-builder /app/public /var/www/html/public
COPY --from=asset-builder /app/themes /var/www/html/themes
EXPOSE 80 443
CMD ["nginx", "-g", "daemon off;"]
