#!/bin/sh
# Reload nginx after certbot installs a renewed certificate.
# The webroot authenticator does not reload nginx on its own.
#
# Install:
#   install -m 0755 deploy/letsencrypt/reload-nginx.sh \
#     /etc/letsencrypt/renewal-hooks/deploy/reload-nginx.sh
set -eu

if command -v systemctl >/dev/null 2>&1; then
    systemctl reload nginx || systemctl restart nginx
else
    nginx -s reload
fi
