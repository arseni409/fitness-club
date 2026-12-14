<?php

namespace Tests\Feature;

use App\Filament\Resources\Clients\Pages\ListClients;
use App\Filament\Resources\ClientTrainings\Pages\ListClientTrainings;
use App\Filament\Resources\Memberships\Pages\ListMemberships;
use App\Filament\Resources\Trainings\Pages\ListTrainings;
use App\Models\Client;
use App\Models\Membership;
use App\Models\Training;
use App\Models\User;
use App\Services\EnrollmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_dashboard_and_resource_pages(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();

        $this->actingAs($user);

        $this->get('/admin')->assertOk();
        $this->get('/admin/clients')->assertOk();
        $this->get('/admin/clients/create')->assertOk();
        $this->get('/admin/clients/'.$client->id.'/edit')->assertOk();
        $this->get('/admin/memberships')->assertOk();
        $this->get('/admin/trainings')->assertOk();
        $this->get('/admin/client-trainings')->assertOk();
    }

    public function test_client_table_renders_records(): void
    {
        $user = User::factory()->create();
        $clients = Client::factory()->count(3)->create();

        $this->actingAs($user);

        Livewire::test(ListClients::class)
            ->assertOk()
            ->assertCanSeeTableRecords($clients);
    }

    public function test_all_resource_tables_render_records(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();
        $membership = Membership::factory()->active()->create(['client_id' => $client->id]);
        $training = Training::factory()->create(['starts_at' => now()->addDays(2)]);
        $enrollment = app(EnrollmentService::class)->enroll($client, $training);

        $this->actingAs($user);

        Livewire::test(ListClients::class)->assertOk()->assertCanSeeTableRecords([$client]);
        Livewire::test(ListMemberships::class)->assertOk()->assertCanSeeTableRecords([$membership]);
        Livewire::test(ListTrainings::class)->assertOk()->assertCanSeeTableRecords([$training]);
        Livewire::test(ListClientTrainings::class)->assertOk()->assertCanSeeTableRecords([$enrollment]);
    }
}
