<?php

namespace Abolaradev\LaravelDockerize\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;
use InvalidArgumentException;

class RotatePasswordCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'docker:rotate-password {service : The Docker service whose password should be rotated (mysql or redis)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Rotate the password of a Docker service';

    /**
     * Rotate the MySQL root and application passwords.
     *
     * @return Process
     */
    private function rotateMysqlPassword(): Process
    {
        return new Process([
            'docker',
            'compose',
            'exec',
            'database',
            '/usr/local/bin/rotate-mysql-password.sh',
        ], base_path());
    }

    /**
     * Rotate the Redis password.
     *
     * @return Process
     */
    private function rotateRedisPassword(): Process
    {
        return new Process([
            'docker',
            'compose',
            'exec',
            'redis',
            '/usr/local/bin/rotate-redis-password.sh',
        ], base_path());
    }

    /**
     * Execute the console command.
     *
     * @return int
     *
     * @throws InvalidArgumentException If the specified service is invalid.
     */
    public function handle(): int
    {
        $process = match ($this->argument('service')) {
            'mysql' => $this->rotateMysqlPassword(),
            'redis' => $this->rotateRedisPassword(),
            default => throw new InvalidArgumentException(
                'Invalid Docker service. Service must be mysql or redis.'
            ),
        };

        $process->run();

        if (! $process->isSuccessful()) {
            $this->components->error($process->getErrorOutput());

            return self::FAILURE;
        }

        $this->components->info('Password rotated successfully.');

        return self::SUCCESS;
    }
}