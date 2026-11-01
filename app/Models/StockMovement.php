<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = [
        'product_id', 'user_id', 'type', 'quantity',
        'quantity_before', 'quantity_after', 'reason', 'reference', 'notes',
        'warehouse_id', 'related_warehouse_id'
    ];

    public function product() { return $this->belongsTo(Product::class); }
    public function user()    { return $this->belongsTo(User::class); }
    public function warehouse() { return $this->belongsTo(Warehouse::class); }
    public function relatedWarehouse() { return $this->belongsTo(Warehouse::class, 'related_warehouse_id'); }

    public function getTypeColorAttribute()
    {
        if (in_array($this->reason, ['تحويل مخزون صادر', 'تحويل مخزون وارد'], true)) {
            return 'info';
        }

        switch ($this->type) {
            case 'in':         return 'success';
            case 'out':        return 'danger';
            case 'adjustment': return 'warning';
            case 'return':     return 'info';
            default:           return 'secondary';
        }
    }

    public function getTypeLabelAttribute()
    {
        if ($this->reason === 'تحويل مخزون صادر') {
            return 'تحويل صادر';
        }
        if ($this->reason === 'تحويل مخزون وارد') {
            return 'تحويل وارد';
        }

        switch ($this->type) {
            case 'in':         return 'إضافة مخزون';
            case 'out':        return 'صرف / بيع';
            case 'adjustment': return 'تسوية';
            case 'return':     return 'مرتجع';
            default:           return $this->type;
        }
    }
}
