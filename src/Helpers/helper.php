<?php

/**
 * Retrieve a Docker secret from the appropriate location.
 *
 * During build context, secrets are read from the project directory.
 * At runtime, secrets are read from the Docker secrets mount.
 *
 * Returns the default value if the secret file is unavailable.
 */
function docker_secret(string $name, string $default = ''): string
{
    $secret = rtrim(env('DOCKER_SECRET', '/run/secrets'), '/') . "/{$name}";

    $path = env('BUILD_CONTEXT')
        ? base_path("docker/secrets/{$name}.txt")
        : $secret;

    if (! is_readable($path)) {
        return $default;
    }

    return trim(file_get_contents($path));
}