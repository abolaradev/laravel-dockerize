<?php

namespace Abolaradev\LaravelDockerize;

use Abolaradev\LaravelDockerize\Commands\DockerPortsCommand;
use Abolaradev\LaravelDockerize\Commands\LaravelDockerizeCommand;
use Abolaradev\LaravelDockerize\Commands\RotatePasswordCommand;
use Abolaradev\LaravelDockerize\Commands\SecretGeneratorCommand;
use Illuminate\Support\ServiceProvider;

class LaravelDockerizeServiceProvider extends ServiceProvider
{
    /**
     * Register package services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap package services.
     */
    public function boot(): void
    {
        // Only register package resources when running in console.
        if (! $this->app->runningInConsole()) {
            return;
        }

        // Register files that can be published to the Laravel application.
        $this->publishes([
            __DIR__ . '/stubs' => $this->app->basePath(),
        ], 'laravel-dockerize');

        // Register package Artisan commands.
        $this->commands([
            LaravelDockerizeCommand::class,
            SecretGeneratorCommand::class,
            DockerPortsCommand::class,
            RotatePasswordCommand::class
        ]);
    }
}