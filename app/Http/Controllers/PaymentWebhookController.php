<?php

namespace App\Http\Controllers;

use App\Actions\ApplyMidtransStatus;
use App\Models\Order;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, ApplyMidtransStatus $apply): Response
    {
        $payload = $request->all();
        $order = Order::where('code', (string) $request->input('order_id'))->firstOrFail();

        // Server key diambil dari penyelenggara pemilik order, baru signature dicek
        abort_unless(MidtransService::for($order->concert->organizer)->validSignature($payload), 403);
        $apply->handle($order, $payload);

        return response('OK');
    }
}
