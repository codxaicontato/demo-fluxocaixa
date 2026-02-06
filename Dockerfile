# Multi-stage build para aplicação FluxoCaixa

# Estágio de build: instalação de dependências
FROM php:8.2-fpm-alpine AS builder

RUN apk add --no-cache \
    sqlite \
    sqlite-dev \
    libzip-dev \
    zip \
    unzip \
    git \
    curl

RUN docker-php-ext-install pdo pdo_sqlite zip

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install --no-dev --optimize-autoloader --no-scripts --no-interaction

COPY . .

# Executar migrations e seed
RUN mkdir -p database logs && \
    php database/migrate.php && \
    php database/seed.php && \
    chmod -R 777 database logs

# Estágio final: runtime com Nginx
FROM nginx:alpine

# Instalar PHP-FPM e extensões necessárias
RUN apk add --no-cache \
    php82 \
    php82-fpm \
    php82-pdo \
    php82-pdo_sqlite \
    php82-sqlite3 \
    php82-json \
    php82-mbstring \
    php82-session \
    php82-zip \
    php82-openssl

# Configurar PHP-FPM para escutar em 127.0.0.1:9000
RUN sed -i 's|listen = 127.0.0.1:9000|listen = 127.0.0.1:9000|g' /etc/php82/php-fpm.d/www.conf && \
    sed -i 's|;listen.owner = nobody|listen.owner = nginx|g' /etc/php82/php-fpm.d/www.conf && \
    sed -i 's|;listen.group = nobody|listen.group = nginx|g' /etc/php82/php-fpm.d/www.conf && \
    sed -i 's|user = nobody|user = nginx|g' /etc/php82/php-fpm.d/www.conf && \
    sed -i 's|group = nobody|group = nginx|g' /etc/php82/php-fpm.d/www.conf

# Configurar Nginx inline
RUN echo 'server {' > /etc/nginx/http.d/default.conf && \
    echo '    listen 80;' >> /etc/nginx/http.d/default.conf && \
    echo '    server_name localhost;' >> /etc/nginx/http.d/default.conf && \
    echo '    root /var/www/html/public;' >> /etc/nginx/http.d/default.conf && \
    echo '    index index.php index.html;' >> /etc/nginx/http.d/default.conf && \
    echo '    charset utf-8;' >> /etc/nginx/http.d/default.conf && \
    echo '' >> /etc/nginx/http.d/default.conf && \
    echo '    location / {' >> /etc/nginx/http.d/default.conf && \
    echo '        try_files $uri $uri/ /index.php?$query_string;' >> /etc/nginx/http.d/default.conf && \
    echo '    }' >> /etc/nginx/http.d/default.conf && \
    echo '' >> /etc/nginx/http.d/default.conf && \
    echo '    location ~ \.php$ {' >> /etc/nginx/http.d/default.conf && \
    echo '        fastcgi_pass 127.0.0.1:9000;' >> /etc/nginx/http.d/default.conf && \
    echo '        fastcgi_index index.php;' >> /etc/nginx/http.d/default.conf && \
    echo '        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;' >> /etc/nginx/http.d/default.conf && \
    echo '        include fastcgi_params;' >> /etc/nginx/http.d/default.conf && \
    echo '        fastcgi_intercept_errors off;' >> /etc/nginx/http.d/default.conf && \
    echo '        fastcgi_buffer_size 16k;' >> /etc/nginx/http.d/default.conf && \
    echo '        fastcgi_buffers 4 16k;' >> /etc/nginx/http.d/default.conf && \
    echo '    }' >> /etc/nginx/http.d/default.conf && \
    echo '' >> /etc/nginx/http.d/default.conf && \
    echo '    location ~ /\.ht {' >> /etc/nginx/http.d/default.conf && \
    echo '        deny all;' >> /etc/nginx/http.d/default.conf && \
    echo '    }' >> /etc/nginx/http.d/default.conf && \
    echo '' >> /etc/nginx/http.d/default.conf && \
    echo '    location ~* \.(css|js|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot)$ {' >> /etc/nginx/http.d/default.conf && \
    echo '        expires 1y;' >> /etc/nginx/http.d/default.conf && \
    echo '        add_header Cache-Control "public, immutable";' >> /etc/nginx/http.d/default.conf && \
    echo '    }' >> /etc/nginx/http.d/default.conf && \
    echo '}' >> /etc/nginx/http.d/default.conf

# Copiar aplicação do estágio builder
COPY --from=builder /app /var/www/html

# Ajustar permissões
RUN chown -R nginx:nginx /var/www/html && \
    chmod -R 755 /var/www/html && \
    chmod -R 777 /var/www/html/database /var/www/html/logs

# Criar script de inicialização
RUN echo '#!/bin/sh' > /start.sh && \
    echo 'php-fpm82 -D' >> /start.sh && \
    echo 'nginx -g "daemon off;"' >> /start.sh && \
    chmod +x /start.sh

WORKDIR /var/www/html

EXPOSE 80

CMD ["/start.sh"]
