<?php

namespace Tests\Feature;

use App\Models\Organizer;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeatMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_kuota_mengikuti_denah_dan_kursi_terjual_terkunci(): void
    {
        $user = User::factory()->create();
        $org = new Organizer(['name' => 'A', 'slug' => 'a', 'pic_name' => 'A', 'contact_phone' => '081234567890', 'contact_email' => 'a@example.test']);
        $org->forceFill(['status' => 'active'])->save();
        $org->users()->attach($user->id, ['role' => 'admin']);
        $venue = $org->venues()->create(['name' => 'Aula', 'address' => 'Jalan 1', 'city' => 'Jakarta']);
        $concert = $org->concerts()->create([
            'venue_id' => $venue->id, 'title' => 'Uji', 'slug' => 'uji', 'artist' => 'Uji', 'status' => 'draft',
            'doors_open_at' => '2027-08-01 10:00', 'starts_at' => '2027-08-01 12:00',
            'sales_start_at' => '2027-01-01 00:00', 'sales_end_at' => '2027-08-01 05:00',
        ]);
        $this->actingAs($user);
        $base = "/organizer/concerts/{$concert->id}/categories";
        $vip = ['name' => 'VIP', 'type' => 'seated', 'price' => 500000, 'rows' => 2, 'per_row' => 3];

        $this->post($base, ['rows' => 27] + $vip)->assertSessionHasErrors('rows');
        $this->post($base, $vip)->assertSessionHasNoErrors();
        $category = TicketCategory::firstOrFail();
        $this->assertSame(6, $category->quota);

        $first = $category->seats()->where('row_label', 'A')->where('number', 1)->value('id');
        $this->post("$base/{$category->id}/seats", ['seat_ids' => [$first], 'blocked' => true])->assertSessionHasNoErrors();
        $this->assertSame(5, $category->fresh()->quota);

        $last = $category->seats()->where('row_label', 'B')->where('number', 3)->firstOrFail();
        $last->update(['status' => 'sold']);
        $this->post("$base/{$category->id}/seats", ['seat_ids' => [$last->id], 'blocked' => true])->assertSessionHasErrors('seat_ids');
        $this->put("$base/{$category->id}", ['rows' => 1] + $vip)->assertSessionHasErrors('rows');
        $this->assertSame(6, $category->seats()->count());
    }
}
