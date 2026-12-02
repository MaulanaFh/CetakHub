<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerIndexRequest;
use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use App\Services\CustomerOrderLifecycle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(CustomerIndexRequest $request): View
    {
        $filters = $request->validated();
        $status = $filters['status'] ?? 'active';
        $search = $filters['q'] ?? '';
        $query = Customer::query();

        if ($status === 'archived') {
            $query->onlyTrashed();
        }

        if ($search !== '') {
            $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn (Builder $query) => $query
                ->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("phone LIKE ? ESCAPE '!'", [$pattern]));
        }

        $customers = $query->withExists('activeOrders')->latest('id')->paginate(15)->appends($filters);

        return view('customers.index', compact('customers', 'status', 'search'));
    }

    public function create(): View
    {
        return view('customers.create', ['customer' => new Customer]);
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        Customer::create($request->validated());

        return to_route('customers.index')->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function show(Customer $customer): View
    {
        return view('customers.show', ['customer' => $customer->loadExists('activeOrders')]);
    }

    public function edit(Customer $customer): View
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        DB::transaction(function () use ($request, $customer): void {
            Customer::query()->lockForUpdate()->findOrFail($customer->getKey())->update($request->validated());
        }, 3);

        return to_route('customers.index')->with('success', 'Data pelanggan berhasil diperbarui.');
    }

    public function archive(Customer $customer, CustomerOrderLifecycle $lifecycle): RedirectResponse
    {
        $lifecycle->archive($customer);

        return to_route('customers.show', $customer)->with('success', 'Pelanggan berhasil diarsipkan.');
    }

    public function restore(Customer $customer, CustomerOrderLifecycle $lifecycle): RedirectResponse
    {
        $lifecycle->restore($customer);

        return to_route('customers.show', $customer)->with('success', 'Pelanggan berhasil dipulihkan.');
    }
}
