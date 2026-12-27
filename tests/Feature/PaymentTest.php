<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Organizer;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Http::fake(['*/v2/charge' => Http::response([
            'status_code' => '201',
            'actions' => [['name' => 'generate-qr-code', 'url' => 'https://api.sandbox.midtrans.com/qr']],
        ])]);

        $org = new Organizer(['name' => 'A', 'slug' => 'a', 'pic_name' => 'A', 'contact_phone' => '081234567890', 'contact_email' => 'a@example.test', 'midtrans_server_key' => 'kunci-uji']);
        $org->forceFill(['status' => 'active'])->save();
        $venue = $org->venues()->create(['name' => 'Aula', 'address' => 'Jalan 1', 'city' => 'Jakarta']);
        $concert = $org->concerts()->create([
            'venue_id' => $venue->id, 'title' => 'Uji', 'slug' => 'uji', 'artist' => 'Uji', 'status' => 'published',
            'doors_open_at' => now()->addMonth(), 'starts_at' => now()->addMonth(),
            'sales_start_at' => now()->subDay(), 'sales_end_at' => now()->addWeek(),
        ]);
        $concert->categories()->create(['name' => 'Festival', 'type' => 'standing', 'price' => 200000, 'quota' => 1]);
    }

    private function tahan(User $user): Order
    {
        $category = \App\Models\TicketCategory::firstOrFail();
        $this->actingAs($user)->post('/concerts/uji/tickets', ['quantities' => [$category->id => 1]])->assertSessionHasNoErrors();

        return Order::where('user_id', $user->id)->latest('id')->firstOrFail();
    }

    private function notifikasi(Order $order, string $key = 'kunci-uji'): array
    {
        return [
            'order_id' => $order->code, 'status_code' => '200', 'gross_amount' => '200000.00',
            'transaction_status' => 'settlement',
            'signature_key' => hash('sha512', $order->code.'200'.'200000.00'.$key),
        ];
    }

    public function test_qris_butuh_nama_dan_webhook_hanya_menerbitkan_tiket_sekali(): void
    {
        $order = $this->tahan(User::factory()->create());
        $item = $order->items()->firstOrFail();
        $url = "/orders/{$order->code}/pay";

        $this->post($url, ['email' => 'x@example.test', 'holders' => [$item->id => '']])->assertSessionHasErrors();
        Http::assertNothingSent();

        $this->post($url, ['email' => 'x@example.test', 'holders' => [$item->id => 'Budi']])->assertSessionHasNoErrors();
        $this->assertNotNull($order->fresh()->qr_url);
        Http::assertSent(fn ($r) => $r['transaction_details']['gross_amount'] === 200000);

        $this->postJson('/webhooks/midtrans', $this->notifikasi($order, 'kunci-salah'))->assertForbidden();
        $this->postJson('/webhooks/midtrans', $this->notifikasi($order))->assertOk();
        $this->postJson('/webhooks/midtrans', $this->notifikasi($order))->assertOk();

        $this->assertSame('paid', $order->fresh()->status->value);
        $this->assertSame(1, Ticket::count());
    }

    public function test_bayar_terlambat_saat_stok_habis_jadi_perlu_refund(): void
    {
        $late = $this->tahan(User::factory()->create());
        $this->travel(16)->minutes();
        $this->artisan('schedule:run');

        $other = $this->tahan(User::factory()->create()); // mengambil tiket terakhir
        $this->postJson('/webhooks/midtrans', $this->notifikasi($late))->assertOk();

        $this->assertSame('needs_refund', $late->fresh()->status->value);
        $this->assertSame('pending', $other->fresh()->status->value);
        $this->assertSame(0, Ticket::count());
    }
}
