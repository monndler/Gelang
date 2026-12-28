<?php

namespace Tests\Feature;

use App\Actions\MarkOrderPaid;
use App\Mail\TicketMail;
use App\Models\Order;
use App\Models\Organizer;
use App\Models\User;
use App\Services\MidtransService;
use Database\Seeders\GelangSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_webhook_memakai_signature_secret_key(): void
    {
        $org = new Organizer(['midtrans_server_key' => 'kunci-server', 'midtrans_signature_key' => 'kunci-tanda']);
        $payload = fn (string $key) => [
            'order_id' => 'X', 'status_code' => '200', 'gross_amount' => '1.00',
            'signature_key' => hash('sha512', 'X2001.00'.$key),
        ];

        $this->assertTrue(MidtransService::for($org)->validSignature($payload('kunci-tanda')));
        $this->assertFalse(MidtransService::for($org)->validSignature($payload('kunci-server')));
    }

    public function test_lunas_mengirim_email_sekali_dan_tiket_hanya_terlihat_pemiliknya(): void
    {
        Mail::fake();
        $this->withoutVite();
        $this->seed(GelangSeeder::class);
        [$owner, $other] = User::factory()->count(2)->create();
        $category = \App\Models\TicketCategory::firstOrFail();

        $this->actingAs($owner)->post("/concerts/{$category->concert->slug}/tickets", ['quantities' => [$category->id => 1]])
            ->assertSessionHasNoErrors();
        $order = Order::firstOrFail();
        $order->items()->update(['holder_name' => 'Budi']);
        $order->update(['email' => 'budi@example.test']);

        app(MarkOrderPaid::class)->handle($order);
        app(MarkOrderPaid::class)->handle($order);

        Mail::assertSent(TicketMail::class, 1);
        $code = $order->items()->firstOrFail()->ticket->code;
        $this->get('/tickets')->assertOk()->assertSee($code);
        $this->actingAs($other)->get('/tickets')->assertOk()->assertDontSee($code);
    }
}
