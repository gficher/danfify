#!/bin/sh
set -eu

if [ "$#" -eq 0 ] || [ "$1" = "serve" ]; then
    if [ "$#" -gt 0 ]; then
        shift
    fi
    exec frankenphp run --config /etc/caddy/Caddyfile "$@"
fi

case "$1" in
    convert|detect|-h|--help)
        exec php /app/bin/danfify "$@"
        ;;
    *)
        exec "$@"
        ;;
esac
