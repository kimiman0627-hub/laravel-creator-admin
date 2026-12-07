<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // 개발 중 N+1 쿼리를 바로 잡아내도록 지연 로딩 금지
        Model::preventLazyLoading(! $this->app->isProduction());
    }
}
