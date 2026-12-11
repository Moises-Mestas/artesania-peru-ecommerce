<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerAccountsController
{
    public function index(Request $request): Response
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:120']]);
        $query = User::query()->select('id', 'name', 'email', 'created_at', 'email_verified_at')
            ->where('role', UserRole::Customer)->withCount('orders');
        if (filled($filters['q'] ?? null)) {
            $term = '%'.$filters['q'].'%';
            $query->where(fn (Builder $match) => $match->whereLike('name', $term)->orWhereLike('email', $term));
        }

        return Inertia::render('admin/customers/index', [
            'customers' => $query->latest('id')->paginate(20)->withQueryString(),
            'q' => $filters['q'] ?? '',
        ]);
    }

    public function show(User $customer): Response
    {
        $this->customer($customer);

        return Inertia::render('admin/customers/show', [
            'customer' => $customer->only(['id', 'name', 'email', 'created_at', 'email_verified_at']),
            'addresses' => $customer->addresses()->latest('id')->get(),
            'orders' => $customer->orders()->latest('id')->paginate(15, ['id', 'code', 'status', 'total', 'created_at', 'phone']),
        ]);
    }

    public function update(Request $request, User $customer): RedirectResponse
    {
        $this->customer($customer);
        $customer->update($request->validate(['name' => ['required', 'string', 'max:120']]));

        return back();
    }

    public function addresses(Request $request): Response
    {
        return Inertia::render('addresses', ['addresses' => $request->user()->addresses()->latest('id')->get()]);
    }

    public function saveAddress(Request $request, ?CustomerAddress $address = null): RedirectResponse
    {
        return $this->saveFor($request->user(), $request, $address);
    }

    public function deleteAddress(Request $request, CustomerAddress $address): RedirectResponse
    {
        return $this->deleteFor($request->user(), $address);
    }

    public function saveCustomerAddress(Request $request, User $customer, ?CustomerAddress $address = null): RedirectResponse
    {
        $this->customer($customer);

        return $this->saveFor($customer, $request, $address);
    }

    public function deleteCustomerAddress(User $customer, CustomerAddress $address): RedirectResponse
    {
        $this->customer($customer);

        return $this->deleteFor($customer, $address);
    }

    private function saveFor(User $user, Request $request, ?CustomerAddress $address): RedirectResponse
    {
        abort_if($address?->exists && $address->user_id !== $user->id, 404);
        $data = CustomerAddress::validated($request);
        if ($address?->exists) {
            $address->update($data);
        } else {
            $user->addresses()->create($data);
        }

        return back();
    }

    private function deleteFor(User $user, CustomerAddress $address): RedirectResponse
    {
        abort_unless($address->user_id === $user->id, 404);
        $address->delete();

        return back();
    }

    private function customer(User $user): void
    {
        abort_unless($user->role === UserRole::Customer, 404);
    }
}
