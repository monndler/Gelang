<?php

namespace Tests\Feature;

use App\Actions\MarkOrderPaid;
use App\Mail\CancellationMail;
use App\Models\Order;
use App\Models\Organizer;
use App\Models\TicketCategory;
use App\Models\User;
use Database\Seeders\GelangSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RefundTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private TicketCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(GelangSeeder::class);
        $this->category = TicketCategory::firstOrFail();
        $this->admin = User::factory()->create();
        Organizer::firstOrFail()->users()->attach($this->admin->id, ['role' => 'admin']);
    }

    private function lunas(): Order
    {
        $buyer = User::factory()->create();
        $this->actingAs($buyer)->post("/concerts/{$this->category->concert->slug}/tickets", ['quantities' => [$this->category->id => 1]]);
        $order = Order::where('user_id', $buyer->id)->firstOrFail();
        $order->update(['email' => $buyer->email]);
        $order->items()->update(['holder_name' => 'Budi']);
        app(MarkOrderPaid::class)->handle($order);

        return $order->fresh();
    }

    public function test_refund_menghanguskan_tiket_dan_melepas_stok(): void
    {
        $order = $this->lunas();
        $url = "/organizer/orders/{$order->code}/refund";

        $this->actingAs(User::factory()->create())->post($url)->assertForbidden();
        $this->actingAs($this->admin)->post($url)->assertSessionHasNoErrors();

        $this->assertSame('refunded', $order->fresh()->status->value);
        $this->assertNotNull($order->items()->firstOrFail()->ticket->voided_at);
        $this->assertSame(0, $this->category->fresh()->sold);
    }

    public function test_tiket_terpakai_hanya_bisa_direfund_kalau_konser_batal(): void
    {
        $order = $this->lunas();
        $order->items()->firstOrFail()->ticket->update(['redeemed_at' => now()]);
        $url = "/organizer/orders/{$order->code}/refund";

        $this->actingAs($this->admin)->post($url)->assertSessionHasErrors('refund');

        $this->post("/organizer/concerts/{$this->category->concert_id}/cancel")->assertRedirect();
        Mail::assertSent(CancellationMail::class, 1);

        $this->post($url)->assertSessionHasNoErrors();
        $this->assertSame('refunded', $order->fresh()->status->value);
        $this->assertSame(1, $this->category->fresh()->sold); // konser batal: stok tidak dilepas
    }
}
