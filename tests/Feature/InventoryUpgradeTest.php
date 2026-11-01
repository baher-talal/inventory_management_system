<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Attendance;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Models\Distributor;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InventoryUpgradeTest extends TestCase
{
    use RefreshDatabase;

    private $user;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $role = Role::create(['name' => 'upgrade-test', 'guard_name' => 'web']);
        foreach ([
            'view purchases', 'create purchases', 'create sales', 'view sales',
            'view reports', 'create products', 'view attendance', 'manage attendance',
            'manage stock', 'view stock', 'view transfers', 'manage transfers',
            'view warehouses', 'manage warehouses', 'view distributors', 'manage distributors',
            'view categories', 'manage categories',
        ] as $name) {
            $role->givePermissionTo(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
        }

        $this->user = User::create([
            'name' => 'Test User',
            'email' => 'upgrade-test@example.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->user->assignRole($role);
    }

    public function test_purchase_receipt_updates_product_cost_and_stock_movement()
    {
        $supplier = Supplier::create(['name' => 'Test Supplier']);
        $product = Product::create([
            'name' => 'Test Product',
            'sku' => 'TEST-001',
            'barcode' => '1234567890123',
            'quantity' => 2,
            'min_quantity' => 1,
            'price' => 10,
            'cost' => 4,
            'unit' => 'قطعة',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->user)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 4,
                'unit_cost' => 5.5,
            ]],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'quantity' => 6, 'cost' => 5]);
        $this->assertDatabaseHas('purchase_items', ['product_id' => $product->id, 'quantity' => 4, 'unit_cost' => 5.5]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => 4,
        ]);
    }

    public function test_sale_discount_cannot_exceed_server_calculated_total()
    {
        $product = Product::create([
            'name' => 'Test Product',
            'sku' => 'TEST-002',
            'quantity' => 5,
            'min_quantity' => 1,
            'price' => 10,
            'cost' => 4,
            'unit' => 'قطعة',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->user)->from(route('sales.create'))->post(route('sales.store'), [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'cash',
            'discount' => 11,
        ]);

        $response->assertRedirect(route('sales.create'));
        $response->assertSessionHasErrors('discount');
        $this->assertDatabaseMissing('sales', ['user_id' => $this->user->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'quantity' => 5]);
    }

    public function test_completed_sale_deducts_stock_and_shows_receipt()
    {
        $product = Product::create([
            'name' => 'Checkout Product',
            'sku' => 'TEST-003',
            'quantity' => 5,
            'min_quantity' => 1,
            'price' => 10,
            'cost' => 4,
            'unit' => 'قطعة',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->user)->post(route('sales.store'), [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'payment_method' => 'cash',
            'discount' => 2,
        ]);

        $sale = Sale::firstOrFail();
        $response->assertRedirect(route('sales.show', $sale));
        $this->get(route('sales.show', $sale))->assertOk()->assertSee($sale->reference);
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'total' => 20, 'discount' => 2, 'net_total' => 18]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'quantity' => 3]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'reference' => $sale->reference,
            'type' => 'out',
            'quantity' => 2,
        ]);
    }

    public function test_sale_deducts_inventory_from_selected_warehouse_and_links_distributor()
    {
        $warehouse = Warehouse::create(['name' => 'Secondary Warehouse', 'is_active' => true]);
        $distributor = Distributor::create(['name' => 'North Distributor', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Warehouse Product',
            'sku' => 'TEST-WH-01',
            'quantity' => 5,
            'min_quantity' => 1,
            'price' => 10,
            'cost' => 4,
            'unit' => 'قطعة',
            'is_active' => true,
        ]);
        WarehouseStock::create([
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);
        $product->increment('quantity', 3);

        $response = $this->actingAs($this->user)->post(route('sales.store'), [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'warehouse_id' => $warehouse->id,
            'distributor_id' => $distributor->id,
            'payment_method' => 'cash',
        ]);

        $sale = Sale::firstOrFail();
        $response->assertRedirect(route('sales.show', $sale));
        $this->assertEquals($warehouse->id, $sale->warehouse_id);
        $this->assertEquals($distributor->id, $sale->distributor_id);
        $this->assertDatabaseHas('warehouse_stocks', [
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'quantity' => 6]);
    }

    public function test_stock_transfer_updates_warehouse_balances_and_records_both_movements()
    {
        $destination = Warehouse::create(['name' => 'Transfer Destination', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Transfer Product',
            'sku' => 'TEST-TR-01',
            'quantity' => 5,
            'min_quantity' => 1,
            'price' => 10,
            'cost' => 4,
            'unit' => 'قطعة',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->user)->post(route('transfers.store'), [
            'from_warehouse_id' => Warehouse::defaultWarehouse()->id,
            'to_warehouse_id' => $destination->id,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'notes' => 'نقل تجريبي',
        ]);

        $response->assertRedirect(route('transfers.index'));
        $this->assertDatabaseHas('products', ['id' => $product->id, 'quantity' => 5]);
        $this->assertDatabaseHas('warehouse_stocks', [
            'warehouse_id' => Warehouse::defaultWarehouse()->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);
        $this->assertDatabaseHas('warehouse_stocks', [
            'warehouse_id' => $destination->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
        $transferReference = \App\Models\StockTransfer::firstOrFail()->reference;
        $this->assertSame(2, StockMovement::where('reference', $transferReference)->count());
    }

    public function test_stock_adjustment_changes_only_selected_warehouse_and_tracks_aggregate()
    {
        $warehouse = Warehouse::create(['name' => 'Counted Warehouse', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Count Product',
            'sku' => 'TEST-ADJ-01',
            'quantity' => 5,
            'min_quantity' => 1,
            'price' => 10,
            'cost' => 4,
            'unit' => 'قطعة',
            'is_active' => true,
        ]);
        WarehouseStock::create([
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
        $product->increment('quantity', 2);

        $response = $this->actingAs($this->user)->post(route('stock.adjustment'), [
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'new_quantity' => 1,
            'notes' => 'فرق جرد',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('warehouse_stocks', [
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'quantity' => 6]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'type' => 'adjustment',
            'quantity_before' => 2,
            'quantity_after' => 1,
        ]);
    }

    public function test_purchase_receipt_adds_stock_to_the_selected_warehouse()
    {
        $warehouse = Warehouse::create(['name' => 'Purchase Warehouse', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Purchase Warehouse Product',
            'sku' => 'TEST-PUR-WH',
            'quantity' => 2,
            'min_quantity' => 1,
            'price' => 10,
            'cost' => 4,
            'unit' => 'قطعة',
            'is_active' => true,
        ]);

        $this->actingAs($this->user)->post(route('purchases.store'), [
            'warehouse_id' => $warehouse->id,
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 3,
                'unit_cost' => 5,
            ]],
        ])->assertRedirect();

        $this->assertDatabaseHas('warehouse_stocks', [
            'warehouse_id' => Warehouse::defaultWarehouse()->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
        $this->assertDatabaseHas('warehouse_stocks', [
            'warehouse_id' => $warehouse->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'quantity' => 5]);
    }

    public function test_transfer_with_insufficient_stock_rolls_back_without_creating_a_transfer()
    {
        $destination = Warehouse::create(['name' => 'Insufficient Destination', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Limited Transfer Product',
            'sku' => 'TEST-TR-LIMIT',
            'quantity' => 2,
            'min_quantity' => 1,
            'price' => 10,
            'cost' => 4,
            'unit' => 'قطعة',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->user)->from(route('transfers.create'))->post(route('transfers.store'), [
            'from_warehouse_id' => Warehouse::defaultWarehouse()->id,
            'to_warehouse_id' => $destination->id,
            'items' => [['product_id' => $product->id, 'quantity' => 3]],
        ]);

        $response->assertRedirect(route('transfers.create'))->assertSessionHasErrors('items.0.quantity');
        $this->assertDatabaseMissing('stock_transfers', ['user_id' => $this->user->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'quantity' => 2]);
    }

    public function test_warehouse_pages_are_available_to_authorized_users()
    {
        $this->actingAs($this->user)->get(route('warehouses.index'))->assertOk()
            ->assertSee('المستودع الرئيسي');
        $this->actingAs($this->user)->get(route('categories.index'))->assertOk()
            ->assertSee('الأقسام');
        $this->actingAs($this->user)->get(route('sales.create'))->assertOk()
            ->assertSee('الشريك الموزع');
        $this->actingAs($this->user)->get(route('transfers.create'))->assertOk()
            ->assertSee('من المستودع');
        $this->actingAs($this->user)->get(route('stock.adjustments'))->assertOk()
            ->assertSee('الرصيد الفعلي');
    }

    public function test_sidebar_links_and_pages_are_available_for_new_inventory_sections()
    {
        $this->actingAs($this->user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('categories.index'), false)
            ->assertSee(route('purchases.index'), false)
            ->assertSee(route('sales.index'), false)
            ->assertSee(route('transfers.index'), false)
            ->assertSee(route('stock.adjustments'), false)
            ->assertSee(route('stock.index'), false)
            ->assertSee(route('distributors.index'), false)
            ->assertSee(route('warehouses.index'), false);

        foreach ([
            route('categories.index'),
            route('purchases.index'),
            route('sales.index'),
            route('transfers.index'),
            route('stock.adjustments'),
            route('stock.index'),
            route('distributors.index'),
            route('warehouses.index'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_user_can_create_warehouses_and_distributors()
    {
        $this->actingAs($this->user)->post(route('warehouses.store'), [
            'name' => 'New Test Warehouse',
            'location' => 'North',
            'is_active' => '1',
        ])->assertRedirect(route('warehouses.index'));

        $this->assertDatabaseHas('warehouses', [
            'name' => 'New Test Warehouse',
            'location' => 'North',
            'is_active' => 1,
        ]);

        $this->post(route('distributors.store'), [
            'name' => 'New Test Distributor',
            'phone' => '01000000000',
            'is_active' => '1',
        ])->assertRedirect(route('distributors.index'));

        $this->assertDatabaseHas('distributors', [
            'name' => 'New Test Distributor',
            'phone' => '01000000000',
            'is_active' => 1,
        ]);
    }

    public function test_dashboard_renders_stock_alerts_and_sales_chart()
    {
        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('أصناف نفدت');
        $response->assertSee('المبيعات - آخر 7 أيام');
    }

    public function test_inventory_csv_export_is_available_to_report_viewers()
    {
        $response = $this->actingAs($this->user)->get(route('reports.inventory.export'));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $response->assertHeader('content-disposition');
    }

    public function test_sales_report_allows_filtering_only_by_end_date()
    {
        $response = $this->actingAs($this->user)->get(route('reports.sales', [
            'date_to' => now()->toDateString(),
        ]));

        $response->assertOk();
        $response->assertSee('تقرير المبيعات');
    }

    public function test_category_can_be_created_from_product_form()
    {
        $response = $this->actingAs($this->user)
            ->postJson(route('categories.store'), ['name' => 'Office Supplies']);

        $response->assertCreated()->assertJson(['name' => 'Office Supplies']);
        $this->assertDatabaseHas('categories', ['name' => 'Office Supplies']);
    }

    public function test_attendance_manager_can_record_and_correct_employee_hours()
    {
        $date = today()->subDay()->format('Y-m-d');
        $response = $this->actingAs($this->user)->post(route('attendance.record'), [
            'user_id' => $this->user->id,
            'date' => $date,
            'status' => 'present',
            'check_in' => '09:00',
            'check_out' => '17:30',
            'notes' => 'تم التحقق من السجل',
        ]);

        $response->assertRedirect(route('attendance.index', ['date' => $date]));
        $attendance = Attendance::where('user_id', $this->user->id)->whereDate('date', $date)->firstOrFail();
        $this->assertSame('present', $attendance->status);
        $this->assertSame('09:00', substr($attendance->check_in, 0, 5));
        $this->assertSame('17:30', substr($attendance->check_out, 0, 5));

        $this->get(route('attendance.index', ['date' => $date]))
            ->assertOk()
            ->assertSee('8س 30د');
    }

    public function test_absent_employee_cannot_record_checkout_without_checkin()
    {
        $attendance = \App\Models\Attendance::create([
            'user_id' => $this->user->id,
            'date' => today(),
            'status' => 'absent',
        ]);

        $response = $this->actingAs($this->user)->post(route('attendance.check-out'));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'status' => 'absent',
            'check_out' => null,
        ]);
    }

    public function test_employee_can_check_in_after_an_absence_placeholder_was_created()
    {
        Attendance::create([
            'user_id' => $this->user->id,
            'date' => today(),
            'status' => 'absent',
        ]);

        $response = $this->actingAs($this->user)->post(route('attendance.check-in'));

        $response->assertSessionHas('success');
        $attendance = Attendance::where('user_id', $this->user->id)->whereDate('date', today())->firstOrFail();
        $this->assertContains($attendance->status, ['present', 'late']);
        $this->assertNotNull($attendance->check_in);
    }

    public function test_daily_attendance_csv_export_is_available()
    {
        $response = $this->actingAs($this->user)->get(route('attendance.export', [
            'date' => today()->format('Y-m-d'),
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $response->assertHeader('content-disposition');
    }

    public function test_monthly_attendance_report_includes_work_hours_and_csv_export()
    {
        Attendance::create([
            'user_id' => $this->user->id,
            'date' => today()->startOfMonth()->format('Y-m-d'),
            'status' => 'late',
            'check_in' => '09:30',
            'check_out' => '17:00',
        ]);
        $filters = ['month' => today()->month, 'year' => today()->year];

        $this->actingAs($this->user)
            ->get(route('attendance.report', $filters))
            ->assertOk()
            ->assertSee('7س 30د');

        $response = $this->get(route('attendance.report.export', $filters));
        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
