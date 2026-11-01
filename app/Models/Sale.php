<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use App\Jobs\SyncSaleToGoogleSheets;

class Sale extends Model
{
    protected $fillable = [
        'user_id', 'warehouse_id', 'distributor_id', 'reference', 'customer_name', 'customer_phone',
        'total', 'discount', 'net_total', 'payment_method', 'status', 'notes'
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function items() { return $this->hasMany(SaleItem::class); }
    public function warehouse() { return $this->belongsTo(Warehouse::class); }
    public function distributor() { return $this->belongsTo(Distributor::class); }

    public static function generateReference(): string
    {
        return 'SALE-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
    }

    protected static function booted()
    {
        static::created(function ($sale) {
            dispatch(new SyncSaleToGoogleSheets($sale));
        });
    }
}
