<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\EvaluationCycle;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EvaluationController extends Controller
{
    public function __construct(private readonly AuditService $auditService) {}

    // ─── Cycles ──────────────────────────────────────────────────────────────

    public function indexCycles(Request $request): JsonResponse
    {
        $cycles = EvaluationCycle::withCount('evaluations')
            ->where('company_id', auth()->user()->company_id)
            ->orderByDesc('start_date')
            ->paginate(15);

        return response()->json(['data' => $cycles->items(), 'meta' => ['total' => $cycles->total()]]);
    }

    public function storeCycle(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'         => 'required|string|max:150',
            'description'  => 'nullable|string|max:500',
            'type'         => 'required|in:360,manager,self,peer',
            'start_date'   => 'required|date',
            'end_date'     => 'required|date|after:start_date',
            'deadline'     => 'required|date|after_or_equal:end_date',
            'competencies' => 'nullable|array',
            'competencies.*.name'   => 'required|string',
            'competencies.*.weight' => 'nullable|numeric|min:0|max:100',
        ]);

        $data['company_id'] = auth()->user()->company_id;

        $cycle = EvaluationCycle::create($data);

        return response()->json(['message' => 'Ciclo de avaliação criado.', 'cycle' => $cycle], 201);
    }

    public function activateCycle(int $id): JsonResponse
    {
        $cycle = EvaluationCycle::where('company_id', auth()->user()->company_id)->findOrFail($id);
        $cycle->update(['status' => 'active']);

        return response()->json(['message' => 'Ciclo ativado com sucesso.']);
    }

    // ─── Evaluations ─────────────────────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $evaluations = Evaluation::with(['cycle:id,name,type', 'evaluated.user:id,name', 'evaluator.user:id,name'])
            ->whereHas('cycle', fn($q) => $q->where('company_id', auth()->user()->company_id))
            ->when($request->cycle_id, fn($q) => $q->where('cycle_id', $request->cycle_id))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->evaluated_id, fn($q) => $q->where('evaluated_id', $request->evaluated_id))
            ->when(
                $request->boolean('mine'),
                fn($q) => $q->where('evaluator_id', auth()->user()->employee?->id)
            )
            ->orderByDesc('created_at')
            ->paginate(15);

        return response()->json(['data' => $evaluations->items(), 'meta' => ['total' => $evaluations->total()]]);
    }

    public function submit(Request $request, string $uuid): JsonResponse
    {
        $evaluation = Evaluation::where('uuid', $uuid)
            ->where('evaluator_id', auth()->user()->employee?->id)
            ->firstOrFail();

        if ($evaluation->status === 'submitted') {
            return response()->json(['message' => 'Avaliação já submetida.'], 422);
        }

        $data = $request->validate([
            'scores'       => 'required|array',
            'scores.*'     => 'required|numeric|min:0|max:10',
            'strengths'    => 'nullable|string|max:1000',
            'improvements' => 'nullable|string|max:1000',
            'goals'        => 'nullable|string|max:1000',
            'comments'     => 'nullable|string|max:1000',
        ]);

        $finalScore = array_sum($data['scores']) / count($data['scores']);

        $evaluation->update(array_merge($data, [
            'final_score'  => round($finalScore, 2),
            'status'       => 'submitted',
            'submitted_at' => now(),
        ]));

        $this->auditService->log('evaluation.submitted', 'Evaluation', (string) $evaluation->id);

        return response()->json([
            'message'    => 'Avaliação submetida com sucesso.',
            'evaluation' => $evaluation->fresh(),
        ]);
    }

    public function summary(int $cycleId): JsonResponse
    {
        $cycle = EvaluationCycle::where('company_id', auth()->user()->company_id)->findOrFail($cycleId);

        $evaluations = Evaluation::with(['evaluated:id,full_name', 'evaluated.department:id,name'])
            ->where('cycle_id', $cycleId)
            ->where('status', 'submitted')
            ->get();

        $grouped = $evaluations->groupBy('evaluated_id')->map(function ($evals, $employeeId) {
            $employee   = $evals->first()->evaluated;
            $avgScore   = $evals->avg('final_score');
            return [
                'employee_id'   => $employeeId,
                'employee_name' => $employee->display_name,
                'department'    => $employee->department?->name,
                'avg_score'     => round($avgScore, 2),
                'score_label'   => $this->scoreLabel($avgScore),
                'evaluations'   => $evals->count(),
            ];
        })->sortByDesc('avg_score')->values();

        return response()->json([
            'cycle'             => ['id' => $cycle->id, 'name' => $cycle->name],
            'completion_rate'   => $cycle->completion_rate,
            'results'           => $grouped,
        ]);
    }

    private function scoreLabel(float $score): string
    {
        return match(true) {
            $score >= 9   => 'Excepcional',
            $score >= 7   => 'Acima do Esperado',
            $score >= 5   => 'Dentro do Esperado',
            $score >= 3   => 'Abaixo do Esperado',
            default       => 'Insatisfatório',
        };
    }
}
