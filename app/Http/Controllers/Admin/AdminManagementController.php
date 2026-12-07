<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAccountHistory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class AdminManagementController extends Controller
{
    public function index()
    {
        $admins = User::where('role', 'admin_instansi')
            ->orderBy('name')
            ->paginate(10);

            return view('admin.admins.index', compact('admins'));
    }

    public function create()
    {
        return view('admin.admins.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'email' =>['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        DB::transaction(function () use ($validated) {
            $admin = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'admin_instansi',
                'is_active' => true,
            ]);

            AdminAccountHistory::create([
                'admin_id' => Auth::id(),
                'target_user_id' => $admin->id,
                'action' => 'create',
                'description' => 'Membuat akun Admin Instansi: ' . $admin->username,
            ]);
        });

        return redirect()
            ->route('admin.admins.index')
            ->with('success', 'Akun Admin Instansi Berhasil dibuat');
    }

    public function edit(User $admin)
    {
        $this->ensureAdminInstansi($admin);

        return view('admin.admins.edit', compact('admin'));
    }

    public function update(Request $request, User $admin)
    {
        $this->ensureAdminInstansi($admin);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required', 'string', 'max:255',
                Rule::unique('users', 'username')->ignore($admin->id),
            ],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($admin->id),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        DB::transaction(function () use ($validated, $admin) {
            $admin->name = $validated['name'];
            $admin->username = $validated['username'];
            $admin->email = $validated['email'];

            if (!empty($validated['password'])) {
                $admin->password = Hash::make($validated['password']);
            }

            $admin->save();

            AdminAccountHistory::create([
                'admin_id' => Auth::id(),
                'target_user_id' => $admin->id,
                'action' => 'updated',
                'description' => 'Memperbarui data Admin Instansi: ' . $admin->username,
            ]);
        });

        return redirect()
            ->route('admin.admins.index')
            ->with('success', 'Data Admin Instansi berhasil diperbarui.');
    }

    public function toggleStatus(User $admin)
    {
        $this->ensureAdminInstansi($admin);

        DB::transaction(function () use ($admin) {
            $admin->is_active = !$admin->is_active;
            $admin->save();

            AdminAccountHistory::create([
                'admin_id' => Auth::id(),
                'target_user_id' => $admin->id,
                'action' => $admin->is_active ? 'activated' : 'deactivated',
                'description' => ($admin->is_active
                    ? 'Mengaktifkan'
                    : 'Menonaktifkan')
                    . ' akun Admin Instansi: ' . $admin->username,
            ]);
        });

        return redirect()
            ->route('admin.admins.index')
            ->with('success', 'Status akun berhasil diperbarui.');
    }

    private function ensureAdminInstansi(User $admin): void
    {
        abort_unless($admin->role === 'admin_instansi', 404);
    }
}
