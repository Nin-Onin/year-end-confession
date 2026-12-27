#!/bin/bash
# Railway starts the site with this file after every update, and each time the site wakes up
# (SPEC.md, section 17). So nothing slow belongs here. The pre-deploy command in Railway's
# settings changes the tables.
set -e

# Take the variables as they are now, not as they were when the site was built.
php artisan config:cache

exec docker-php-entrypoint --config /Caddyfile --adapter caddyfile
