<?php

namespace Tests\Feature;

use App\Actions\MarkOrderPaid;
use App\Models\Order;
use App\Models\Organizer;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use Database\Seeders\GelangSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class GateTest extends TestCase
{
    use RefreshDatabase;

    public function test_undang_petugas_lalu_tukar_tiket(): void
    {
        Mail::fake();
        Notification::fake();
        $this->seed(GelangSeeder::class);
        $org = Organizer::firstOrFail();
        $category = TicketCategory::firstOrFail();
        $concert = $category->concert;
        [$admin, $buyer] = User::factory()->count(2)->create();
        $org->users()->attach($admin->id, ['role' => 'admin']);

        $this->actingAs($buyer)->post("/concerts/{$concert->slug}/tickets", ['quantities' => [$category->id => 1]]);
        $order = Order::firstOrFail();
        $order->update(['email' => $buyer->email]);
        $order->items()->update(['holder_name' => 'Budi']);
        app(MarkOrderPaid::class)->handle($order);
        $ticket = Ticket::firstOrFail();

        $this->actingAs($admin)->post('/organizer/staff', ['name' => 'Petugas', 'email' => 'gate@example.test'])->assertSessionHasNoErrors();
        $staff = User::where('email', 'gate@example.test')->firstOrFail();
        $staff->forceFill(['email_verified_at' => now()])->save();
        $url = "/gate/concerts/{$concert->id}/redeem";

        $this->actingAs($staff)->post($url, ['code' => $ticket->code])->assertForbidden(); // belum ditugaskan
        $this->actingAs($admin)->put("/organizer/staff/{$staff->id}", ['concert_ids' => [$concert->id]]);

        $this->actingAs($staff)->post($url, ['code' => strtolower(str_replace('-', '', $ticket->code))])
            ->assertSessionHas('scan.result', 'ok');
        $this->post($url, ['code' => $ticket->qr_token])->assertSessionHas('scan.result', 'used');

        $ticket->update(['voided_at' => now()]);
        $this->post($url, ['code' => $ticket->code])->assertSessionHas('scan.result', 'refunded');

        foreach (range(1, 10) as $i) {
            $this->post($url, ['code' => 'SALAH'])->assertSessionHas('scan.result', 'invalid');
        }
        $this->post($url, ['code' => 'SALAH'])->assertSessionHasErrors('code');
    }
}
