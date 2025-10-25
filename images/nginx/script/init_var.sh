#!/bin/bash
envsubst '$HTTPS_PORT' < /root/nginx.conf > /etc/nginx/conf.d/nginx.conf

exec "$@"