<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status', '');

        $users = User::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', compact('users', 'search', 'status'));
    }

    public function create(): View
    {
        return view('users.form', ['user' => new User(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => [
                'required',
                'confirmed',
                Password::min(12)->letters()->mixedCase()->numbers()->symbols(),
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => UserRole::SUPER_USER->value,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLogger::record(
            "Menambahkan akun SUPER USER: {$user->name}",
            'users',
            $user->id,
            "Email: {$user->email} | Aktif: ".($user->is_active ? 'Ya' : 'Tidak')
        );

        return redirect()
            ->route('users.index')
            ->with('status', "Akun SUPER USER {$user->name} berhasil dibuat.");
    }

    public function edit(User $user): View
    {
        return view('users.form', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => [
                'nullable',
                'confirmed',
                Password::min(12)->letters()->mixedCase()->numbers()->symbols(),
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $newStatus = $request->boolean('is_active');

        if ($user->id === $request->user()->id && ! $newStatus) {
            return back()
                ->withInput()
                ->withErrors(['is_active' => 'Anda tidak dapat menonaktifkan akun yang sedang digunakan login.']);
        }

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => UserRole::SUPER_USER->value,
            'is_active' => $newStatus,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        AuditLogger::record(
            "Memperbarui akun SUPER USER: {$user->name}",
            'users',
            $user->id,
            "Email: {$user->email} | Aktif: ".($user->is_active ? 'Ya' : 'Tidak')
        );

        return redirect()
            ->route('users.index')
            ->with('status', "Akun {$user->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors([
                'user' => 'Anda tidak dapat menghapus akun yang sedang digunakan login.',
            ]);
        }

        $id = $user->id;
        $name = $user->name;
        $email = $user->email;

        $user->delete();

        AuditLogger::record(
            "Menghapus akun SUPER USER: {$name}",
            'users',
            $id,
            "Email: {$email}"
        );

        return redirect()
            ->route('users.index')
            ->with('status', "Akun {$name} berhasil dihapus.");
    }
}