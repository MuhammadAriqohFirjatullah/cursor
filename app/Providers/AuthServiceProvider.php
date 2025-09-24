<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\Document;
use App\Policies\DocumentPolicy;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Document::class => DocumentPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Define gates for role-based access
        Gate::define('manage-users', function ($user) {
            return $user->hasRole('Admin');
        });

        Gate::define('manage-documents', function ($user) {
            return $user->hasAnyRole(['Admin', 'Researcher']);
        });

        Gate::define('view-audit-logs', function ($user) {
            return $user->hasAnyRole(['Admin', 'Auditor']);
        });

        Gate::define('upload-documents', function ($user) {
            return $user->hasAnyRole(['Admin', 'Researcher']);
        });

        Gate::define('download-documents', function ($user) {
            return $user->hasAnyRole(['Admin', 'Researcher']);
        });
    }
}
