<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:manage users'),
        ];
    }

    public function index()
    {
        $users = User::with('roles')->orderBy('name')->paginate(20);
        return view('users.index', compact('users'));
    }

    public function create()
    {
        $roles = Role::all();
        $permissions = $this->availablePermissions();
        return view('users.create', compact('roles', 'permissions'));
    }

    public function store(Request $request)
    {
        $availablePermissionNames = $this->availablePermissions()->pluck('name')->all();
        $data = $request->validate([
            'name'      => 'required|string|max:255',
            'email'     => 'required|email|unique:users',
            'phone'     => 'nullable|string|max:20',
            'password'  => 'required|string|min:8|confirmed',
            'role'      => 'required|exists:roles,name',
            'is_active' => 'boolean',
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', 'distinct', Rule::in($availablePermissionNames)],
        ]);

        $user = User::create([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'phone'     => $data['phone'] ?? null,
            'password'  => Hash::make($data['password']),
            'is_active' => $request->is_active ?? true,
            'permissions_are_customized' => true,
        ]);

        $user->assignRole($data['role']);
        $user->syncPermissions($data['permissions'] ?? []);
        return redirect()->route('users.index')->with('success', 'تم إضافة المستخدم بنجاح');
    }

    public function edit(User $user)
    {
        $roles = Role::all();
        $permissions = $this->availablePermissions($user);
        $selectedPermissions = $user->permissions_are_customized
            ? $user->getDirectPermissions()->pluck('name')->all()
            : $user->getAllPermissions()->pluck('name')->all();

        return view('users.edit', compact('user', 'roles', 'permissions', 'selectedPermissions'));
    }

    public function update(Request $request, User $user)
    {
        $availablePermissionNames = $this->availablePermissions($user)->pluck('name')->all();
        $data = $request->validate([
            'name'      => 'required|string|max:255',
            'email'     => 'required|email|unique:users,email,' . $user->id,
            'phone'     => 'nullable|string|max:20',
            'password'  => 'nullable|string|min:8|confirmed',
            'role'      => 'required|exists:roles,name',
            'is_active' => 'boolean',
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', 'distinct', Rule::in($availablePermissionNames)],
        ]);

        $user->update([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'phone'     => $data['phone'] ?? null,
            'is_active' => $request->is_active ?? false,
            'permissions_are_customized' => true,
        ]);

        if (!empty($data['password'])) {
            $user->update(['password' => Hash::make($data['password'])]);
        }

        $user->syncRoles([$data['role']]);
        $user->syncPermissions($data['permissions'] ?? []);
        return redirect()->route('users.index')->with('success', 'تم تعديل المستخدم بنجاح');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'لا يمكنك حذف حسابك الخاص');
        }
        $user->delete();
        return redirect()->route('users.index')->with('success', 'تم حذف المستخدم');
    }

    private function availablePermissions(User $user = null)
    {
        $permissionNames = auth()->user()->getAllPermissions()->pluck('name');

        if ($user) {
            $permissionNames = $permissionNames->merge($user->getAllPermissions()->pluck('name'))->unique();
        }

        return Permission::whereIn('name', $permissionNames)->orderBy('name')->get();
    }
}
