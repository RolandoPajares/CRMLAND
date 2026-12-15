<?php

namespace Database\Seeders;

use App\Enums\UserStatus;
use App\Models\LeadStatus;
use Illuminate\Database\Seeder;

class LeadPipelineStageSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['new', 'Prospectos nuevos', '#38bdf8', 1],
            ['contacted', 'Clientes contactados', '#21a8e3', 2],
            ['follow_up', 'Cliente cualificado', '#32c7b5', 3],
            ['appointment', 'Reunión agendada', '#7864ed', 4],
            ['meeting_completed', 'Reunión concretada', '#7558e8', 5],
            ['separation_paid', 'Separación pagada', '#f2b400', 6],
            ['negotiation', 'Negociaciones activas', '#e99a43', 7],
            ['closed_won', 'Ventas cerradas', '#4caf57', 8],
            ['lost', 'Venta perdida', '#e24b50', 9],
        ] as [$slug, $name, $color, $sortOrder]) {
           
        
        
        LeadStatus::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'color' => $color,
                    'sort_order' => $sortOrder,
                    'status' => UserStatus::Active->value,
                ],
            );
        }
    }
}


