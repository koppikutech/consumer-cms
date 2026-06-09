<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        //'App\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        //
        $this->app->auth->provider('custom', function ($app, array $config) {
            return new UserProvider($app['hash'], $config['model']);
        });

        Gate::define('view-logs', function ($user) {
            // Modify this condition based on your needs
            return $user->email === 'superadmin@gmail.com';
        });
    }
}
