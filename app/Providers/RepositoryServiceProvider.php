<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Repositories\RepositoryInterface;
use App\Repositories\BaseRepository;
use App\Repositories\QuestionRepository;
use App\Repositories\CardRepository;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Bind specific repositories if needed, or just rely on dependency injection of the classes directly.
        // Ideally, we bind an interface to an implementation, but here we are using concrete classes extending BaseRepository.
        // If we wanted to inject `QuestionRepositoryInterface`, we would bind it here.
        // For now, just registering the provider is enough if we inject the concrete classes.
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
