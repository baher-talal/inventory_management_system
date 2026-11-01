<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

class CreateWarehousesDistributorsAndTransfersTables extends Migration
{
    public function up()
    {
        Schema::create('warehouses', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name')->unique();
            $table->string('location')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('distributors', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('warehouse_stocks', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('warehouse_id');
            $table->unsignedBigInteger('product_id');
            $table->integer('quantity')->default(0);
            $table->timestamps();
            $table->unique(['warehouse_id', 'product_id']);
            $table->foreign('warehouse_id')->references('id')->on('warehouses')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });

        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('from_warehouse_id');
            $table->unsignedBigInteger('to_warehouse_id');
            $table->unsignedBigInteger('user_id');
            $table->string('reference')->unique();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->foreign('from_warehouse_id')->references('id')->on('warehouses')->onDelete('restrict');
            $table->foreign('to_warehouse_id')->references('id')->on('warehouses')->onDelete('restrict');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::create('stock_transfer_items', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('stock_transfer_id');
            $table->unsignedBigInteger('product_id');
            $table->integer('quantity');
            $table->timestamps();
            $table->foreign('stock_transfer_id')->references('id')->on('stock_transfers')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('restrict');
        });

        $now = date('Y-m-d H:i:s');
        DB::table('warehouses')->insert([
            'name' => 'المستودع الرئيسي',
            'is_default' => true,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $defaultWarehouseId = DB::table('warehouses')->where('is_default', true)->value('id');
        $this->addNewPermissions();

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->unsignedBigInteger('related_warehouse_id')->nullable();
            $table->foreign('warehouse_id')->references('id')->on('warehouses')->onDelete('set null');
            $table->foreign('related_warehouse_id')->references('id')->on('warehouses')->onDelete('set null');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->foreign('warehouse_id')->references('id')->on('warehouses')->onDelete('set null');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->unsignedBigInteger('distributor_id')->nullable();
            $table->foreign('warehouse_id')->references('id')->on('warehouses')->onDelete('set null');
            $table->foreign('distributor_id')->references('id')->on('distributors')->onDelete('set null');
        });

        DB::table('stock_movements')->whereNull('warehouse_id')->update(['warehouse_id' => $defaultWarehouseId]);
        DB::table('purchases')->whereNull('warehouse_id')->update(['warehouse_id' => $defaultWarehouseId]);
        DB::table('sales')->whereNull('warehouse_id')->update(['warehouse_id' => $defaultWarehouseId]);

        foreach (DB::table('products')->select('id', 'quantity', 'created_at', 'updated_at')->get() as $product) {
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
        $this->removeNewPermissions();

        Schema::table('sales', function (Blueprint $table) {
            $table->dropForeign(['warehouse_id']);
            $table->dropForeign(['distributor_id']);
            $table->dropColumn(['warehouse_id', 'distributor_id']);
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropForeign(['warehouse_id']);
            $table->dropColumn('warehouse_id');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropForeign(['warehouse_id']);
            $table->dropForeign(['related_warehouse_id']);
            $table->dropColumn(['warehouse_id', 'related_warehouse_id']);
        });

        Schema::dropIfExists('stock_transfer_items');
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('warehouse_stocks');
        Schema::dropIfExists('distributors');
        Schema::dropIfExists('warehouses');
    }

    private function addNewPermissions()
    {
        $tableNames = config('permission.table_names');
        $permissions = [
            'view categories', 'manage categories',
            'view warehouses', 'manage warehouses',
            'view distributors', 'manage distributors',
            'view transfers', 'manage transfers',
        ];
        $now = date('Y-m-d H:i:s');

        foreach ($permissions as $name) {
            DB::table($tableNames['permissions'])->updateOrInsert(
                ['name' => $name, 'guard_name' => 'web'],
                ['created_at' => $now, 'updated_at' => $now]
            );
        }

        $assignments = [
            'admin' => $permissions,
            'manager' => $permissions,
            'cashier' => ['view distributors'],
            'warehouse' => [
                'view categories', 'manage categories',
                'view warehouses', 'manage warehouses',
                'view transfers', 'manage transfers',
            ],
        ];
        foreach ($assignments as $roleName => $names) {
            $roleId = DB::table($tableNames['roles'])
                ->where('name', $roleName)->where('guard_name', 'web')->value('id');
            if (!$roleId) {
                continue;
            }
            foreach ($names as $name) {
                $permissionId = DB::table($tableNames['permissions'])
                    ->where('name', $name)->where('guard_name', 'web')->value('id');
                DB::table($tableNames['role_has_permissions'])->updateOrInsert(
                    ['role_id' => $roleId, 'permission_id' => $permissionId]
                );
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    private function removeNewPermissions()
    {
        $tableNames = config('permission.table_names');
        $permissions = [
            'view categories', 'manage categories',
            'view warehouses', 'manage warehouses',
            'view distributors', 'manage distributors',
            'view transfers', 'manage transfers',
        ];
        $permissionIds = DB::table($tableNames['permissions'])
            ->whereIn('name', $permissions)->where('guard_name', 'web')->pluck('id');
        DB::table($tableNames['role_has_permissions'])->whereIn('permission_id', $permissionIds)->delete();
        DB::table($tableNames['model_has_permissions'])->whereIn('permission_id', $permissionIds)->delete();
        DB::table($tableNames['permissions'])->whereIn('id', $permissionIds)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
