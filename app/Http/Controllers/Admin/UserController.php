<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetUserPasswordRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Division;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class UserController extends Controller
{
    /**
     * Display the users list or return DataTables JSON.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $query = User::query()
                ->with(['division:id,nama', 'roles:id,name']);

            return DataTables::eloquent($query)
                ->addColumn('division_name', fn (User $user): string => $user->division?->nama ?? '-')
                ->addColumn('role_label', fn (User $user): string => $this->formatRoleLabel($user->roles->first()?->name))
                ->addColumn('status_label', fn (User $user): string => $user->is_active ? 'Aktif' : 'Nonaktif')
                ->addColumn('edit_url', fn (User $user): string => route('admin.users.edit', $user))
                ->addColumn('toggle_url', fn (User $user): string => route('admin.users.toggle-active', $user))
                ->addColumn('can_toggle', fn (User $user): bool => $user->id !== $request->user()->id)
                ->toJson();
        }

        $divisions = Division::query()
            ->where('is_active', true)
            ->orderBy('nama')
            ->get(['id', 'nama']);

        $roles = $this->roleOptions();

        return view('admin.users.index', compact('divisions', 'roles'));
    }

    /**
     * Show the form for creating a new user.
     */
    public function create(): View
    {
        $divisions = Division::query()
            ->where('is_active', true)
            ->orderBy('nama')
            ->get(['id', 'nama']);

        $roles = $this->roleOptions();

        return view('admin.users.create', compact('divisions', 'roles'));
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $user = User::query()->create([
                'name' => $request->validated('name'),
                'email' => $request->validated('email'),
                'password' => $request->validated('password'),
                'division_id' => $request->validated('division_id'),
                'is_active' => true,
            ]);

            $user->syncRoles([$request->validated('role')]);
        });

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Pengguna berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(User $user): View
    {
        $divisions = Division::query()
            ->orderBy('nama')
            ->get(['id', 'nama', 'is_active']);

        $roles = $this->roleOptions();
        $currentRole = $user->roles->first()?->name ?? 'karyawan';

        return view('admin.users.edit', compact('user', 'divisions', 'roles', 'currentRole'));
    }

    /**
     * Update the specified user in storage.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        DB::transaction(function () use ($request, $user): void {
            $isActive = $user->id === $request->user()->id
                ? true
                : $request->boolean('is_active', $user->is_active);

            $user->update([
                'name' => $request->validated('name'),
                'email' => $request->validated('email'),
                'division_id' => $request->validated('division_id'),
                'is_active' => $isActive,
            ]);

            $user->syncRoles([$request->validated('role')]);
        });

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Data pengguna berhasil diperbarui.');
    }

    /**
     * Reset the specified user's password.
     */
    public function resetPassword(ResetUserPasswordRequest $request, User $user): RedirectResponse
    {
        $user->update([
            'password' => $request->validated('password'),
        ]);

        return redirect()
            ->route('admin.users.edit', $user)
            ->with('status', 'Kata sandi pengguna berhasil direset.');
    }

    /**
     * Toggle the active status of the specified user.
     */
    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        $message = $user->is_active
            ? 'Pengguna berhasil diaktifkan kembali.'
            : 'Pengguna berhasil dinonaktifkan.';

        return redirect()
            ->route('admin.users.index')
            ->with('status', $message);
    }

    /**
     * Get the available role options for user management.
     *
     * @return array<string, string>
     */
    private function roleOptions(): array
    {
        return [
            'karyawan' => 'Karyawan',
            'kepala_divisi' => 'Kepala Divisi',
            'hrd' => 'HRD',
            'admin' => 'Admin',
        ];
    }

    /**
     * Format a role name for display.
     */
    private function formatRoleLabel(?string $role): string
    {
        return $this->roleOptions()[$role ?? ''] ?? '-';
    }
}
