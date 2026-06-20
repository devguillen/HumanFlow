<?php

use App\Http\Controllers\Api\V1\AuditController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DepartmentController;
use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\EvaluationController;
use App\Http\Controllers\Api\V1\PositionController;
use App\Http\Controllers\Api\V1\VacationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| HumanFlow API v1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // ─── Auth (public) ────────────────────────────────────────────────────
    Route::prefix('auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:' . config('humanflow.rate_limit.login', 5) . ',1');
    });

    // ─── Health check ────────────────────────────────────────────────────
    Route::get('/health', fn() => response()->json([
        'status'  => 'ok',
        'version' => config('humanflow.version'),
        'time'    => now()->toIso8601String(),
    ]));

    // ─── Authenticated routes ─────────────────────────────────────────────
    Route::middleware(['auth:sanctum', 'company', 'locale'])
        ->group(function () {

            // Auth
            Route::get('/auth/me', [AuthController::class, 'me']);
            Route::post('/auth/logout', [AuthController::class, 'logout']);
            Route::post('/auth/refresh', [AuthController::class, 'refresh']);

            // Dashboard
            Route::get('/dashboard', [DashboardController::class, 'executive']);

            // ── Employees ─────────────────────────────────────────────────
            Route::prefix('employees')->group(function () {
                Route::get('/',                    [EmployeeController::class, 'index']);
                Route::post('/',                   [EmployeeController::class, 'store']);
                Route::get('/org-chart',           [EmployeeController::class, 'orgChart']);
                Route::get('/dashboard',           [EmployeeController::class, 'dashboard']);
                Route::get('/{uuid}',              [EmployeeController::class, 'show']);
                Route::put('/{uuid}',              [EmployeeController::class, 'update']);
                Route::patch('/{uuid}',            [EmployeeController::class, 'update']);
                Route::post('/{uuid}/terminate',   [EmployeeController::class, 'terminate']);
                Route::get('/{uuid}/history',      [EmployeeController::class, 'history']);
            });

            // ── Positions ─────────────────────────────────────────────────
            Route::prefix('positions')->group(function () {
                Route::get('/',        [PositionController::class, 'index']);
                Route::post('/',       [PositionController::class, 'store']);
                Route::get('/{id}',    [PositionController::class, 'show']);
                Route::put('/{id}',    [PositionController::class, 'update']);
                Route::delete('/{id}', [PositionController::class, 'destroy']);
            });

            // ── Departments ───────────────────────────────────────────────
            Route::prefix('departments')->group(function () {
                Route::get('/tree',     [DepartmentController::class, 'tree']);
                Route::get('/',         [DepartmentController::class, 'index']);
                Route::post('/',        [DepartmentController::class, 'store']);
                Route::get('/{id}',     [DepartmentController::class, 'show']);
                Route::put('/{id}',     [DepartmentController::class, 'update']);
                Route::delete('/{id}',  [DepartmentController::class, 'destroy']);
            });

            // ── Vacations ─────────────────────────────────────────────────
            Route::prefix('vacations')->group(function () {
                Route::get('/',                             [VacationController::class, 'index']);
                Route::post('/',                            [VacationController::class, 'store']);
                Route::get('/calendar',                     [VacationController::class, 'calendar']);
                Route::get('/entitlements',                 [VacationController::class, 'entitlements']);
                Route::get('/{uuid}',                       [VacationController::class, 'show']);
                Route::post('/{uuid}/approve/manager',      [VacationController::class, 'approveByManager']);
                Route::post('/{uuid}/approve/hr',           [VacationController::class, 'approveByHr']);
                Route::post('/{uuid}/reject',               [VacationController::class, 'reject']);
            });

            // ── Evaluations ───────────────────────────────────────────────
            Route::prefix('evaluations')->group(function () {
                Route::prefix('cycles')->group(function () {
                    Route::get('/',                     [EvaluationController::class, 'indexCycles']);
                    Route::post('/',                    [EvaluationController::class, 'storeCycle']);
                    Route::post('/{id}/activate',       [EvaluationController::class, 'activateCycle']);
                    Route::get('/{id}/summary',         [EvaluationController::class, 'summary']);
                });
                Route::get('/',                        [EvaluationController::class, 'index']);
                Route::post('/{uuid}/submit',          [EvaluationController::class, 'submit']);
            });

            // ── Documents ─────────────────────────────────────────────────
            Route::prefix('documents')->group(function () {
                Route::get('/categories',     [DocumentController::class, 'categories']);
                Route::get('/',               [DocumentController::class, 'index']);
                Route::post('/',              [DocumentController::class, 'store']);
                Route::get('/{uuid}',         [DocumentController::class, 'show']);
                Route::get('/{uuid}/download',[DocumentController::class, 'download']);
                Route::post('/{uuid}/sign',   [DocumentController::class, 'sign']);
                Route::delete('/{uuid}',      [DocumentController::class, 'destroy']);
            });

            // ── Audit Logs ────────────────────────────────────────────────
            Route::get('/audit', [AuditController::class, 'index']);

            // ── Notifications ─────────────────────────────────────────────
            Route::prefix('notifications')->group(function () {
                Route::get('/', fn(Request $r) => response()->json([
                    'notifications' => $r->user()->notifications()->latest()->paginate(20),
                    'unread_count'  => $r->user()->unreadNotifications()->count(),
                ]));
                Route::post('/mark-all-read', fn(Request $r) => tap(
                    $r->user()->unreadNotifications->markAsRead(),
                    fn() => response()->json(['message' => 'Notificações marcadas como lidas.'])
                ));
                Route::post('/{id}/read', fn(Request $r, $id) => tap(
                    $r->user()->notifications()->findOrFail($id)->markAsRead(),
                    fn() => response()->json(['message' => 'Notificação lida.'])
                ));
            });
        });
});
