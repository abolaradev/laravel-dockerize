<?php

namespace Abolaradev\LaravelDockerize\Commands;

use Illuminate\Console\Command;

class LaravelDockerizeCommand extends Command
{
    protected $signature = 'docker:install
                            {--force : Overwrite existing files}';

    protected $description = 'Install Docker files into the Laravel application';

    public function handle(): int
    {
        $arguments = [
            '--tag' => 'laravel-dockerize',
        ];

        if ($this->option('force')) {
            $arguments['--force'] = true;
        }

        return $this->call('vendor:publish', $arguments);
    }
}
