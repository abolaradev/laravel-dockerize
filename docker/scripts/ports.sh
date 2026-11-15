#!/usr/bin/env bash

set -e

# Get the project root directory (two levels above this script).
PROJECT_ROOT="$(cd "$(dirname "$0")/../.." && pwd -W)"

# Run all project commands from the project root.
cd "$PROJECT_ROOT"

# Display table header.
printf "%-25s | %-30s\n" "SERVICE" "LOCAL ADDRESS"
printf '%s\n' "$(printf '%0.s-' {1..58})"

# Get Compose containers with their published ports.
while IFS=$'\t' read -r container ports; do

    [ -z "$container" ] && continue

    # Get service name using Docker labels.
    service=$(docker inspect --format \
        '{{index .Config.Labels "com.docker.compose.service"}}' \
        "$container") || continue

    # Split published ports into an array.
    IFS=',' read -ra mappings <<< "$ports"

    # Extract host ports.
    for mapping in "${mappings[@]}"; do
        mapping=$(echo "$mapping" | xargs)

        port=$(echo "$mapping" | sed -nE 's/.*:([0-9]+)->.*/\1/p')

        [ -n "$port" ] && printf "%s\n" "$port"
    done | sort -u | while read -r port; do

        printf "%-25s | %-30s\n" \
            "$service" "http://127.0.0.1:$port"

    done

done < <(docker compose ps --format '{{.Names}}\t{{.Ports}}')