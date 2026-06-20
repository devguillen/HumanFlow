<?php

namespace App\Providers;

use App\Models\ApprovalRequest;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Document;
use App\Models\Employee;
use App\Models\Vacation;
use App\Policies\DocumentPolicy;
use App\Policies\EmployeePolicy;
use App\Policies\VacationPolicy;
use App\Repositories\Contracts\EmployeeRepositoryInterface;
use App\Repositories\Eloquent\EmployeeRepository;
use App\Services\AuditService;
use App\Services\DashboardService;
use App\Services\EmployeeService;
use App\Services\VacationService;
use App\Services\WorkflowService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Repository bindings
        $this->app->bind(EmployeeRepositoryInterface::class, EmployeeRepository::class);

        // Service bindings (explicit for clarity)
        $this->app->singleton(AuditService::class);
        $this->app->singleton(WorkflowService::class);
        $this->app->singleton(EmployeeService::class, function ($app) {
            return new EmployeeService(
                $app->make(EmployeeRepositoryInterface::class),
                $app->make(AuditService::class),
            );
        });
        $this->app->singleton(VacationService::class, function ($app) {
            return new VacationService(
                $app->make(AuditService::class),
                $app->make(WorkflowService::class),
            );
        });
        $this->app->singleton(DashboardService::class, function ($app) {
            return new DashboardService($app->make(EmployeeRepositoryInterface::class));
        });
    }

    public function boot(): void
    {
        // Policies
        Gate::policy(Employee::class, EmployeePolicy::class);
        Gate::policy(Vacation::class, VacationPolicy::class);
        Gate::policy(Document::class, DocumentPolicy::class);

        // Audit log policy
        Gate::define('view', function ($user, $model) {
            if ($model === AuditLog::class) {
                return $user->hasPermissionTo('audit.view');
            }
            return null;
        });

        // Admins bypass all policies
        Gate::before(function ($user, $ability) {
            if ($user->hasRole('admin')) return true;
        });
    }
}
