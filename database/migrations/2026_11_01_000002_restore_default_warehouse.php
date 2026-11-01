<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class RestoreDefaultWarehouse extends Migration
{
    public function up()
    {
        $now = date('Y-m-d H:i:s');
        $defaultWarehouse = DB::table('warehouses')->where('is_default', true)->first();

        if ($defaultWarehouse) {
            if (!$defaultWarehouse->is_active) {
                DB::table('warehouses')->where('id', $defaultWarehouse->id)->update([
                    'is_active' => true,
                    'updated_at' => $now,
                ]);
            }
            $defaultWarehouseId = $defaultWarehouse->id;
        } else {
            $existingWarehouse = DB::table('warehouses')->where('name', 'المستودع الرئيسي')->first();
            if ($existingWarehouse) {
                DB::table('warehouses')->where('id', $existingWarehouse->id)->update([
                    'is_default' => true,
                    'is_active' => true,
                    'updated_at' => $now,
                ]);
                $defaultWarehouseId = $existingWarehouse->id;
            } else {
                $defaultWarehouseId = DB::table('warehouses')->insertGetId([
                    'name' => 'المستودع الرئيسي',
                    'is_default' => true,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        foreach (DB::table('products')->select('id', 'quantity', 'created_at', 'updated_at')->get() as $product) {
            $hasWarehouseStock = DB::table('warehouse_stocks')
                ->where('product_id', $product->id)
                ->exists();
            if ($hasWarehouseStock) {
                continue;
            }

            DB::table('warehouse_stocks')->insert([
                'warehouse_id' => $defaultWarehouseId,
                'product_id' => $product->id,
                'quantity' => $product->quantity,
                'created_at' => $product->created_at ?: $now,
                'updated_at' => $product->updated_at ?: $now,
            ]);
        }
    }

    public function down()
    {
        // The default warehouse may contain live inventory and must not be deleted on rollback.
    }
}
