<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class WarehouseController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view warehouses', only: ['index', 'show']),
            new Middleware('permission:manage warehouses', except: ['index', 'show']),
        ];
    }

    public function index()
    {
        $warehouses = Warehouse::withCount(['stocks as stocked_products_count' => function ($query) {
            $query->where('quantity', '>', 0);
        }])->orderByDesc('is_default')->orderBy('name')->paginate(20);

        return view('warehouses.index', compact('warehouses'));
    }

    public function show(Warehouse $warehouse)
    {
        $stocks = $warehouse->stocks()->with('product')->where('quantity', '>', 0)
            ->orderBy('product_id')->paginate(30);

        return view('warehouses.show', compact('warehouse', 'stocks'));
    }

    public function create()
    {
        return view('warehouses.create');
    }

    public function store(Request $request)
    {
        Warehouse::create($this->validatedData($request));

        return redirect()->route('warehouses.index')->with('success', 'تمت إضافة المستودع');
    }

    public function edit(Warehouse $warehouse)
    {
        return view('warehouses.edit', compact('warehouse'));
    }

    public function update(Request $request, Warehouse $warehouse)
    {
        $data = $this->validatedData($request, $warehouse);
        if ($warehouse->is_default && empty($data['is_active'])) {
            return back()->withInput()->withErrors(['is_active' => 'لا يمكن تعطيل المستودع الرئيسي.']);
        }
        if (!$data['is_active'] && $warehouse->stocks()->where('quantity', '>', 0)->exists()) {
            return back()->withInput()->withErrors(['is_active' => 'لا يمكن تعطيل مستودع يحتوي على مخزون.']);
        }

        $warehouse->update($data);

        return redirect()->route('warehouses.index')->with('success', 'تم تحديث بيانات المستودع');
    }

    private function validatedData(Request $request, Warehouse $warehouse = null)
    {
        $unique = 'unique:warehouses,name';
        if ($warehouse) {
            $unique .= ',' . $warehouse->id;
        }

        return $request->validate([
            'name' => 'required|string|max:255|' . $unique,
            'location' => 'nullable|string|max:255',
            'is_active' => 'sometimes|boolean',
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}
