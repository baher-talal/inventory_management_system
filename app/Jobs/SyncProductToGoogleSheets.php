<?php
namespace App\Jobs;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncProductToGoogleSheets implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $product;

    public function __construct(Product $product)
    {
        $this->product = $product;
    }

    public function handle()
    {
        try {
            $spreadsheetId = config('google.spreadsheet_id');
            if (!$spreadsheetId) return;

            $category = $this->product->category;
            $rows = [[
                $this->product->sku,
                $this->product->name,
                $category ? $category->name : '',
                $this->product->quantity,
                $this->product->unit,
                $this->product->min_quantity,
                $this->product->price,
                $this->product->cost,
                $this->product->isLowStock() ? 'نقص ⚠️' : 'طبيعي ✅',
                now()->format('Y-m-d H:i:s'),
            ]];

            GoogleAuthHelper::appendToSheet($spreadsheetId, 'Inventory!A:J', $rows);

        } catch (\Exception $e) {
            Log::error('SyncProductToGoogleSheets: ' . $e->getMessage());
        }
    }
}
