FROM debian:bookworm
ARG USER_CONTENT_GROUP
ARG USER_CONTENT_GID

RUN echo "msmtp msmtp/apply-apparmor-profile select no" | debconf-set-selections

RUN apt update -y && apt full-upgrade -y && apt install -y wget php-fpm=2:8.2+93 php8.2-gd php8.2-mysql php8.2-curl php8.2-dev php-pear build-essential mariadb-client msmtp gettext php8.2-zip

COPY conf/php-fpm-pool.conf /etc/php/8.2/fpm/pool.d/www.conf
RUN sed -i "s/^group = .*/group = ${USER_CONTENT_GROUP}/" /etc/php/8.2/fpm/pool.d/www.conf
COPY conf/msmtprc /root/msmtprc


RUN mkdir -p /var/www
RUN chown -R www-data:www-data /var/www
RUN chmod -R 775 /var/www
RUN addgroup --allow-bad-names --gid ${USER_CONTENT_GID} ${USER_CONTENT_GROUP}
RUN usermod -aG ${USER_CONTENT_GROUP} www-data

RUN mkdir -p /media/user-content/posts_picture
RUN mkdir -p /media/user-content/profile_picture
RUN chown www-data:${USER_CONTENT_GROUP} /media/user-content/posts_picture
RUN chmod g+w /media/user-content/posts_picture
RUN chown www-data:${USER_CONTENT_GROUP} /media/user-content/profile_picture
RUN chmod g+w /media/user-content/profile_picture

# RUN pecl install apcu (pecl banned :sob:)
# RUN echo "extension=apcu.so" > /etc/php/8.2/mods-available/apcu.ini
# RUN phpenmod -v 8.2 apcu

COPY script/init_var.sh /root/init_var.sh
RUN chmod a+x /root/init_var.sh

RUN sed -i 's/^post_max_size = .*/post_max_size = 100M/' /etc/php/8.2/fpm/php.ini
RUN sed -i 's/^;sendmail_path =.*/sendmail_path = "\/usr\/bin\/msmtp -t -i"/' /etc/php/8.2/fpm/php.ini


EXPOSE 9000

ENTRYPOINT ["/root/init_var.sh"]

CMD ["/usr/sbin/php-fpm8.2", "-F", "-O"]