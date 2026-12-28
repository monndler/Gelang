<?php

namespace Tests\Feature;

use App\Actions\MarkOrderPaid;
use App\Models\Order;
use App\Models\Organizer;
use App\Models\TicketCategory;
use App\Models\User;
use Database\Seeders\GelangSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_ekspor_hanya_data_sendiri_dan_aman_dari_rumus(): void
    {
        Mail::fake();
        $this->seed(GelangSeeder::class);
        $category = TicketCategory::firstOrFail();
        [$admin, $buyer, $stranger] = User::factory()->count(3)->create();
        Organizer::firstOrFail()->users()->attach($admin->id, ['role' => 'admin']);

        $this->actingAs($buyer)->post("/concerts/{$category->concert->slug}/tickets", ['quantities' => [$category->id => 1]]);
        $order = Order::firstOrFail();
        $order->update(['email' => $buyer->email]);
        $order->items()->update(['holder_name' => '=1+1']);
        app(MarkOrderPaid::class)->handle($order);

        $csv = $this->actingAs($admin)->get('/organizer/summary/export')->assertOk()->streamedContent();
        $this->assertStringContainsString($order->code, $csv);
        $this->assertStringContainsString("'=1+1", $csv);

        $other = new Organizer(['name' => 'B', 'slug' => 'b', 'pic_name' => 'B', 'contact_phone' => '081234567890', 'contact_email' => 'b@example.test']);
        $other->forceFill(['status' => 'active'])->save();
        $other->users()->attach($stranger->id, ['role' => 'admin']);

        $csv = $this->actingAs($stranger)->get("/organizer/summary/export?concert={$category->concert_id}")->assertOk()->streamedContent();
        $this->assertStringNotContainsString($order->code, $csv);
    }
}
