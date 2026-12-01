<?php

namespace Abolaradev\LaravelDockerize\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class DockerPortsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'docker:ports';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Display Docker services ports and local URLs';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->components->error('This command is only available in the local environment.');

            return self::FAILURE;
        }

        $process = new Process(
            ['bash', 'docker/scripts/ports.sh'],
            base_path()
        );

        $process->run();

        if (! $process->isSuccessful()) {
            $this->components->error($process->getErrorOutput());

            return self::FAILURE;
        }

        $this->output->write($process->getOutput());

        return self::SUCCESS;
    }
}