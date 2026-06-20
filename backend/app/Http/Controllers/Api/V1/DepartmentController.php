<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DepartmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Department::class);

        $departments = Department::with(['parent:id,name', 'manager:id,name'])
            ->withCount('employees')
            ->where('company_id', auth()->user()->company_id)
            ->when($request->search, fn($q) => $q->where('name', 'ilike', "%{$request->search}%"))
            ->when($request->boolean('active_only', false), fn($q) => $q->active())
            ->when($request->boolean('roots_only', false), fn($q) => $q->roots())
            ->orderBy('name')
            ->paginate((int) $request->get('per_page', 50));

        return response()->json([
            'data' => $departments->items(),
            'meta' => ['total' => $departments->total()],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Department::class);

        $data = $request->validate([
            'name'        => 'required|string|max:100',
            'code'        => [
                'nullable', 'string', 'max:20',
                \Illuminate\Validation\Rule::unique('departments', 'code')
                    ->where('company_id', auth()->user()->company_id)
                    ->whereNull('deleted_at'),
            ],
            'description' => 'nullable|string|max:500',
            'cost_center' => 'nullable|string|max:30',
            'parent_id'   => 'nullable|integer|exists:departments,id',
            'manager_id'  => 'nullable|integer|exists:users,id',
            'is_active'   => 'boolean',
        ]);

        $data['company_id'] = auth()->user()->company_id;
        $data['uuid']       = Str::uuid();

        $department = Department::create($data);

        return response()->json([
            'message'    => 'Departamento criado com sucesso.',
            'department' => $department->load(['parent', 'manager']),
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $department = Department::with(['parent', 'manager', 'children', 'employees.position'])
            ->where('company_id', auth()->user()->company_id)
            ->findOrFail($id);

        $this->authorize('view', $department);

        return response()->json(['department' => $department]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $department = Department::where('company_id', auth()->user()->company_id)->findOrFail($id);
        $this->authorize('update', $department);

        $data = $request->validate([
            'name'        => 'sometimes|string|max:100',
            'code'        => 'nullable|string|max:20',
            'description' => 'nullable|string|max:500',
            'cost_center' => 'nullable|string|max:30',
            'parent_id'   => 'nullable|integer|exists:departments,id',
            'manager_id'  => 'nullable|integer|exists:users,id',
            'is_active'   => 'boolean',
        ]);

        $department->update($data);

        return response()->json([
            'message'    => 'Departamento atualizado com sucesso.',
            'department' => $department->fresh(['parent', 'manager']),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $department = Department::where('company_id', auth()->user()->company_id)->findOrFail($id);
        $this->authorize('delete', $department);

        if ($department->employees()->active()->exists()) {
            return response()->json(['message' => 'Não é possível excluir departamento com funcionários ativos.'], 422);
        }

        $department->delete();

        return response()->json(['message' => 'Departamento excluído com sucesso.']);
    }

    public function tree(): JsonResponse
    {
        $departments = Department::with('allChildren')
            ->where('company_id', auth()->user()->company_id)
            ->active()
            ->roots()
            ->orderBy('name')
            ->get();

        return response()->json(['tree' => $departments]);
    }
}
