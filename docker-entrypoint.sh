#!/bin/sh
set -eu
php bin/migrate.php
if [ -n "${ADMIN_EMAIL:-}" ] && [ -n "${ADMIN_PASSWORD:-}" ]; then
  php bin/bootstrap-admin.php
fi
exec apache2-foreground
