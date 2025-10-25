FROM debian:bookworm

RUN apt update -y && apt full-upgrade -y && apt install -y nginx openssl gettext

RUN mkdir -p /etc/nginx/ssl /var/run/nginx

RUN openssl req -x509 -nodes -out /etc/nginx/ssl/camagru.crt -keyout /etc/nginx/ssl/camagru.key -subj "/C=FR/ST=IDF/L=Paris/O=42/OU=42/CN=psalame.42.fr/UID=psalame"

RUN chown -R www-data:www-data /var/www
RUN chmod -R 775 /var/www

RUN rm /etc/nginx/sites-enabled/default

# COPY conf/nginx.conf /etc/nginx/conf.d
COPY conf/nginx.conf /root/nginx.conf

EXPOSE 443 80

COPY script/init_var.sh /root/init_var.sh
RUN chmod +x /root/init_var.sh

ENTRYPOINT ["/root/init_var.sh"]

CMD ["nginx", "-g", "daemon off;"]