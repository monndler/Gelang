<?php

namespace Tests\Feature;

use App\Models\Concert;
use App\Models\Organizer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConcertManageTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $slug, string $status = 'active'): User
    {
        $user = User::factory()->create();
        $org = new Organizer(['name' => $slug, 'slug' => $slug, 'pic_name' => 'A', 'contact_phone' => '081234567890', 'contact_email' => 'a@example.test']);
        $org->forceFill(['status' => $status])->save();
        $org->users()->attach($user->id, ['role' => 'admin']);

        return $user;
    }

    private function buat(User $user): Concert
    {
        $this->actingAs($user)->post('/organizer/concerts', [
            'title' => 'Malam Uji', 'artist' => 'Band Uji', 'venue_name' => 'Aula', 'venue_address' => 'Jalan 1',
            'city' => 'Jakarta', 'timezone' => 'Asia/Jakarta',
            'doors_open_at' => '2027-08-01T17:00', 'starts_at' => '2027-08-01T19:00',
            'sales_start_at' => '2027-01-01T10:00', 'sales_end_at' => '2027-08-01T12:00',
        ])->assertSessionHasNoErrors();

        return Concert::latest('id')->firstOrFail();
    }

    public function test_draf_disimpan_utc_lalu_terbit_dan_batal(): void
    {
        $concert = $this->buat($this->admin('org-a'));
        $url = "/organizer/concerts/{$concert->id}";

        $this->assertSame('2027-08-01 12:00', $concert->starts_at->format('Y-m-d H:i'));

        $this->post("$url/publish")->assertSessionHasErrors('publish'); // belum ada kategori
        $this->post("$url/categories", ['name' => 'Festival', 'price' => 200000, 'quota' => 100])->assertSessionHasNoErrors();
        $this->post("$url/publish")->assertSessionHasNoErrors();
        $this->assertSame('published', $concert->fresh()->status->value);

        $this->delete($url)->assertForbidden(); // hanya draf yang bisa dihapus
        $this->post("$url/cancel");
        $this->assertSame('cancelled', $concert->fresh()->status->value);
    }

    public function test_penyelenggara_lain_dan_yang_belum_disetujui_ditolak(): void
    {
        $this->withoutVite();
        $concert = $this->buat($this->admin('org-a', 'pending'));
        $url = "/organizer/concerts/{$concert->id}";
        $this->post("$url/publish")->assertSessionHasErrors('publish');

        $this->actingAs($this->admin('org-b'))->get("$url/edit")->assertForbidden();
        $this->post("$url/cancel")->assertForbidden();
        $this->post("$url/categories", ['name' => 'X', 'price' => 1000, 'quota' => 1])->assertForbidden();
    }
}
