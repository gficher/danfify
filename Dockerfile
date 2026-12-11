# syntax=docker/dockerfile:1

FROM dunglas/frankenphp:1-php8.5 AS base

LABEL org.opencontainers.image.title="danfify" \
      org.opencontainers.image.description="Stateless, offline Brazilian fiscal XML to PDF converter (DANFSe, DANFE, DANFCe, DACTE, DAMDFE)" \
      org.opencontainers.image.authors="Gustavo Ficher <hello@gficher.com>" \
      org.opencontainers.image.source="https://github.com/gficher/danfify" \
      org.opencontainers.image.licenses="PolyForm-Noncommercial-1.0.0"

RUN install-php-extensions \
    gd \
    mbstring \
    soap \
    xml \
    zip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/php.ini /usr/local/etc/php/conf.d/99-danfify.ini
COPY docker/entrypoint.sh /usr/local/bin/danfify-entrypoint
RUN sed -i 's/\r$//' /etc/caddy/Caddyfile /usr/local/etc/php/conf.d/99-danfify.ini /usr/local/bin/danfify-entrypoint \
    && chmod +x /usr/local/bin/danfify-entrypoint

# --- Test stage (includes PHPUnit + test suite) ---
FROM base AS test

COPY composer.json ./
RUN composer install --no-interaction --prefer-dist

COPY bin ./bin
COPY public ./public
COPY src ./src
COPY tests ./tests
COPY phpunit.xml.dist ./
RUN sed -i 's/\r$//' /app/bin/danfify && chmod +x /app/bin/danfify

ENTRYPOINT ["vendor/bin/phpunit"]

# --- Production stage (default target) ---
FROM base AS production

COPY composer.json ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && rm -rf /root/.composer/cache /usr/bin/composer

COPY bin ./bin
COPY public ./public
COPY src ./src
COPY LICENSE NOTICE ./
RUN sed -i 's/\r$//' /app/bin/danfify && chmod +x /app/bin/danfify

ENV DANFIFY_MAX_BODY_BYTES=10485760

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/danfify-entrypoint"]
CMD ["serve"]
