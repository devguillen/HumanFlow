<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\ApprovalAction;
use App\Models\ApprovalRequest;
use App\Models\User;
use App\Models\WorkflowDefinition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class WorkflowService
{
    public function startWorkflow(Model $approvable, string $type, User $requester): ApprovalRequest
    {
        $definition = WorkflowDefinition::where('company_id', $requester->company_id)
            ->where('type', $type)
            ->where('is_active', true)
            ->first();

        $steps = $definition?->steps ?? $this->getDefaultSteps($type);

        $request = ApprovalRequest::create([
            'uuid'                    => Str::uuid(),
            'company_id'              => $requester->company_id,
            'workflow_definition_id'  => $definition?->id,
            'approvable_type'         => get_class($approvable),
            'approvable_id'           => $approvable->id,
            'requested_by'            => $requester->id,
            'type'                    => $type,
            'title'                   => $this->buildTitle($approvable, $type),
            'description'             => $this->buildDescription($approvable, $type),
            'current_step'            => 0,
            'steps_data'              => $steps,
            'status'                  => 'pending',
        ]);

        $this->createActions($request, $steps, $requester->company_id);

        return $request;
    }

    public function advanceWorkflow(
        ?ApprovalRequest $request,
        User $actor,
        string $action,
        string $comments = ''
    ): ?ApprovalRequest {
        if (!$request) return null;

        $currentAction = ApprovalAction::where('request_id', $request->id)
            ->where('step', $request->current_step)
            ->where('status', 'pending')
            ->firstOrFail();

        $currentAction->update([
            'actor_id'  => $actor->id,
            'action'    => $action,
            'comments'  => $comments,
            'acted_at'  => now(),
            'status'    => 'completed',
        ]);

        $nextStep = $request->current_step + 1;
        $totalSteps = count($request->steps_data ?? []);

        if ($nextStep < $totalSteps) {
            $request->update([
                'current_step' => $nextStep,
                'status'       => 'in_review',
            ]);
        } else {
            $request->update([
                'status'       => $action === 'approved' ? 'approved' : 'rejected',
                'completed_at' => now(),
            ]);
        }

        return $request->refresh();
    }

    public function completeWorkflow(
        ?ApprovalRequest $request,
        User $actor,
        string $action,
        string $comments = ''
    ): void {
        if (!$request) return;

        ApprovalAction::where('request_id', $request->id)
            ->where('status', 'pending')
            ->update([
                'actor_id' => $actor->id,
                'action'   => $action,
                'comments' => $comments,
                'acted_at' => now(),
                'status'   => 'completed',
            ]);

        $request->update([
            'status'       => $action === 'approved' ? 'approved' : 'rejected',
            'completed_at' => now(),
            'rejection_reason' => $action === 'rejected' ? $comments : null,
        ]);
    }

    private function createActions(ApprovalRequest $request, array $steps, int $companyId): void
    {
        foreach ($steps as $index => $step) {
            ApprovalAction::create([
                'request_id'    => $request->id,
                'actor_id'      => $this->resolveApprover($step['role'], $companyId),
                'step'          => $index,
                'role_required' => $step['role'],
                'status'        => $index === 0 ? 'pending' : 'pending',
            ]);
        }
    }

    private function resolveApprover(string $role, int $companyId): ?int
    {
        return User::whereHas('roles', fn($q) => $q->where('name', $role))
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->value('id');
    }

    private function getDefaultSteps(string $type): array
    {
        return config("humanflow.approval_workflow.types.{$type}", []) === []
            ? [['role' => 'hr', 'label' => 'Aprovação RH']]
            : array_map(fn($role) => ['role' => $role, 'label' => "Aprovação {$role}"],
                config("humanflow.approval_workflow.types.{$type}", ['hr']));
    }

    private function buildTitle(Model $approvable, string $type): string
    {
        return match($type) {
            'vacation' => "Férias - " . ($approvable->employee?->display_name ?? 'Funcionário'),
            default    => Str::title(str_replace('_', ' ', $type)),
        };
    }

    private function buildDescription(Model $approvable, string $type): string
    {
        return match($type) {
            'vacation' => sprintf(
                "Solicitação de férias de %s a %s (%d dias úteis).",
                $approvable->start_date->format('d/m/Y'),
                $approvable->end_date->format('d/m/Y'),
                $approvable->working_days
            ),
            default => '',
        };
    }
}
