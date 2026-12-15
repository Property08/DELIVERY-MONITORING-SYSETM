<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | DISPLAY SUPPLIERS
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));

        $suppliers = Supplier::query()
            ->when($search !== '', function ($query) use ($search) {

                $query->where(function ($subQuery) use ($search) {

                    $subQuery->where('supplier_name', 'like', "%{$search}%")
                        ->orWhere('tin', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhere('contact_number', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('contact_person', 'like', "%{$search}%");

                });

            })
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('suppliers.index', compact(
            'suppliers',
            'search'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | SHOW CREATE FORM
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $supplier = new Supplier();

        return view('suppliers.form', compact('supplier'));
    }

    /*
    |--------------------------------------------------------------------------
    | STORE NEW SUPPLIER
    | - Normal form  : redirect to suppliers.index
    | - Modal (AJAX) : returns JSON so Add Delivery page can auto-select it
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $data = $this->validateSupplier($request);

        $supplier = Supplier::create($data);

        if ($request->expectsJson()) {
            return response()->json([
                'success'  => true,
                'supplier' => $supplier,
            ], 201);
        }

        return redirect()
            ->route('suppliers.index')
            ->with('success', 'Supplier added successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | SHOW EDIT FORM
    |--------------------------------------------------------------------------
    */

    public function edit(Supplier $supplier)
    {
        return view('suppliers.form', compact('supplier'));
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE SUPPLIER
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, Supplier $supplier)
    {
        $data = $this->validateSupplier($request, $supplier);

        $supplier->update($data);

        return redirect()
            ->route('suppliers.index')
            ->with('success', 'Supplier updated successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE SUPPLIER
    |--------------------------------------------------------------------------
    */

    public function destroy(Supplier $supplier)
    {
        $supplier->delete();

        return redirect()
            ->route('suppliers.index')
            ->with('success', 'Supplier deleted successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | SUPPLIER VALIDATION
    |--------------------------------------------------------------------------
    */

    private function validateSupplier(
        Request $request,
        ?Supplier $supplier = null
    ): array {

        return $request->validate([

            'supplier_name' => [
                'required',
                'string',
                'max:255',
            ],

            'tin' => [
                'required',
                'string',
                'max:50',
                Rule::unique('suppliers', 'tin')
                    ->ignore($supplier?->id),
            ],

            'address' => [
                'nullable',
                'string',
            ],

            'contact_number' => [
                'nullable',
                'string',
                'max:50',
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',
            ],

            'contact_person' => [
                'nullable',
                'string',
                'max:255',
            ],

            'remarks' => [
                'nullable',
                'string',
            ],

        ]);
    }
}