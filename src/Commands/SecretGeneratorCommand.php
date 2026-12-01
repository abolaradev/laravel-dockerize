<?php

namespace Abolaradev\LaravelDockerize\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class SecretGeneratorCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
     protected $signature = 'docker:secret
                        {secret? : The name of the secret file to generate}
                        {--d|default : Generate all predefined Docker secret files}
                        {--k|key= : Use a custom value instead of generating a random secret}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate encrypted Docker secret files';

    /**
     * Get the Docker secrets directory path.
     *
     * @return string
     */
    private function dockerSecretsPath(): string
    {
        return base_path('docker\\secrets\\');
    }

    /**
     * Create the Docker secrets directory if it does not exist.
     *
     * @return void
     */
    private function makeSecretsDirectory(): void
    {
        $path = $this->dockerSecretsPath();

        if (! File::isDirectory($path)) {
            File::makeDirectory(path: $path, recursive: true);
        }
    }

    /**
     * Create a secret file with the given content.
     *
     * @param string $filename
     * @param string|null $content
     * @return int
     */
    private function makeSecretFile(string $filename, ?string $content = ''): int
    {
        $path = $this->dockerSecretsPath();

        $secret_file = Str::of($filename)
            ->start($path)
            ->finish('.txt');

        if (File::isFile($secret_file)) {
            $this->components->error("Secret file already exists at: [$secret_file]");

            return self::FAILURE;
        }

        File::put($secret_file, $content);
        File::chmod($secret_file, 600);
        
        $this->components->info("Secret file created successfully at: [$secret_file]");

        return self::SUCCESS;
    }

    /**
     * Generate a secret key.
     *
     * @return string
     */
    private function generateSecretKey(): string
    {
        $secret = $this->option('key')
            ? $this->option('key')
            : Str::random(64);

        return trim($secret);
    }

    /**
     * Get the default Docker secret filenames.
     *
     * @return array<int, string>
     */
    private function defaultSecretFiles(): array
    {
        return [
            'database_root_password',
            'database_password',
            'redis_default_password',
            'redis_password',
            'meilisearch_key',
        ];
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $this->makeSecretsDirectory();

        if ($this->option('default')) {
            $default_secret_files = $this->defaultSecretFiles();

            foreach ($default_secret_files as $file) {
                $this->makeSecretFile(
                    filename: $file,
                    content: $this->generateSecretKey()
                );
            }

            return self::SUCCESS;
        }

        if ($this->argument('secret')) {
            $this->makeSecretFile(
                filename: $this->argument('secret'),
                content: $this->generateSecretKey()
            );

            return self::SUCCESS;
        }

        return self::FAILURE;
    }
}