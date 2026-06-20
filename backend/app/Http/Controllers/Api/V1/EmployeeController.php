<?php

namespace App\Http\Controllers\Api\V1;

use App\DTOs\Employee\CreateEmployeeDTO;
use App\DTOs\Employee\EmployeeFilterDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\CreateEmployeeRequest;
use App\Http\Requests\Employee\UpdateEmployeeRequest;
use App\Http\Resources\EmployeeCollection;
use App\Http\Resources\EmployeeResource;
use App\Services\EmployeeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    public function __construct(private readonly EmployeeService $service) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', \App\Models\Employee::class);

        $filters  = EmployeeFilterDTO::fromRequest($request->all(), auth()->user()->company_id);
        $perPage  = min((int) $request->get('per_page', 15), 100);
        $employees = $this->service->list($filters, $perPage);

        return response()->json(new EmployeeCollection($employees));
    }

    public function store(CreateEmployeeRequest $request): JsonResponse
    {
        $this->authorize('create', \App\Models\Employee::class);

        $dto      = CreateEmployeeDTO::fromRequest($request->validated(), auth()->user()->company_id);
        $employee = $this->service->create($dto);

        return response()->json([
            'message'  => 'Funcionário cadastrado com sucesso.',
            'employee' => new EmployeeResource($employee),
        ], 201);
    }

    public function show(string $uuid): JsonResponse
    {
        $employee = $this->service->findByUuid($uuid);
        $this->authorize('view', $employee);

        return response()->json(['employee' => new EmployeeResource($employee)]);
    }

    public function update(UpdateEmployeeRequest $request, string $uuid): JsonResponse
    {
        $employee = $this->service->findByUuid($uuid);
        $this->authorize('update', $employee);

        $updated = $this->service->update($uuid, $request->validated());

        return response()->json([
            'message'  => 'Funcionário atualizado com sucesso.',
            'employee' => new EmployeeResource($updated),
        ]);
    }

    public function terminate(Request $request, string $uuid): JsonResponse
    {
        $this->authorize('update', $this->service->findByUuid($uuid));

        $request->validate([
            'termination_date' => 'required|date',
            'reason'           => 'required|string|min:10|max:500',
        ]);

        $employee = $this->service->terminate($uuid, $request->termination_date, $request->reason);

        return response()->json([
            'message'  => 'Funcionário desligado com sucesso.',
            'employee' => new EmployeeResource($employee),
        ]);
    }

    public function orgChart(Request $request): JsonResponse
    {
        $this->authorize('viewAny', \App\Models\Employee::class);
        return response()->json($this->service->getOrgChart(auth()->user()->company_id));
    }

    public function history(string $uuid): JsonResponse
    {
        $employee = $this->service->findByUuid($uuid);
        $this->authorize('view', $employee);

        return response()->json([
            'history' => $employee->history->map(fn($h) => [
                'id'             => $h->id,
                'event_type'     => $h->event_type,
                'event_label'    => $h->event_type_label,
                'title'          => $h->title,
                'description'    => $h->description,
                'previous_data'  => $h->previous_data,
                'new_data'       => $h->new_data,
                'effective_date' => $h->effective_date?->format('d/m/Y'),
                'changed_by'     => $h->changedBy?->name,
            ]),
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $this->authorize('viewAny', \App\Models\Employee::class);
        return response()->json($this->service->getDashboardMetrics(auth()->user()->company_id));
    }
}
