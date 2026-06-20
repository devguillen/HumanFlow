<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Position;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PositionController extends Controller
{
    private const LEVELS = ['junior', 'pleno', 'senior', 'lead', 'coordinator', 'manager', 'director', 'c_level'];

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Position::class);

        $positions = Position::with('department:id,name')
            ->where('company_id', auth()->user()->company_id)
            ->when($request->level, fn($q) => $q->where('level', $request->level))
            ->when($request->filled('active'), fn($q) => $q->where('is_active', (bool) $request->active))
            ->orderBy('title')
            ->paginate((int) $request->get('per_page', 50));

        return response()->json([
            'data' => $positions->items(),
            'meta' => ['total' => $positions->total()],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Position::class);

        $data = $request->validate([
            'title'         => 'required|string|max:100',
            'code'          => 'nullable|string|max:20',
            'description'   => 'nullable|string|max:1000',
            'requirements'  => 'nullable|string|max:2000',
            'level'         => ['required', 'string', Rule::in(self::LEVELS)],
            'base_salary'   => 'nullable|numeric|min:0',
            'salary_min'    => 'nullable|numeric|min:0',
            'salary_max'    => 'nullable|numeric|min:0|gte:salary_min',
            'department_id' => 'nullable|integer|exists:departments,id',
            'cbo_code'      => 'nullable|string|max:10',
            'is_active'     => 'boolean',
        ]);

        $data['company_id'] = auth()->user()->company_id;
        $data['uuid']       = Str::uuid();

        $position = Position::create($data);

        return response()->json([
            'message'  => 'Cargo criado com sucesso.',
            'position' => $position->load('department:id,name'),
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $position = Position::with(['department:id,name', 'employees'])
            ->where('company_id', auth()->user()->company_id)
            ->findOrFail($id);

        $this->authorize('view', $position);

        return response()->json(['position' => $position]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $position = Position::where('company_id', auth()->user()->company_id)->findOrFail($id);
        $this->authorize('update', $position);

        $data = $request->validate([
            'title'         => 'sometimes|string|max:100',
            'code'          => 'nullable|string|max:20',
            'description'   => 'nullable|string|max:1000',
            'requirements'  => 'nullable|string|max:2000',
            'level'         => ['sometimes', 'string', Rule::in(self::LEVELS)],
            'base_salary'   => 'nullable|numeric|min:0',
            'salary_min'    => 'nullable|numeric|min:0',
            'salary_max'    => 'nullable|numeric|min:0',
            'department_id' => 'nullable|integer|exists:departments,id',
            'cbo_code'      => 'nullable|string|max:10',
            'is_active'     => 'boolean',
        ]);

        $position->update($data);

        return response()->json([
            'message'  => 'Cargo atualizado com sucesso.',
            'position' => $position->fresh('department:id,name'),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $position = Position::where('company_id', auth()->user()->company_id)->findOrFail($id);
        $this->authorize('delete', $position);

        if ($position->employees()->exists()) {
            return response()->json(['message' => 'Não é possível excluir cargo com funcionários vinculados.'], 422);
        }

        $position->delete();

        return response()->json(['message' => 'Cargo excluído com sucesso.']);
    }
}
