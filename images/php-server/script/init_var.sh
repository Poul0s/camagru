#!/bin/bash
envsubst < /root/msmtprc > /etc/msmtprc

$@