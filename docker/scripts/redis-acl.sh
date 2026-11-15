#!/bin/sh

# Stop execution if any command fails.
set -e

# Read Redis default user password from Docker Secret.
# Remove Windows (CRLF) and Unix line endings.
DEFAULT_PASSWORD=$(cat /run/secrets/redis_default_password | tr -d '\r\n')

# Read Laravel user password from Docker Secret.
# Remove Windows (CRLF) and Unix line endings.
USER_PASSWORD=$(cat /run/secrets/redis_password | tr -d '\r\n')

# Initialize Redis ACL file only if it does not exist or is empty.
# Existing ACL configuration will be preserved.
if [ ! -s /data/users.acl ]; then

    # Create default and Laravel users with full Redis permissions.
    # Both users can access all keys, Pub/Sub channels, and commands.
    printf 'user default on >%s ~* &* +@all\nuser laravel on >%s ~* &* +@all\n' \
        "$DEFAULT_PASSWORD" "$USER_PASSWORD" > /data/users.acl

fi
