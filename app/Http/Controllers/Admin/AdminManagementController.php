<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAccountHistory;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminManagementController extends Controller
{
    private array $allowedRoles = [
        'admin_instansi',
        'super_admin',
    ];

    public function index()
    {
        $admins = User::whereIn('role', $this->allowedRoles)
            ->orderBy('role')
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
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in($this->allowedRoles)],
        ]);

        DB::transaction(function () use ($validated) {
            $admin = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
                'is_active' => true,
            ]);

            AdminAccountHistory::create([
                'admin_id' => Auth::id(),
                'target_user_id' => $admin->id,
                'action' => 'created',
                'description' => 'Membuat akun ' . $admin->role . ': ' . $admin->username,
            ]);

            AuditLog::record(
                'create_admin',
                'Membuat akun ' . $admin->role . ': ' . $admin->username
            );
        });

        return redirect()
            ->route('admin.admins.index')
            ->with('success', 'Akun admin berhasil dibuat.');
    }

    public function edit(User $admin)
    {
        $this->ensureManageableAdmin($admin);

        return view('admin.admins.edit', compact('admin'));
    }

    public function update(Request $request, User $admin)
    {
        $this->ensureManageableAdmin($admin);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'username')->ignore($admin->id),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($admin->id),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in($this->allowedRoles)],
        ]);

        if (
            $admin->id === Auth::id() &&
            $validated['role'] !== $admin->role
        ) {
            return back()
                ->withErrors([
                    'role' => 'Role akun Super Admin yang sedang digunakan tidak dapat diubah.',
            ])
            ->withInput();
        }

        if (
            $admin->role === 'super_admin' &&
            $validated['role'] !== 'super_admin'
        ) {
            $this->ensureAnotherActiveSuperAdmin($admin);
        }

        DB::transaction(function () use ($validated, $admin) {
            $oldRole = $admin->role;

            $admin->name = $validated['name'];
            $admin->username = $validated['username'];
            $admin->email = $validated['email'];
            $admin->role = $validated['role'];

            if (!empty($validated['password'])) {
                $admin->password = Hash::make($validated['password']);
            }

            $admin->save();

            AdminAccountHistory::create([
                'admin_id' => Auth::id(),
                'target_user_id' => $admin->id,
                'action' => 'updated',
                'description' => 'Memperbarui akun ' . $admin->username
                    . '. Role sebelumnya: ' . $oldRole
                    . ', role sekarang: ' . $admin->role,
            ]);

            AuditLog::record(
                'update_admin',
                'Memperbarui akun ' . $admin->username
                    . '. Role sebelumnya: ' . $oldRole
                    . ', role sekarang: ' . $admin->role
            );
        });

        return redirect()
            ->route('admin.admins.index')
            ->with('success', 'Data akun admin berhasil diperbarui.');
    }

    public function toggleStatus(User $admin)
    {
        $this->ensureManageableAdmin($admin);

        //Tidak bisa menonaktifkan akun yg sedang digunakan.
        if ($admin->id === Auth::id()) {
            return back()->with(
                'error',
                'Anda tidak dapat menonaktifkan akun yang sedang digunakan.'
            );
        }

        //Lindungi Super Admin aktif terakhir.
        if (
            $admin->role === 'super_admin' &&
            $admin->is_active &&
            !$this->hasAnotherActiveSuperAdmin($admin)
        ) 
        {
            return back()->with(
                'error',
                'Tidak dapat menonaktifkan Super Admin terakhir yang masih aktif.'
            );
        }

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
                    . ' akun: ' . $admin->username,
            ]);

            AuditLog::record(
                $admin->is_active ? 'activate_admin' : 'deactivate_admin',
                ($admin->is_active ? 'Mengaktifkan' : 'Menonaktifkan')
                    . ' akun: ' . $admin->username
            );
        });

        return redirect()
            ->route('admin.admins.index')
            ->with('success', 'Status akun berhasil diperbarui.');
        }

    public function destroy(User $admin)
    {
        $this->ensureManageableAdmin($admin);

        if ($admin->id === Auth::id()) {
            return back()->with(
                'error',
                'Anda tidak dapat menghapus akun sendiri.'
            );
        }

        if (
            $admin->role === 'super_admin' &&
            $admin->is_active &&
            !$this->hasAnotherActiveSuperAdmin($admin)
        ) {
            return back()->with(
                'error',
                'Super Admin aktif terakhir tidak dapat dihapus.'
            );
        }

    DB::transaction(function () use ($admin) {
            AuditLog::record(
                'delete_admin',
                'Menghapus akun: ' . $admin->username
            );
            
            AdminAccountHistory::create([
                'admin_id' => Auth::id(),
                'target_user_id' => $admin->id,
                'action' => 'deleted',
                'description' => 'Menghapus akun: ' . $admin->username,
            ]);

            $admin->delete();
        });

        return redirect()
            ->route('admin.admins.index')
            ->with('success', 'Akun admin berhasil dihapus.');
    }

    private function ensureManageableAdmin(User $admin): void
    {
        abort_unless(in_array($admin->role, $this->allowedRoles), 404);
    }

    private function ensureAnotherActiveSuperAdmin(User $admin): void
    {
        $activeSuperAdmins = User::where('role', 'super_admin')
            ->where('is_active', true)
            ->where('id', '!=', $admin->id)
            ->count();

        if ($activeSuperAdmins < 1) {
            abort(403, 'Tidak dapat melakukan tindakan ini karena harus ada minimal satu Super Admin aktif.');
        }
    }

    private function hasAnotherActiveSuperAdmin(User $admin): bool
    {
        return User::where('role', 'super_admin')
            ->where('is_active', true)
            ->where('id', '!=', $admin->id)
            ->exists();
    }
}
