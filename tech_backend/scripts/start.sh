#!/bin/sh

set -eu

echo "Starting Corelane backend..."

SOURCE_CERT="/etc/secrets/ca.pem"

TARGET_CERT="/var/www/html/certificates/ca.pem"

if [ "${APP_ENV:-local}" = "production" ]; then

    echo "Configuring Aiven SSL certificate..."

    if [ ! -f "$SOURCE_CERT" ]; then

        echo "ERROR: Aiven SSL certificate not found."

        exit 1

    fi

    mkdir -p /var/www/html/certificates

    cp "$SOURCE_CERT" "$TARGET_CERT"

    chown root:root "$TARGET_CERT"

    chmod 644 "$TARGET_CERT"

    chmod 755 /var/www/html/certificates

    export DB_SSL_CA="$TARGET_CERT"

    echo "Corelane SSL certificate copied successfully."

    echo "Corelane SSL certificate permissions configured."

    echo "Corelane SSL path: $DB_SSL_CA"

fi

echo "Starting Apache server..."

exec apache2-foreground