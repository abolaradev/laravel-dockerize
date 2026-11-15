#!/bin/sh

# Stop execution if any command fails.
set -eu

# Define secret file paths.
ROOT_PASSWORD_FILE="${MYSQL_ROOT_PASSWORD_FILE}"
USER_PASSWORD_FILE="${MYSQL_PASSWORD_FILE}"

# Ensure required secret files exist.
if [ ! -r "$ROOT_PASSWORD_FILE" ] || [ ! -r "$USER_PASSWORD_FILE" ]; then
    echo "Error: Required secret files are missing or unreadable."
    exit 1
fi

# Read passwords from Docker Secrets.
ROOT_PASSWORD="$(cat "$ROOT_PASSWORD_FILE")"
NEW_PASSWORD="$(tr -d '\r\n' < "$USER_PASSWORD_FILE")"

# Ensure required values are not empty.
if [ -z "$ROOT_PASSWORD" ] || [ -z "$NEW_PASSWORD" ]; then
    echo "Error: Password values cannot be empty."
    exit 1
fi

# Validate the MySQL username.
case "${MYSQL_USER:-}" in
    ''|*[!a-zA-Z0-9_]*)
        echo "Error: Invalid or missing MYSQL_USER."
        exit 1
        ;;
esac


# Update the MySQL user's password.
MYSQL_PWD="$ROOT_PASSWORD" mysql \
    --user=root \
    --execute="
        ALTER USER '${MYSQL_USER}'@'%' IDENTIFIED BY '${NEW_PASSWORD}';"

echo "MySQL user '${MYSQL_USER}' password successfully updated."