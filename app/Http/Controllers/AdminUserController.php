<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('users.view'), 403);

        $users = User::query()
            ->with(['roles' => fn ($query) => $query->where('scope', 'platform')])
            ->orderBy('name')
            ->paginate(25);

        return view('admin.users.index', [
            'title' => 'Akun Internal',
            'users' => $users,
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->hasPermission('users.create'), 403);

        return view('admin.users.form', [
            'title' => 'Tambah Akun Internal',
            'managedUser' => new User,
            'platformRoles' => Role::where('scope', 'platform')->orderBy('name')->get(),
            'canAssignRole' => $request->user()->hasPermission('users.assign_platform_role'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('users.create'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'role_id' => ['nullable', 'integer', Rule::exists('roles', 'id')->where('scope', 'platform')],
        ]);

        DB::transaction(function () use ($request, $data): void {
            $user = new User;
            $user->forceFill([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'phone' => ! empty($data['phone']) ? trim((string) $data['phone']) : null,
                'password' => Hash::make($data['password']),
                'status' => $data['status'],
            ])->save();

            $assignedRoleCode = null;
            if (! empty($data['role_id']) && $request->user()->hasPermission('users.assign_platform_role')) {
                $role = Role::where('scope', 'platform')->findOrFail((int) $data['role_id']);
                $user->roles()->attach($role->id, ['assigned_by' => $request->user()->id]);
                $assignedRoleCode = $role->code;
            }

            DB::table('activity_logs')->insert([
                'actor_user_id' => $request->user()->id,
                'action' => 'users.created',
                'subject_type' => 'user',
                'subject_id' => $user->id,
                'before_data' => null,
                'after_data' => json_encode([
                    'name' => $user->name,
                    'email' => $user->email,
                    'status' => $user->status,
                    'platform_role' => $assignedRoleCode,
                ], JSON_THROW_ON_ERROR),
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr($request->userAgent() ?? '', 0, 500),
                'occurred_at' => now(),
            ]);
        });

        return to_route('internal.users.index')->with('status', 'Akun internal berhasil dibuat.');
    }

    public function edit(Request $request, User $user): View
    {
        abort_unless($request->user()->hasPermission('users.update'), 403);
        $user->load(['roles' => fn ($query) => $query->where('scope', 'platform')]);

        return view('admin.users.form', [
            'title' => 'Ubah Akun Internal',
            'managedUser' => $user,
            'platformRoles' => Role::where('scope', 'platform')->orderBy('name')->get(),
            'canAssignRole' => $request->user()->hasPermission('users.assign_platform_role'),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('users.update'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:12', 'max:72', 'confirmed'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'role_id' => ['nullable', 'integer', Rule::exists('roles', 'id')->where('scope', 'platform')],
        ]);

        if ($user->id === $request->user()->id && $data['status'] !== 'active') {
            throw ValidationException::withMessages(['status' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        DB::transaction(function () use ($request, $user, $data): void {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $beforeRoles = $locked->roles()->where('scope', 'platform')->pluck('code')->all();
            $before = [
                'name' => $locked->name,
                'email' => $locked->email,
                'status' => $locked->status,
                'platform_roles' => $beforeRoles,
            ];

            $payload = [
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'phone' => ! empty($data['phone']) ? trim((string) $data['phone']) : null,
                'status' => $data['status'],
            ];

            if (! empty($data['password'])) {
                $payload['password'] = Hash::make($data['password']);
            }

            $locked->forceFill($payload)->save();

            if ($request->user()->hasPermission('users.assign_platform_role')) {
                $newRoleId = ! empty($data['role_id']) ? (int) $data['role_id'] : null;
                $superAdminRole = Role::where('code', 'super_admin')->where('scope', 'platform')->first();

                if ($superAdminRole && in_array('super_admin', $beforeRoles, true) && $newRoleId !== $superAdminRole->id) {
                    $otherActiveSuperAdmins = User::query()
                        ->whereKeyNot($locked->id)
                        ->where('status', 'active')
                        ->whereHas('roles', fn ($q) => $q->where('code', 'super_admin')->where('scope', 'platform'))
                        ->count();

                    if ($otherActiveSuperAdmins === 0) {
                        throw ValidationException::withMessages(['role_id' => 'Minimal satu Super Admin aktif harus dipertahankan.']);
                    }
                }

                $platformRoleIds = Role::where('scope', 'platform')->pluck('id')->all();
                $locked->roles()->detach($platformRoleIds);

                if ($newRoleId !== null) {
                    $locked->roles()->attach($newRoleId, ['assigned_by' => $request->user()->id]);
                }
            }

            $afterRoles = $locked->roles()->where('scope', 'platform')->pluck('code')->all();

            DB::table('activity_logs')->insert([
                'actor_user_id' => $request->user()->id,
                'action' => 'users.updated',
                'subject_type' => 'user',
                'subject_id' => $locked->id,
                'before_data' => json_encode($before, JSON_THROW_ON_ERROR),
                'after_data' => json_encode([
                    'name' => $locked->name,
                    'email' => $locked->email,
                    'status' => $locked->status,
                    'platform_roles' => $afterRoles,
                ], JSON_THROW_ON_ERROR),
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr($request->userAgent() ?? '', 0, 500),
                'occurred_at' => now(),
            ]);
        });

        return to_route('internal.users.index')->with('status', 'Akun internal berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('users.deactivate'), 403);

        if ($user->id === $request->user()->id) {
            throw ValidationException::withMessages(['user' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        DB::transaction(function () use ($request, $user): void {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $oldStatus = $locked->status;
            $newStatus = $oldStatus === 'active' ? 'inactive' : 'active';

            if ($newStatus === 'inactive' && $locked->hasRole('super_admin')) {
                $otherActiveSuperAdmins = User::query()
                    ->whereKeyNot($locked->id)
                    ->where('status', 'active')
                    ->whereHas('roles', fn ($q) => $q->where('code', 'super_admin')->where('scope', 'platform'))
                    ->count();

                if ($otherActiveSuperAdmins === 0) {
                    throw ValidationException::withMessages(['user' => 'Minimal satu Super Admin aktif harus dipertahankan.']);
                }
            }

            $locked->forceFill(['status' => $newStatus])->save();

            DB::table('activity_logs')->insert([
                'actor_user_id' => $request->user()->id,
                'action' => 'users.status_changed',
                'subject_type' => 'user',
                'subject_id' => $locked->id,
                'before_data' => json_encode(['status' => $oldStatus], JSON_THROW_ON_ERROR),
                'after_data' => json_encode(['status' => $newStatus], JSON_THROW_ON_ERROR),
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr($request->userAgent() ?? '', 0, 500),
                'occurred_at' => now(),
            ]);
        });

        return back()->with('status', 'Status akun internal berhasil diperbarui.');
    }
}
