<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Organizer;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

// Dibuat per penyelenggara, karena dana masuk ke akun Midtrans masing-masing
class MidtransService
{
    public function __construct(private string $serverKey, private string $signatureKey) {}

    public static function for(Organizer $organizer): self
    {
        if (blank($organizer->midtrans_server_key)) {
            throw new RuntimeException('Server key belum diisi.');
        }

        // Akun lama: Signature Secret Key sama dengan Server Key
        return new self($organizer->midtrans_server_key, $organizer->midtrans_signature_key ?: $organizer->midtrans_server_key);
    }

    /** @return string URL gambar QR */
    public function chargeQris(Order $order): string
    {
        $minutes = (int) floor(now()->diffInSeconds($order->expires_at, false) / 60);
        if ($minutes < 1) {
            throw new RuntimeException('Waktu tahan hampir habis.');
        }

        $response = $this->http()->post('/v2/charge', [
            'payment_type' => 'qris',
            'transaction_details' => ['order_id' => $order->code, 'gross_amount' => (int) $order->total],
            'qris' => ['acquirer' => 'gopay'],
            'custom_expiry' => ['expiry_duration' => $minutes, 'unit' => 'minute'],
        ])->throw()->json();

        $actions = collect($response['actions'] ?? [])->pluck('url', 'name');
        $url = $actions['generate-qr-code-v2'] ?? $actions['generate-qr-code'] ?? null;

        if (($response['status_code'] ?? null) !== '201' || ! $url) {
            throw new RuntimeException('Midtrans menolak: '.($response['status_message'] ?? 'tanpa keterangan'));
        }

        return $url;
    }

    public function status(string $orderCode): array
    {
        return $this->http()->get("/v2/{$orderCode}/status")->throw()->json();
    }

    public function validSignature(array $p): bool
    {
        $expected = hash('sha512', ($p['order_id'] ?? '').($p['status_code'] ?? '').($p['gross_amount'] ?? '').$this->signatureKey);

        return hash_equals($expected, (string) ($p['signature_key'] ?? ''));
    }

    private function http(): PendingRequest
    {
        $host = config('midtrans.production') ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';

        return Http::baseUrl($host)->withBasicAuth($this->serverKey, '')->acceptJson()->timeout(15);
    }
}
