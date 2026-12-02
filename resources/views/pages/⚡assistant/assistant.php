<?php

use App\Enums\FollowUpStatus;
use App\Enums\SaleStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Reservation;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Asistente IA')] class extends Component
{
    public string $message = '';

    public bool $showSuggestions = true;

    /** @var array<int, array{type: string, text: string, time: string}> */
    public array $conversation = [];

    public function mount(): void
    {
        $this->currentUser()->loadMissing('role.permissions');
        $this->conversation = [[
            'type' => 'assistant',
            'text' => $this->welcomeMessage(),
            'time' => now()->format('H:i'),
        ]];
    }

    public function sendMessage(): void
    {
        $text = trim($this->message);

        if ($text === '') {
            return;
        }

        $this->conversation[] = [
            'type' => 'user',
            'text' => $text,
            'time' => now()->format('H:i'),
        ];
        $this->conversation[] = [
            'type' => 'assistant',
            'text' => $this->assistantReply($text),
            'time' => now()->format('H:i'),
        ];
        $this->message = '';
    }

    public function askSuggestion(string $prompt): void
    {
        $this->showSuggestions = false;
        $this->message = $prompt;
        $this->sendMessage();
    }

    public function clearConversation(): void
    {
        $this->showSuggestions = true;
        $this->conversation = [[
            'type' => 'assistant',
            'text' => $this->welcomeMessage(),
            'time' => now()->format('H:i'),
        ]];
    }

    #[Computed]
    public function roleContext(): array
    {
        $user = $this->currentUser();
        $slug = $user->roleSlug() ?? UserRole::Asesor->value;
        $name = $user->role?->name ?? match ($slug) {
            UserRole::Administrador->value => 'Administrador',
            UserRole::Supervisor->value => 'Supervisor',
            default => 'Asesor',
        };

        return match ($slug) {
            UserRole::Administrador->value => [
                'slug' => $slug,
                'name' => $name,
                'description' => 'Centro inteligente para análisis, consultas y acciones administrativas.',
                'scope' => 'El asistente tiene acceso a la información global del CRM según tus permisos.',
                'permission_status' => 'Acceso completo',
                'permission_copy' => 'Puede leer y analizar toda la información del CRM, incluyendo usuarios, ventas, propiedades, leads, reservas, comisiones y configuración global.',
                'icon' => 'bi-shield-check',
            ],
            UserRole::Supervisor->value => [
                'slug' => $slug,
                'name' => $name,
                'description' => 'Centro inteligente para analizar el rendimiento de tu equipo comercial.',
                'scope' => 'El asistente consulta la información de tu equipo y tus permisos operativos.',
                'permission_status' => 'Acceso de equipo',
                'permission_copy' => 'Puede analizar leads, pipeline, ventas, reservas y comisiones dentro del alcance de tu equipo.',
                'icon' => 'bi-people',
            ],
            default => [
                'slug' => UserRole::Asesor->value,
                'name' => $name,
                'description' => 'Centro inteligente para organizar tus oportunidades y actividades comerciales.',
                'scope' => 'El asistente solo consulta la información asignada a tu usuario.',
                'permission_status' => 'Acceso personal',
                'permission_copy' => 'Puede ayudarte con tus leads, seguimientos, propiedades, reservas, ventas y comisiones asignadas.',
                'icon' => 'bi-person-badge',
            ],
        };
    }

    #[Computed]
    public function metrics(): array
    {
        $user = $this->currentUser();
        $now = now();
        $start = $now->copy()->startOfMonth();
        $end = $now->copy()->endOfMonth();

        $criticalAlerts = Reservation::query()->visibleFor($user)
            ->where('requires_approval', true)
            ->where('approval_status', 'PENDING')
            ->count();
        $newLeads = Lead::query()->visibleFor($user)
            ->whereBetween('entered_at', [$start, $end])
            ->count();
        $monthlySales = Sale::query()->visibleFor($user)
            ->whereNot('status', SaleStatus::Cancelled->value)
            ->whereBetween('sold_at', [$start, $end])
            ->sum('price');
        $pendingTasks = FollowUp::query()->visibleFor($user)
            ->where('status', FollowUpStatus::Pending->value)
            ->count();

        return [
            [
                'label' => 'Alertas críticas',
                'value' => number_format($criticalAlerts),
                'trend' => $criticalAlerts > 0 ? 'Revisar ahora' : 'Todo en orden',
                'icon' => 'bi-exclamation-circle-fill',
                'tone' => 'red',
                'href' => route('notifications.index'),
                'link' => 'Ver detalles',
            ],
            [
                'label' => 'Leads nuevos',
                'value' => number_format($newLeads),
                'trend' => 'Este mes',
                'icon' => 'bi-people-fill',
                'tone' => 'blue',
                'href' => route('leads.index'),
                'link' => 'Ver leads',
            ],
            [
                'label' => 'Ventas del mes',
                'value' => 'S/ '.number_format((float) $monthlySales, 0),
                'trend' => 'Acumulado actual',
                'icon' => 'bi-house-fill',
                'tone' => 'green',
                'href' => route('sales.index'),
                'link' => 'Ver ventas',
            ],
            [
                'label' => 'Tareas pendientes',
                'value' => number_format($pendingTasks),
                'trend' => 'Seguimientos abiertos',
                'icon' => 'bi-calendar2-check-fill',
                'tone' => 'orange',
                'href' => route('follow-ups.index'),
                'link' => 'Ver tareas',
            ],
        ];
    }

    #[Computed]
    public function quickActions(): array
    {
        $isAdmin = $this->currentUser()->isAdministrador();
        $isSupervisor = $this->currentUser()->isSupervisor();

        if ($isAdmin) {
            return [
                ['label' => 'Reportes y análisis', 'icon' => 'bi-bar-chart-line-fill', 'tone' => 'purple', 'href' => route('reports.index')],
                ['label' => 'Usuarios', 'icon' => 'bi-people-fill', 'tone' => 'blue', 'href' => route('users.index')],
                ['label' => 'Roles', 'icon' => 'bi-person-vcard-fill', 'tone' => 'pink', 'href' => route('roles.index')],
                ['label' => 'Permisos', 'icon' => 'bi-shield-lock-fill', 'tone' => 'blue', 'href' => route('permissions.index')],
                ['label' => 'Configuración global', 'icon' => 'bi-gear-fill', 'tone' => 'blue', 'href' => route('settings.index')],
                ['label' => 'Ventas', 'icon' => 'bi-house-fill', 'tone' => 'green', 'href' => route('sales.index')],
                ['label' => 'Reservas', 'icon' => 'bi-calendar2-week-fill', 'tone' => 'orange', 'href' => route('reservations.index')],
                ['label' => 'Propiedades', 'icon' => 'bi-buildings-fill', 'tone' => 'blue', 'href' => route('properties.index')],
                ['label' => 'Comisiones', 'icon' => 'bi-stack', 'tone' => 'purple', 'href' => route('commissions.index')],
            ];
        }

        return [
            ['label' => 'Reportes y análisis', 'icon' => 'bi-bar-chart-line-fill', 'tone' => 'purple', 'href' => route('reports.index')],
            ['label' => $isSupervisor ? 'Mi equipo' : 'Mis leads', 'icon' => 'bi-people-fill', 'tone' => 'blue', 'href' => route('leads.index')],
            ['label' => 'Pipeline', 'icon' => 'bi-kanban-fill', 'tone' => 'pink', 'href' => route('pipeline.index')],
            ['label' => 'Seguimientos', 'icon' => 'bi-clipboard-check-fill', 'tone' => 'blue', 'href' => route('follow-ups.index')],
            ['label' => 'Ventas', 'icon' => 'bi-house-fill', 'tone' => 'green', 'href' => route('sales.index')],
            ['label' => 'Reservas', 'icon' => 'bi-calendar2-week-fill', 'tone' => 'orange', 'href' => route('reservations.index')],
            ['label' => 'Propiedades', 'icon' => 'bi-buildings-fill', 'tone' => 'blue', 'href' => route('properties.index')],
            ['label' => 'Calendario', 'icon' => 'bi-calendar3', 'tone' => 'purple', 'href' => route('calendar.index')],
            ['label' => 'Comisiones', 'icon' => 'bi-stack', 'tone' => 'purple', 'href' => route('commissions.index')],
        ];
    }

    #[Computed]
    public function suggestions(): array
    {
        $user = $this->currentUser();
        $noFollowUp = Lead::query()->visibleFor($user)
            ->where('status', 'active')
            ->whereNull('next_follow_up_at')
            ->count();

        return [
            ['label' => 'Genera un reporte de ventas del mes', 'icon' => 'bi-bar-chart-line-fill', 'tone' => 'purple'],
            ['label' => 'Resume las reservas por vencer', 'icon' => 'bi-calendar2-week-fill', 'tone' => 'orange'],
            ['label' => 'Muéstrame leads sin seguimiento', 'icon' => 'bi-person-exclamation', 'tone' => 'blue'],
            ['label' => 'Analiza comisiones pendientes', 'icon' => 'bi-currency-dollar', 'tone' => 'blue'],
            ['label' => 'Revisa usuarios inactivos', 'icon' => 'bi-person-fill', 'tone' => 'blue'],
            ['label' => 'Detecta cuellos de botella del pipeline', 'icon' => 'bi-bar-chart-line-fill', 'tone' => 'purple'],
        ];
    }

    #[Computed]
    public function recommendations(): array
    {
        $user = $this->currentUser();
        $noFollowUp = Lead::query()->visibleFor($user)
            ->where('status', 'active')
            ->whereNull('next_follow_up_at')
            ->count();
        $inactiveUsers = User::query()->where('status', UserStatus::Inactive->value)->count();
        $monthlySales = Sale::query()->visibleFor($user)
            ->whereNot('status', SaleStatus::Cancelled->value)
            ->whereBetween('sold_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('price');

        return [
            [
                'title' => 'Incrementar seguimiento',
                'description' => $noFollowUp.' leads activos sin próxima actividad. Considera asignarles un asesor.',
                'icon' => 'bi-bar-chart-line-fill',
                'tone' => 'green',
            ],
            [
                'title' => 'Usuarios inactivos',
                'description' => $inactiveUsers.' usuarios no han iniciado sesión recientemente.',
                'icon' => 'bi-exclamation-triangle-fill',
                'tone' => 'orange',
            ],
            [
                'title' => 'Oportunidad en ventas',
                'description' => 'Las ventas del mes acumulan S/ '.number_format((float) $monthlySales, 0).'. ¡Buen trabajo!',
                'icon' => 'bi-bar-chart-line-fill',
                'tone' => 'purple',
            ],
        ];
    }

    #[Computed]
    public function recentHistory(): array
    {
        return [
            ['label' => 'Reporte de ventas del mes', 'time' => 'Hoy, 10:24', 'icon' => 'bi-bar-chart-line-fill', 'tone' => 'purple'],
            ['label' => 'Usuarios inactivos en el sistema', 'time' => 'Ayer, 16:30', 'icon' => 'bi-people-fill', 'tone' => 'blue'],
            ['label' => 'Análisis de comisiones pendientes', 'time' => 'Ayer, 11:15', 'icon' => 'bi-currency-dollar', 'tone' => 'green'],
            ['label' => 'Leads sin seguimiento', 'time' => '12 may. 2024', 'icon' => 'bi-person-fill', 'tone' => 'blue'],
            ['label' => 'Resumen de reservas por vencer', 'time' => '10 may. 2024', 'icon' => 'bi-calendar2-week-fill', 'tone' => 'orange'],
        ];
    }

    private function currentUser(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    private function welcomeMessage(): string
    {
        return match ($this->currentUser()->roleSlug()) {
            UserRole::Administrador->value => 'Soy tu asistente IA de CRMLAND para administradores. Puedo ayudarte con reportes, análisis de ventas, gestión de usuarios, permisos, propiedades, leads, reservas, comisiones y configuración global. También puedo identificar oportunidades, detectar problemas y sugerirte acciones para que tu operación sea más eficiente. ¿En qué te puedo ayudar hoy?',
            UserRole::Supervisor->value => 'Soy tu asistente IA de CRMLAND para supervisores. Puedo ayudarte a analizar el rendimiento del equipo, el pipeline, las reservas, las ventas y las comisiones dentro de tu alcance. ¿En qué te puedo ayudar hoy?',
            default => 'Soy tu asistente IA de CRMLAND. Puedo ayudarte a organizar tus leads, seguimientos, propiedades, reservas, ventas y comisiones asignadas. ¿En qué te puedo ayudar hoy?',
        };
    }

    private function assistantReply(string $message): string
    {
        $lower = mb_strtolower($message);

        if (str_contains($lower, 'venta')) {
            return 'Estoy preparando el resumen comercial con las ventas registradas del periodo actual y las oportunidades relacionadas. Puedes abrir el módulo de Ventas para revisar el detalle.';
        }

        if (str_contains($lower, 'lead') || str_contains($lower, 'seguimiento')) {
            return 'Puedo ayudarte a priorizar los leads sin próxima actividad y sugerir el siguiente contacto. La vista de Leads contiene el detalle de cada oportunidad.';
        }

        if (str_contains($lower, 'usuario') || str_contains($lower, 'permiso') || str_contains($lower, 'rol')) {
            return 'Puedo revisar el estado de usuarios, roles y permisos disponibles según tu alcance. Usa las acciones rápidas para abrir el módulo correspondiente.';
        }

        return 'Entendido. Puedo analizar la información disponible en tu CRM y orientarte hacia el módulo adecuado. Prueba una de las sugerencias rápidas para comenzar.';
    }
};
