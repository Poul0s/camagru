FROM debian:bookworm

RUN apt update -y && apt full-upgrade -y && apt install -y wget php-fpm=2:8.2+93 php8.2-gd php8.2-mysql php8.2-curl mariadb-client

COPY conf/php-fpm-pool.conf /etc/php/8.2/fpm/pool.d/www.conf

RUN mkdir -p /var/www
RUN chown -R www-data:www-data /var/www
RUN chmod -R 775 /var/www

RUN sed -i 's/^post_max_size = .*/post_max_size = 100M/' /etc/php/8.2/fpm/php.ini

EXPOSE 9000

CMD ["/usr/sbin/php-fpm8.2", "-F", "-O"]