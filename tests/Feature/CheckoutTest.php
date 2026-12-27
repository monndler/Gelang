<?php

namespace Tests\Feature;

use App\Actions\GenerateSeats;
use App\Models\Order;
use App\Models\Organizer;
use App\Models\Seat;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private TicketCategory $vip;

    private TicketCategory $festival;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $org = new Organizer(['name' => 'A', 'slug' => 'a', 'pic_name' => 'A', 'contact_phone' => '081234567890', 'contact_email' => 'a@example.test']);
        $org->forceFill(['status' => 'active'])->save();
        $venue = $org->venues()->create(['name' => 'Aula', 'address' => 'Jalan 1', 'city' => 'Jakarta']);
        $concert = $org->concerts()->create([
            'venue_id' => $venue->id, 'title' => 'Uji', 'slug' => 'uji', 'artist' => 'Uji', 'status' => 'published',
            'doors_open_at' => now()->addMonth(), 'starts_at' => now()->addMonth(),
            'sales_start_at' => now()->subDay(), 'sales_end_at' => now()->addWeek(),
        ]);
        $this->vip = $concert->categories()->create(['name' => 'VIP', 'type' => 'seated', 'price' => 500000]);
        app(GenerateSeats::class)->handle($this->vip, 1, 6);
        $this->festival = $concert->categories()->create(['name' => 'Festival', 'type' => 'standing', 'price' => 200000, 'quota' => 10]);
    }

    private function beli(User $user, array $data)
    {
        return $this->actingAs($user)->post('/concerts/uji/tickets', $data);
    }

    public function test_kursi_tidak_dobel_dan_dilepas_saat_waktu_habis(): void
    {
        [$a, $b] = User::factory()->count(2)->create();
        $seat = Seat::firstOrFail();

        $this->beli($a, ['seat_ids' => [$seat->id]])->assertSessionHasNoErrors();
        $this->beli($b, ['seat_ids' => [$seat->id]])->assertSessionHasErrors('tickets');
        $this->assertSame(1, Order::count());

        $order = Order::firstOrFail();
        $this->actingAs($b)->get("/orders/{$order->code}")->assertForbidden();

        $this->travel(16)->minutes();
        $this->artisan('schedule:run');

        $this->assertSame('expired', $order->fresh()->status->value);
        $this->assertSame('available', $seat->fresh()->status->value);
        $this->assertSame(0, $this->vip->fresh()->reserved);
    }

    public function test_maksimal_empat_dan_tahanan_lama_diganti(): void
    {
        $user = User::factory()->create();

        $this->beli($user, ['quantities' => [$this->festival->id => 3]])->assertSessionHasNoErrors();
        $this->beli($user, ['quantities' => [$this->festival->id => 4]])->assertSessionHasNoErrors();
        $this->assertSame(4, $this->festival->fresh()->reserved);

        $seat = Seat::firstOrFail();
        $this->beli($user, ['seat_ids' => [$seat->id], 'quantities' => [$this->festival->id => 4]])->assertSessionHasErrors('tickets');

        // Pilihan baru gagal, tahanan lama tetap ada
        $this->assertSame(4, $this->festival->fresh()->reserved);
        $this->assertSame(1, Order::where('status', 'pending')->count());
    }
}
