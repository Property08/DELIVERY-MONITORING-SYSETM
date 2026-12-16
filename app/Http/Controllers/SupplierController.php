<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | SHARED SEARCH QUERY (used by index + live search)
    |--------------------------------------------------------------------------
    */

    private function searchSuppliers(Request $request): array
    {
        $search = trim((string) $request->input('search', ''));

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
            ->orderBy('supplier_name')   // A-Z (alphabetical)
            ->orderBy('id')              // para stable ang pagination kung pareho ang pangalan
            ->paginate(12)
            ->withQueryString();

        return [$suppliers, $search];
    }

    /*
    |--------------------------------------------------------------------------
    | DISPLAY SUPPLIERS
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        [$suppliers, $search] = $this->searchSuppliers($request);

        return view('suppliers.index', compact(
            'suppliers',
            'search'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | LIVE SEARCH (AJAX) - returns only the table + pagination HTML
    | Auto-search habang nagta-type sa Suppliers page.
    |--------------------------------------------------------------------------
    */

    public function search(Request $request)
    {
        [$suppliers, $search] = $this->searchSuppliers($request);

        // pagination links should point to the normal index page
        $suppliers->withPath(route('suppliers.index'));

        return response()->json([
            'html'   => view('suppliers._table', compact('suppliers', 'search'))->render(),
            'total'  => $suppliers->total(),
            'search' => $search,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | LIVE CHECK: IS THE SUPPLIER ALREADY REGISTERED?
    | Used by the supplier form (auto-search while typing).
    | Returns JSON: { matches: [ {...}, ... ] }
    |--------------------------------------------------------------------------
    */

    public function check(Request $request)
    {
        $name   = trim((string) $request->query('name', ''));
        $tin    = trim((string) $request->query('tin', ''));
        $ignore = $request->query('ignore');

        if ($name === '' && $tin === '') {
            return response()->json(['matches' => []]);
        }

        $matches = Supplier::query()
            ->when($ignore, fn ($query) => $query->where('id', '!=', $ignore))
            ->where(function ($query) use ($name, $tin) {

                if ($name !== '') {
                    $query->where('supplier_name', 'like', "%{$name}%");
                }

                if ($tin !== '') {
                    $query->orWhere('tin', $tin);
                }

            })
            ->orderBy('supplier_name')
            ->limit(5)
            ->get()
            ->map(function ($supplier) use ($name, $tin) {
                return [
                    'id'            => $supplier->id,
                    'supplier_name' => $supplier->supplier_name,
                    'tin'           => $supplier->tin,
                    'address'       => $supplier->address,
                    'exact_name'    => $name !== ''
                        && mb_strtolower(trim($supplier->supplier_name)) === mb_strtolower($name),
                    'exact_tin'     => $tin !== '' && $supplier->tin === $tin,
                    'edit_url'      => route('suppliers.edit', $supplier),
                ];
            })
            ->values();

        return response()->json(['matches' => $matches]);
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