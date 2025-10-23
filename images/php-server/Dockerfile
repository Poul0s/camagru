FROM debian:bookworm
ARG USER_CONTENT_GROUP
ARG USER_CONTENT_GID

RUN echo "msmtp msmtp/apply-apparmor-profile select no" | debconf-set-selections

RUN DEBIAN_FRONTEND=noninteractive apt update -y && apt full-upgrade -y && apt install -y wget php-fpm=2:8.2+93 php-mysql php-curl mariadb-client msmtp gettext cron php8.2-cli

COPY conf/php-fpm-pool.conf /etc/php/8.2/fpm/pool.d/www.conf
RUN sed -i "s/^group = .*/group = ${USER_CONTENT_GROUP}/" /etc/php/8.2/fpm/pool.d/www.conf
COPY conf/php.ini /etc/php/8.2/fpm/php.ini
COPY conf/msmtprc /root/msmtprc
COPY conf/dbenv /root/dbenv

RUN addgroup --allow-bad-names --gid ${USER_CONTENT_GID} ${USER_CONTENT_GROUP}
RUN usermod -aG ${USER_CONTENT_GROUP} www-data
RUN mkdir -p /var/www
RUN chown -R www-data:www-data /var/www
RUN chmod -R 775 /var/www

RUN mkdir -p /media/user-content/posts_picture
RUN mkdir -p /media/user-content/profile_picture
RUN chown www-data:${USER_CONTENT_GROUP} /media/user-content/posts_picture
RUN chmod g+w /media/user-content/posts_picture
RUN chown www-data:${USER_CONTENT_GROUP} /media/user-content/profile_picture
RUN chmod g+w /media/user-content/profile_picture

COPY script/init_var.sh /root/init_var.sh
RUN chmod a+x /root/init_var.sh

COPY script/clean_removed_users.php /root/clean_removed_users.php
RUN echo "0 2 * * * . /root/db.env && /usr/bin/php8.2 /root/clean_removed_users.php > /proc/1/fd/1 2> /proc/1/fd/2" > /etc/cron.d/cleanup-cron
# RUN echo "* * * * * . /root/db.env && /usr/bin/php8.2 /root/clean_removed_users.php > /proc/1/fd/1 2> /proc/1/fd/2" > /etc/cron.d/cleanup-cron

RUN chmod 0644 /etc/cron.d/cleanup-cron
RUN crontab /etc/cron.d/cleanup-cron


EXPOSE 9000

ENTRYPOINT ["/root/init_var.sh"]

CMD ["/usr/sbin/php-fpm8.2", "-F", "-O"]