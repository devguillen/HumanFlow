<?php

namespace App\Notifications;

use App\Models\Vacation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VacationStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Vacation $vacation,
        private readonly string $status,
        private readonly string $comments = '',
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $employee  = $this->vacation->employee;
        $startDate = $this->vacation->start_date->format('d/m/Y');
        $endDate   = $this->vacation->end_date->format('d/m/Y');

        $subject = match($this->status) {
            'approved_manager' => "[HumanFlow] Férias aprovadas pelo gestor",
            'approved_hr'      => "[HumanFlow] Férias aprovadas pelo RH",
            'rejected'         => "[HumanFlow] Férias rejeitadas",
            default            => "[HumanFlow] Atualização das suas férias",
        };

        $mail = (new MailMessage)
            ->subject($subject)
            ->greeting("Olá, {$employee->display_name}!")
            ->line("Sua solicitação de férias de **{$startDate}** a **{$endDate}** ({$this->vacation->working_days} dias úteis) foi **" . $this->statusLabel() . "**.");

        if ($this->comments) {
            $mail->line("Comentários: {$this->comments}");
        }

        if ($this->status === 'approved_hr') {
            $mail->line("Suas férias estão confirmadas. Boas férias!")
                 ->line("Lembrando: você tem direito ao abono de {$this->vacation->days_sold} dias convertidos.");
        }

        if ($this->status === 'rejected') {
            $mail->line("Entre em contato com o RH para mais informações.");
        }

        return $mail->action('Ver detalhes', config('app.url') . "/vacations/{$this->vacation->uuid}");
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'       => 'vacation_status',
            'status'     => $this->status,
            'message'    => $this->buildMessage(),
            'vacation_id'=> $this->vacation->id,
            'vacation_uuid' => $this->vacation->uuid,
            'start_date' => $this->vacation->start_date->format('d/m/Y'),
            'end_date'   => $this->vacation->end_date->format('d/m/Y'),
            'comments'   => $this->comments,
        ];
    }

    private function statusLabel(): string
    {
        return match($this->status) {
            'approved_manager' => 'aprovada pelo gestor',
            'approved_hr'      => 'aprovada pelo RH',
            'rejected'         => 'rejeitada',
            'cancelled'        => 'cancelada',
            default            => $this->status,
        };
    }

    private function buildMessage(): string
    {
        $start = $this->vacation->start_date->format('d/m/Y');
        $end   = $this->vacation->end_date->format('d/m/Y');
        return "Férias de {$start} a {$end} foram {$this->statusLabel()}.";
    }
}
