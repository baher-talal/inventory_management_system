<?php

namespace App\Http\Controllers;

use App\Models\Distributor;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class DistributorController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view distributors', only: ['index']),
            new Middleware('permission:manage distributors', except: ['index']),
        ];
    }

    public function index()
    {
        $distributors = Distributor::withCount('sales')->orderBy('name')->paginate(20);

        return view('distributors.index', compact('distributors'));
    }

    public function create()
    {
        return view('distributors.create');
    }

    public function store(Request $request)
    {
        Distributor::create($this->validatedData($request));

        return redirect()->route('distributors.index')->with('success', 'تمت إضافة الموزع');
    }

    public function edit(Distributor $distributor)
    {
        return view('distributors.edit', compact('distributor'));
    }

    public function update(Request $request, Distributor $distributor)
    {
        $distributor->update($this->validatedData($request));

        return redirect()->route('distributors.index')->with('success', 'تم تحديث بيانات الموزع');
    }

    public function destroy(Distributor $distributor)
    {
        if ($distributor->sales()->exists()) {
            return back()->with('error', 'لا يمكن حذف موزع مرتبط بفواتير بيع؛ يمكنك تعطيله بدلاً من ذلك.');
        }

        $distributor->delete();

        return redirect()->route('distributors.index')->with('success', 'تم حذف الموزع');
    }

    private function validatedData(Request $request)
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}
