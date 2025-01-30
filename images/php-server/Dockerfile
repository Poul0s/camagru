FROM debian:bookworm

RUN apt update -y && apt full-upgrade -y && apt install -y wget php-fpm=2:8.2+93 php-mysql php-curl mariadb-client
COPY conf/php-fpm-pool.conf /etc/php/8.2/fpm/pool.d/www.conf

RUN mkdir -p /var/www
RUN chown -R www-data:www-data /var/www
RUN chmod -R 775 /var/www

EXPOSE 9000

ENTRYPOINT ["/usr/sbin/php-fpm8.2", "-F", "-O"]