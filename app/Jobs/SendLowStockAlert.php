<?php
namespace App\Jobs;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendLowStockAlert implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $product;

    public function __construct(Product $product)
    {
        $this->product = $product;
    }

    public function handle()
    {
        $sid   = config('services.twilio.sid');
        $token = config('services.twilio.auth_token');
        $from  = config('services.twilio.whatsapp_from', 'whatsapp:+14155238886');
        $to    = 'whatsapp:' . config('services.whatsapp.admin_phone');

        if (!$sid || !$token || !config('services.whatsapp.admin_phone')) {
            Log::info("WhatsApp not configured — low stock: {$this->product->name} ({$this->product->quantity} متبقي)");
            return;
        }

        $message = "⚠️ *تنبيه نقص مخزون*\n\n"
            . "📦 الصنف: {$this->product->name}\n"
            . "🔢 SKU: {$this->product->sku}\n"
            . "📉 الكمية المتبقية: *{$this->product->quantity}* {$this->product->unit}\n"
            . "⛔ الحد الأدنى: {$this->product->min_quantity} {$this->product->unit}\n"
            . "🕐 " . now()->format('Y-m-d H:i') . "\n\n"
            . "يرجى إعادة التوريد فوراً!";

        try {
            $ch = curl_init("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json");
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_USERPWD        => "{$sid}:{$token}",
                CURLOPT_POSTFIELDS     => http_build_query([
                    'From' => $from,
                    'To'   => $to,
                    'Body' => $message,
                ]),
                CURLOPT_TIMEOUT => 10,
            ]);
            $response = curl_exec($ch);
            $status   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($status === 201) {
                Log::info("WhatsApp alert sent: {$this->product->name}");
            } else {
                Log::error("WhatsApp alert failed ({$status}): {$response}");
            }
        } catch (\Exception $e) {
            Log::error('SendLowStockAlert: ' . $e->getMessage());
        }
    }
}
