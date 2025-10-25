#!/bin/bash
envsubst < /root/dbenv > /root/db.env
service cron start
/usr/bin/php8.2 /root/clean_removed_users.php > /proc/1/fd/1 2> /proc/1/fd/2
envsubst < /root/msmtprc > /etc/msmtprc

chown -R www-data:www-data /media/user-content/posts_picture
chown -R www-data:www-data /media/user-content/profile_picture



$@