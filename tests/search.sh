#!/bin/sh
set -eu

docker run --rm --network none -v "$PWD:/source:ro" --entrypoint sh nextcloud:32-apache -ec '
    cp -a /usr/src/nextcloud/. .
    mkdir -p data custom_apps/integration_sendrec
    cp -r /source/appinfo /source/lib /source/img /source/templates custom_apps/integration_sendrec/
    cp /source/tests/search.php /tmp/search.php
    chown -R www-data:www-data config data custom_apps /tmp/search.php
    su -s /bin/sh www-data -c "
        set -e
        php occ maintenance:install --database sqlite --admin-user admin --admin-pass testonly
        php occ app:enable integration_sendrec
        php occ config:system:set allow_local_remote_servers --type=boolean --value=true
        php -S 127.0.0.1:8765 /tmp/search.php &
        SENDREC_TEST=1 php /tmp/search.php
    "
'
