<?php

namespace App\Services;

use App\Models\Asignacion;
use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Models\UsuarioAsignacion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TicketCreationService
{
    private TicketAssignmentService $assignmentService;

    public function __construct(TicketAssignmentService $assignmentService)
    {
        $this->assignmentService = $assignmentService;
    }

    public function create(
        string $solicitanteCi,
        string $asunto,
        string $descripcion,
        string $prioridadCodigo,
        int $categoriaId
    ): Ticket {
        $codigo = Ticket::generarSiguienteCodigo();

        DB::beginTransaction();
        try {
            $ticket = Ticket::create([
                'codigo'              => $codigo,
                'asunto'              => $asunto,
                'descripcion'         => $descripcion,
                'solicitante_ci'      => $solicitanteCi,
                'prioridad_codigo'    => $prioridadCodigo,
                'estado'              => 'EN_ESPERA',
                'tecnico_asignado_ci' => null,
            ]);

            $ticket->categorias()->attach($categoriaId);

            $agent = $this->assignmentService->assign($ticket);
            $rationale = $agent?->assignment_rationale ?? null;

            if ($agent) {
                $this->registerAutomaticAssignment($ticket, $agent, $rationale);
            }

            TicketHistory::create([
                'ticket_codigo'   => $ticket->codigo,
                'usuario_ci'      => $solicitanteCi,
                'estado_anterior' => null,
                'estado_nuevo'    => 'open',
                'comentarios'     => $this->describeAssignment($agent, $rationale),
            ]);

            DB::commit();
        } catch (\Throwable $error) {
            DB::rollBack();
            throw $error;
        }

        $ticket->load('assignee', 'categorias', 'prioridad', 'creator');
        $this->notifyTicketCreated($ticket);

        return $ticket;
    }

    private function registerAutomaticAssignment(Ticket $ticket, $agent, ?array $rationale): void
    {
        $now = now();
        $asignacion = Asignacion::create([
            'ticket_codigo'        => $ticket->codigo,
            'estado'               => Asignacion::ESTADO_APROBADA,
            'tipo_origen'          => Asignacion::TIPO_AUTOMATICA,
            'motivo_solicitud'     => $rationale
                ? 'Asignación automática multi-criterio: ' . $rationale['summary']
                : 'Asignación técnica automática al crear el ticket.',
            'motivo_resolucion'    => null,
            'cargo_origen_codigo'  => null,
            'cargo_destino_codigo' => $agent->cargo_codigo,
            'fecha_creacion'       => $now,
            'fecha_resolucion'     => $now,
        ]);
        $asignacion->registrarParticipante($agent->ci, UsuarioAsignacion::ROL_TECNICO_DESTINO, $now);
    }

    private function describeAssignment($agent, ?array $rationale): string
    {
        if (!$agent) {
            return 'Ticket derivado a la cola general (sin técnicos disponibles).';
        }
        if ($rationale) {
            return "Ticket asignado automáticamente a {$agent->name} ({$agent->email}). " . $rationale['summary'];
        }
        return "Ticket asignado automáticamente a {$agent->email}.";
    }

    private function notifyTicketCreated(Ticket $ticket): void
    {
        app()->terminating(function () use ($ticket) {
            try {
                app(NotificationService::class)->notifyTicketCreated($ticket);
            } catch (\Throwable $error) {
                Log::warning('Error al emitir notificaciones de creación de ticket: ' . $error->getMessage());
            }
        });
    }
}
