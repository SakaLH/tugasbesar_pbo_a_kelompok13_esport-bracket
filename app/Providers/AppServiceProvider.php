<?php

namespace App\Providers;

use App\Repositories\DatabaseMatchRepository;
use App\Repositories\MatchRepository;
use App\Services\MatchService;
use App\Strategy\GroupStagePointRule;
use App\Strategy\PlayoffBonusPointRule;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Padanan @Repository / @Component / @Service + constructor injection di Spring Boot
        $this->app->bind(MatchRepository::class, DatabaseMatchRepository::class);

        $this->app->tag([GroupStagePointRule::class, PlayoffBonusPointRule::class], 'standings.rules');

        $this->app->bind(MatchService::class, fn ($app) => new MatchService(
            $app->make(MatchRepository::class),
            $app->tagged('standings.rules'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
