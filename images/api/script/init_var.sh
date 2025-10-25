#!/bin/bash
envsubst < /root/msmtprc > /etc/msmtprc

chown -R www-data:www-data /media/user-content/posts_picture
chown -R www-data:www-data /media/user-content/profile_picture

$@