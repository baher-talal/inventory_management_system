<?php
namespace App\Jobs;

use App\Models\Sale;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncSaleToGoogleSheets implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $sale;

    public function __construct(Sale $sale)
    {
        $this->sale = $sale;
    }

    public function handle()
    {
        try {
            $sale          = $this->sale->load(['items.product', 'user']);
            $spreadsheetId = config('google.spreadsheet_id');
            if (!$spreadsheetId) return;

            $rows = [];
            foreach ($sale->items as $item) {
                $rows[] = [
                    $sale->reference,
                    $sale->created_at->format('Y-m-d H:i:s'),
                    $sale->user->name,
                    $sale->customer_name ?: 'عميل نقدي',
                    $item->product->name,
                    $item->product->sku,
                    $item->quantity,
                    $item->price,
                    $item->subtotal,
                    $sale->discount,
                    $sale->net_total,
                    $sale->payment_method,
                ];
            }

            $ok = GoogleAuthHelper::appendToSheet($spreadsheetId, 'Sales!A:L', $rows);
            if ($ok) Log::info("Sale {$sale->reference} synced to Google Sheets");

        } catch (\Exception $e) {
            Log::error('SyncSaleToGoogleSheets: ' . $e->getMessage());
        }
    }
}
