<?php

namespace Tests\Feature\Dashboard;

use PHPUnit\Framework\Attributes\Test;

class BoardExtrasTest extends DashboardTestCase
{
    #[Test]
    public function the_extra_cards_read_the_database_and_show_empty_states(): void
    {
        $b = $this->board();
        $this->assertSame(0, $b['heatmap']['total']);
        $this->assertSame([], $b['utilisation']);
        $this->dashboard()->assertOk()->assertSee('When requests come in')->assertSee('Technicians now');
    }

    #[Test]
    public function a_request_in_the_range_fills_the_heatmap_and_the_technician_board(): void
    {
        $this->sr('in_progress', ['assigned_tech_user_id' => $this->u['field_technician']->id, 'created_at' => $this->at('2026-11-18 10:30')]);
        $b = $this->board();
        $this->assertSame(1, $b['heatmap']['total']);
        $this->assertNotNull($b['heatmap']['busiest']);
        $this->assertContains('On site', array_column($b['technicians'], 'state'));
    }
}
