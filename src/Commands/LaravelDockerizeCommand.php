<?php

namespace Abolaradev\LaravelDockerize\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use RuntimeException;

class LaravelDockerizeCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'docker:install';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Install Docker configuration for the Laravel application';

    /**
     * Replace a specific value in a Laravel configuration file.
     *
     * @param string $config_file The configuration filename relative to the config directory.
     * @param string $search The value to search for.
     * @param string $replace The replacement value.
     *
     * @return void
     *
     * @throws RuntimeException If the configuration file cannot be read or updated.
     */
    private function replaceInConfigFile(string $config_file, string $search, string $replace): void
    {
        $config_path = config_path($config_file);

        $content = file_get_contents($config_path);

        if ($content === false) {
            throw new RuntimeException("Unable to read configuration file: {$config_file}");
        }

        $content = str_replace($search, $replace, $content);

        if (file_put_contents($config_path, $content) === false) {
            throw new RuntimeException("Unable to update configuration file: {$config_file}");
        }
    }

    /**
     * Publish Laravel Dockerize files.
     * 
     * @return void
     */
    private function publishDockerFiles(): void
    {
        $this->callSilent('vendor:publish', [
            '--tag' => 'laravel-dockerize',
            '--force' => true
        ]);
    }

    /**
     * Create the application environment file.
     * 
     * @return void
     */
    private function createEnvironmentFile(): void
    {
        File::copy('.env.docker.example', '.env');
        File::delete('.env.docker.example');
    }

    /**
     * Generate the application encryption key.
     * 
     * @return void
     */
    private function generateApplicationKey(): void
    {
        $this->callSilent('key:generate');
    }

    /**
     * Generate Docker secret files.
     * 
     * @return void
     */
    private function generateDockerSecrets(): void
    {
        $this->callSilent('docker:secret-generator',['--default'=> true ]);

    }

    /**
     * Update Laravel configuration files to use Docker secrets.
     * 
     * @return void
     */
    private function configureDockerSecrets(): void
    {
        $this->replaceInConfigFile(
            config_file: 'scout.php',
            search: "env('MEILISEARCH_KEY')",
            replace: "docker_secret('meilisearch_key')"
        );

        $this->replaceInConfigFile(
            config_file: 'database.php',
            search: "env('DB_PASSWORD', '')",
            replace: "docker_secret('database_password')"
        );

        $this->replaceInConfigFile(
            config_file: 'database.php',
            search: "env('REDIS_PASSWORD')",
            replace: "docker_secret('redis_password')"
        );

        $this->ignoreDockerSecrets();
    }

    /**
     * Add the Docker secrets directory to the .gitignore file.
     *
     * @return void
     */
    private function ignoreDockerSecrets(): void
    {
        $gitignore = base_path('.gitignore');

        File::append($gitignore, "\n/docker/secrets");
    }

    /**
     * Set the application timezone
     *
     * @return void
     */
    private function setApplicationTimezone(): void
    {
        $this->replaceInConfigFile(
            config_file: 'app.php',
            search: "'timezone' => 'UTC'",
            replace: "'timezone' => env('APP_TIMEZONE','UTC')"
        );
    }

    /**
     * Execute the Docker installation process.
     * 
     * @return int
     */
    public function handle(): int
    {
        $this->components->info('Laravel Dockerize Installation');

        $this->components->task('Publishing Docker files', function () {
            $this->publishDockerFiles();

            return true;
        });

        $this->components->task('Creating application environment file', function () {
            $this->createEnvironmentFile();

            return true;
        });

        $this->components->task('Generating application key', function () {
            $this->generateApplicationKey();

            return true;
        });

        $this->components->task('Set application timezone', function () {
            $this->setApplicationTimezone();

            return true;
        });

        $this->components->task('Generating Docker secrets', function () {
            $this->generateDockerSecrets();

            return true;
        });

        $this->components->task('Configuring application to use Docker secrets', function () {
            $this->configureDockerSecrets();

            return true;
        });

        $this->components->success('Laravel Dockerize has been successfully installed!');

        return self::SUCCESS;
    }
}