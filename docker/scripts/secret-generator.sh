#!/usr/bin/env bash

# Stop execution if any command fails.
set -e

# Get the absolute path of the project directory.
PROJECT_PATH="$(cd "$(dirname "$0")/../.." && pwd -W)"

# Define the directory where secret files will be stored.
SECRETS_DIRECTORY="$PROJECT_PATH/docker/secrets"

# Default option values.
ONLY_SECRET_FILE=false
SECRET_VALUE=''


# Display script usage and available options.
command_helper() {
    printf "\nUsage: bash secret-generator.sh [OPTIONS] <secret-name> [...]\n\n"
    printf "Options:\n"
    printf "  --only-secret-file , -f                 Create empty secret files only.\n"
    printf "  --secret-value <value> , -v             Set a custom value for the secret file.\n"
    printf "  --create-default-secret-files , -d      Create default secret files.\n"
    printf "  --help , -h                             Display this help message.\n\n"
    exit 0
}

# Generate a cryptographically secure random secret.
generate_secret() {
    openssl rand -base64 48
}

# Create the secrets directory if it does not exist.
create_secrets_directory() {
    if [ ! -d "$SECRETS_DIRECTORY" ]; then
        mkdir -p "$SECRETS_DIRECTORY"

        # Restrict directory access to its owner.
        chmod 700 "$SECRETS_DIRECTORY"

        printf "\n[INFO] Secrets directory created:\n"
        printf "       %s\n" "$SECRETS_DIRECTORY"
    fi
}

# Add the secrets directory to .gitignore if not already present.
ignore_secrets_directory() {
    local secrets_path='/docker/secrets'

    if [ ! -f "$PROJECT_PATH/.gitignore" ]; then
        touch "$PROJECT_PATH/.gitignore"
    fi

    if ! grep -qxF "$secrets_path" "$PROJECT_PATH/.gitignore"; then
        printf '%s\n' "$secrets_path" >> "$PROJECT_PATH/.gitignore"

        printf "\n[INFO] The %s directory has been added to .gitignore.\n" "$secrets_path"
    fi
}

# Create and initialize a secret file.
create_secret_file() {
    local secret_file="$SECRETS_DIRECTORY/$1.txt"

    # Generate or initialize the file only if it is missing or empty.
    if [ ! -s "$secret_file" ]; then

        if [ "$ONLY_SECRET_FILE" = true ]; then
            # Create an empty secret file.
            touch "$secret_file"

        elif [ -n "$SECRET_VALUE" ]; then
            # Write the provided custom value into the file.
            printf '%s' "$SECRET_VALUE" > "$secret_file"

        else
            # Generate a cryptographically secure random secret.
            generate_secret > "$secret_file"
        fi

        # Normalize Windows line endings (CRLF) to Unix line endings (LF).
        sed -i 's/\r$//' "$secret_file"
        
        # Restrict file access to its owner.
        chmod 600 "$secret_file"

        printf "\n[SUCCESS] Secret generated successfully!\n"
        printf "          File: %s\n\n" "$secret_file"
    else
        # Preserve existing non-empty secret files.
        printf "\n[INFO] Secret file already exists and is not empty.\n"
        printf "       File: %s\n\n" "$secret_file"
    fi
}

# Create the default secret files.
create_default_secret_files() {
    local secrets=(
        database_root_password
        database_password
        redis_default_password
        redis_password
        meilisearch_key
        beszel_admin_password
    )

    for secret in "${secrets[@]}"; do
        create_secret_file "$secret"
    done
}

# Initialize the secrets directory and Git ignore rules.
initialize() {
    create_secrets_directory
    ignore_secrets_directory
}

# Ensure at least one secret name is provided.
if [ "$#" -eq 0 ]; then
    printf "\n[ERROR] Missing required argument!\n"
    printf "Usage: bash secret-generator.sh [OPTIONS] <secret-name> [...]\n\n"
    exit 1
fi

# Process command-line options.
case "${1:-}" in
    --only-secret-file|-f)
        # Create empty secret files only.
        ONLY_SECRET_FILE=true
        shift
        ;;

    --secret-value|-v)
        # Check whether a value was provided.
        if [ -z "${2:-}" ]; then
            printf "\n[ERROR] Missing value for --secret-value option.\n"
            exit 1
        fi

        # Store the custom secret value.
        SECRET_VALUE="$2"
        shift 2
        ;;

    --create-default-secret-files|-d)
        initialize
        create_default_secret_files
        exit 0
        ;;

    --help|-h)
        command_helper
        ;;
esac

# Initialize the secrets directory and Git ignore rules.
initialize

# Process all provided secret names.
for secret in "$@"; do
    create_secret_file "$secret"
done