<?php

namespace Tests\Feature;

use App\Models\Organizer;
use App\Models\User;
use Database\Seeders\GelangSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizerTest extends TestCase
{
    use RefreshDatabase;

    private function daftar(User $user, string $name): Organizer
    {
        $this->actingAs($user)->post('/organizer/register', [
            'name' => $name, 'pic_name' => 'Sari', 'contact_email' => 'sari@example.test',
            'contact_phone' => '081234567890', 'agree' => true,
        ])->assertRedirect('/organizer');

        return $user->managedOrganizer();
    }

    public function test_daftar_berstatus_pending_dan_data_terpisah(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $orgA = $this->daftar($a, 'Org A');
        $orgB = $this->daftar($b, 'Org B');

        $this->assertSame('pending', $orgA->status->value);
        $this->assertTrue($a->can('update', $orgA));
        $this->assertFalse($a->can('update', $orgB));
    }

    public function test_server_key_terenkripsi_dan_tidak_dikirim_ke_browser(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $org = $this->daftar($user, 'Org A');

        $this->put('/organizer/settings', [
            'pic_name' => 'Sari', 'contact_email' => 'sari@example.test',
            'contact_phone' => '081234567890', 'midtrans_server_key' => 'kunci-rahasia-123',
        ])->assertSessionHasNoErrors();

        $this->assertNotSame('kunci-rahasia-123', $org->fresh()->getRawOriginal('midtrans_server_key'));
        $this->get('/organizer/settings')->assertOk()->assertDontSee('kunci-rahasia-123');
    }

    public function test_hanya_super_admin_dan_konser_nonaktif_disembunyikan(): void
    {
        $this->withoutVite();
        $this->seed(GelangSeeder::class);
        $org = Organizer::where('slug', 'kolektif-nada')->firstOrFail();
        $slug = $org->concerts()->value('slug');
        $user = User::factory()->create();

        $this->actingAs($user)->post("/admin/organizers/{$org->id}/disable")->assertForbidden();
        $this->get("/concerts/{$slug}")->assertOk();

        $user->forceFill(['is_super_admin' => true])->save();
        $this->post("/admin/organizers/{$org->id}/disable")->assertRedirect();
        $this->get("/concerts/{$slug}")->assertNotFound();
    }
}
