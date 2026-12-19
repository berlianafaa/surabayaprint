<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($filters['q'] ?? '');

        $customers = User::query()
            ->where('role', 'pelanggan')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.customers.index', compact('customers', 'search'));
    }

    public function edit(User $customer): View
    {
        abort_unless($customer->role === 'pelanggan', 404);

        return view('admin.customers.edit', compact('customer'));
    }

    public function update(Request $request, User $customer): RedirectResponse
    {
        abort_unless($customer->role === 'pelanggan', 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'nullable',
                'required_without:email',
                'string',
                'max:255',
                'regex:/^[A-Za-z]+$/',
                Rule::unique('users', 'username')->ignore($customer->id),
            ],
            'email' => [
                'nullable',
                'required_without:username',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($customer->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf A-Z tanpa angka atau simbol.',
        ]);

        $customer->update($validated);

        return redirect()->route('admin.customers.index')->with('success', 'Data pelanggan berhasil diperbarui.');
    }

    public function destroy(User $customer): RedirectResponse
    {
        abort_unless($customer->role === 'pelanggan', 404);

        $customer->delete();

        return redirect()->route('admin.customers.index')->with('success', 'Akun pelanggan dinonaktifkan. Riwayat pesanan tetap disimpan.');
    }
}
