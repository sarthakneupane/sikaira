<?php

namespace App\Providers;

use App\Models\Examination;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('admin.partials.quick-links', function (ViewContract $view): void {
            $view->with('quickExaminations', Examination::visible()->orderBy('display_order')->orderBy('id')->limit(5)->get());
        });

        //
    }
}
