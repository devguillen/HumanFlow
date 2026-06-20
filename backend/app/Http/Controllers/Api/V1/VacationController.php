<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\VacationResource;
use App\Models\Employee;
use App\Models\Vacation;
use App\Services\VacationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VacationController extends Controller
{
    public function __construct(private readonly VacationService $service) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Vacation::class);

        $query = Vacation::with(['employee.department', 'employee.position', 'entitlement', 'approvalRequest.actions'])
            ->whereHas('employee', fn($q) => $q->where('company_id', auth()->user()->company_id));

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        $vacations = $query->orderByDesc('created_at')
            ->paginate((int) $request->get('per_page', 15));

        return response()->json([
            'data' => VacationResource::collection($vacations->items()),
            'meta' => [
                'current_page' => $vacations->currentPage(),
                'last_page'    => $vacations->lastPage(),
                'per_page'     => $vacations->perPage(),
                'total'        => $vacations->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Vacation::class);

        $request->validate([
            'employee_id' => 'required|integer|exists:employees,id',
            'start_date'  => 'required|date|after:today',
            'end_date'    => 'required|date|after:start_date',
            'days_sold'   => 'nullable|integer|min:0|max:10',
            'notes'       => 'nullable|string|max:500',
        ]);

        $employee = Employee::where('company_id', auth()->user()->company_id)
            ->findOrFail($request->employee_id);

        $vacation = $this->service->request($employee, $request->all());

        return response()->json([
            'message'  => 'Solicitação de férias enviada com sucesso.',
            'vacation' => new VacationResource($vacation),
        ], 201);
    }

    public function show(string $uuid): JsonResponse
    {
        $vacation = Vacation::with([
            'employee.department', 'employee.position',
            'entitlement', 'approvalRequest.actions.actor',
        ])->where('uuid', $uuid)->firstOrFail();

        $this->authorize('view', $vacation);

        return response()->json(['vacation' => new VacationResource($vacation)]);
    }

    public function approveByManager(Request $request, string $uuid): JsonResponse
    {
        $vacation = Vacation::where('uuid', $uuid)->firstOrFail();
        $this->authorize('approve', $vacation);

        $request->validate(['comments' => 'nullable|string|max:500']);

        $vacation = $this->service->approveByManager($vacation, $request->comments ?? '');

        return response()->json(['message' => 'Férias aprovadas pelo gestor.', 'vacation' => new VacationResource($vacation)]);
    }

    public function approveByHr(Request $request, string $uuid): JsonResponse
    {
        $vacation = Vacation::where('uuid', $uuid)->firstOrFail();
        $this->authorize('approve', $vacation);

        $request->validate(['comments' => 'nullable|string|max:500']);

        $vacation = $this->service->approveByHr($vacation, $request->comments ?? '');

        return response()->json(['message' => 'Férias aprovadas pelo RH.', 'vacation' => new VacationResource($vacation)]);
    }

    public function reject(Request $request, string $uuid): JsonResponse
    {
        $vacation = Vacation::where('uuid', $uuid)->firstOrFail();
        $this->authorize('approve', $vacation);

        $request->validate(['reason' => 'required|string|min:10|max:500']);

        $vacation = $this->service->reject($vacation, $request->reason);

        return response()->json(['message' => 'Férias rejeitadas.', 'vacation' => new VacationResource($vacation)]);
    }

    public function calendar(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Vacation::class);

        $request->validate([
            'year'  => 'required|integer|min:2000|max:2100',
            'month' => 'required|integer|min:1|max:12',
        ]);

        return response()->json([
            'calendar' => $this->service->getCalendar(
                auth()->user()->company_id,
                (int) $request->year,
                (int) $request->month
            ),
        ]);
    }

    public function entitlements(Request $request): JsonResponse
    {
        $employeeId = $request->employee_id ?? auth()->user()->employee?->id;

        $entitlements = \App\Models\VacationEntitlement::where('employee_id', $employeeId)
            ->orderByDesc('acquisition_start')
            ->get()
            ->map(fn($e) => [
                'id'                  => $e->id,
                'acquisition_start'   => $e->acquisition_start->format('d/m/Y'),
                'acquisition_end'     => $e->acquisition_end->format('d/m/Y'),
                'concession_deadline' => $e->concession_deadline->format('d/m/Y'),
                'days_entitled'       => $e->days_entitled,
                'days_taken'          => $e->days_taken,
                'days_sold'           => $e->days_sold,
                'days_balance'        => $e->days_balance,
                'status'              => $e->status,
                'is_expired'          => $e->isExpired(),
            ]);

        return response()->json(['entitlements' => $entitlements]);
    }
}
