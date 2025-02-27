FROM debian:bookworm

RUN echo "msmtp msmtp/apply-apparmor-profile select no" | debconf-set-selections

RUN DEBIAN_FRONTEND=noninteractive apt update -y && apt full-upgrade -y && apt install -y wget php-fpm=2:8.2+93 php-mysql php-curl mariadb-client msmtp gettext

COPY conf/php-fpm-pool.conf /etc/php/8.2/fpm/pool.d/www.conf
COPY conf/php.ini /etc/php/8.2/fpm/php.ini
COPY conf/msmtprc /root/msmtprc

RUN mkdir -p /var/www
RUN chown -R www-data:www-data /var/www
RUN chmod -R 775 /var/www

COPY script/init_var.sh /root/init_var.sh
RUN chmod a+x /root/init_var.sh

EXPOSE 9000

ENTRYPOINT ["/root/init_var.sh"]

CMD ["/usr/sbin/php-fpm8.2", "-F", "-O"]