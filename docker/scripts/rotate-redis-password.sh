#!/bin/sh

# Stop execution if any command fails.
set -e

# Read Laravel user password from Docker Secret.
# Remove Windows (CRLF) and Unix line endings.
USER_PASSWORD=$(cat /run/secrets/redis_password | tr -d '\r\n')

# Authenticate as the Redis default user and update Laravel user's password.
# resetpass removes existing passwords before setting the new one.
REDISCLI_AUTH="$(cat /run/secrets/redis_default_password | tr -d '\r\n')" \
redis-cli --user default ACL SETUSER laravel resetpass ">${USER_PASSWORD}"

# Authenticate as the Redis default user and save ACL changes to disk.
# This ensures the updated password persists across Redis restarts.
REDISCLI_AUTH="$(cat /run/secrets/redis_default_password | tr -d '\r\n')" \
redis-cli --user default ACL SAVE
