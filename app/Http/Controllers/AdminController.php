<?php

namespace App\Http\Controllers;

use App\Models\ArchiveActivity;
use App\Models\Category;
use App\Models\DataArsip;
use App\Models\HakAkses;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $archives = DataArsip::query()->get(['document_path', 'created_at']);
        $storageUsageBytes = $archives->sum(function (DataArsip $archive): int {
            $path = storage_path('app/private/'.$archive->document_path);

            return is_file($path) ? (int) filesize($path) : 0;
        });

        return view('admin.dashboard', [
            'roles' => Role::orderBy('name')->get(),
            'userCount' => User::query()->count(),
            'recentActivities' => ArchiveActivity::query()->latest()->latest('id')->limit(4)->get(),
            'archiveCount' => DataArsip::query()->count(),
            'pendingArchiveCount' => DataArsip::query()->where('status', 'menunggu')->count(),
            'newArchiveCount' => $archives->where('created_at', '>=', now()->startOfDay())->count(),
            'activeUserCount' => User::query()->where('updated_at', '>=', now()->startOfDay())->count(),
            'storageUsageBytes' => $storageUsageBytes,
            'users' => User::query()
                ->with('role')
                ->latest()
                ->paginate(5)
                ->withQueryString(),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function roles(): View
    {
        $roles = Role::query()->withCount('users')->with('permissions')->orderBy('name')->get();

        return view('admin.roles', [
            'roles' => $roles,
            'roleRows' => $roles->mapWithKeys(fn (Role $role): array => [
                strtolower($role->name) => [
                    'id' => $role->id,
                    'title' => $role->name,
                    'description' => $role->description,
                    'users' => $role->users_count.' Personil',
                    'permissions' => $role->permissions->pluck('izin')->values(),
                ],
            ]),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function updateArchive(Request $request, DataArsip $dataArsip): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:menunggu,disetujui,ditolak'],
        ]);

        $dataArsip->update($validated);

        return back()->with('success', 'Status arsip berhasil diperbarui.');
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name'],
            'description' => ['nullable', 'string', 'max:1000'],
            'preset' => ['nullable', 'in:staff,auditor,pimpinan,minimal'],
        ]);

        $role = Role::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        $permissions = [
            'staff' => ['arsip.view', 'arsip.create', 'arsip.upload'],
            'auditor' => ['arsip.view', 'arsip.audit', 'arsip.export'],
            'pimpinan' => ['arsip.view', 'arsip.approve', 'arsip.reject'],
            'minimal' => ['arsip.view'],
        ];

        foreach ($permissions[$validated['preset'] ?? 'minimal'] as $permission) {
            HakAkses::create(['role_id' => $role->id, 'izin' => $permission]);
        }

        return back()->with('success', 'Peran berhasil dibuat.');
    }

    public function updateRolePermissions(Request $request, Role $role): JsonResponse
    {
        $validated = $request->validate([
            'permissions' => ['required', 'array'],
            'permissions.*' => ['string', 'max:100'],
        ]);

        $role->permissions()->delete();
        $role->permissions()->createMany(
            collect($validated['permissions'])
                ->unique()
                ->map(fn (string $permission): array => ['izin' => $permission])
                ->all(),
        );

        return response()->json(['message' => 'Hak akses berhasil diperbarui.']);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['required', 'string', 'max:50', 'unique:users,username'],
            'role' => ['required', 'string', 'exists:roles,name'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'role.exists' => 'Role tidak valid.',
            'nip.unique' => 'Username sudah digunakan.',
            'email.unique' => 'Email sudah digunakan.',
            'name.required' => 'Nama wajib diisi.',
        ]);

        $role = Role::where('name', $validated['role'])->firstOrFail();
        User::create([
            'username' => $validated['nip'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role_id' => $role->id,
            'password' => $validated['password'],
        ]);

        return back()->with('success', 'Akun berhasil dibuat.');
    }

    public function updateUser(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role' => ['sometimes', 'required', 'string', 'exists:roles,name'],
            'username' => [
                'sometimes', 'required',
                'string',
                'max:50',
                Rule::unique('users', 'username')->ignore($user),
            ],
        ]);

        if (isset($validated['role'])) {
            $validated['role_id'] = Role::where('name', $validated['role'])->firstOrFail()->id;
            abort_if($user->is($request->user()) && $validated['role_id'] !== $user->role_id, 422, 'Anda tidak dapat mengubah role sendiri.');
            unset($validated['role']);
        }
        $user->fill($validated);
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        return response()->json(['message' => 'Akun berhasil diperbarui.']);
    }

    public function updateUserPassword(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user->update(['password' => $validated['password']]);

        return response()->json(['message' => 'Kata sandi berhasil direset.']);
    }

    public function destroyUser(Request $request, User $user): RedirectResponse|JsonResponse
    {
        abort_if(auth()->id() === $user->id, 422, 'Akun yang sedang digunakan tidak dapat dihapus.');

        try {
            DB::transaction(function () use ($user): void {
                if (! $user->delete()) {
                    throw new \RuntimeException('Akun gagal dihapus.');
                }
            });
        } catch (\Throwable $exception) {
            report($exception);

            return $request->wantsJson() ? response()->json(['message' => 'Akun gagal dihapus.'], 500)
                : back()->with('error', 'Akun gagal dihapus.');
        }

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Akun berhasil dihapus.']);
        }

        return back()->with('success', 'Akun berhasil dihapus.');
    }

}
