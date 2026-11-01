<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UserPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private $manager;

    private $employeeRole;

    private $privilegedRole;

    protected function setUp(): void
    {
        parent::setUp();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $manageUsers = Permission::create(['name' => 'manage users', 'guard_name' => 'web']);
        $viewReports = Permission::create(['name' => 'view reports', 'guard_name' => 'web']);
        $manageStock = Permission::create(['name' => 'manage stock', 'guard_name' => 'web']);

        $managerRole = Role::create(['name' => 'user-manager', 'guard_name' => 'web']);
        $managerRole->givePermissionTo([$manageUsers, $viewReports]);
        $this->employeeRole = Role::create(['name' => 'employee', 'guard_name' => 'web']);
        $this->privilegedRole = Role::create(['name' => 'privileged', 'guard_name' => 'web']);
        $this->privilegedRole->givePermissionTo($manageStock);

        $this->manager = User::create([
            'name' => 'User Manager',
            'email' => 'manager@example.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->manager->assignRole($managerRole);
    }

    public function test_new_user_receives_only_selected_permissions_even_when_role_has_more()
    {
        $response = $this->actingAs($this->manager)->post(route('users.store'), [
            'name' => 'Inventory Clerk',
            'email' => 'clerk@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => $this->privilegedRole->name,
            'permissions' => ['view reports'],
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('users.index'));
        $user = User::where('email', 'clerk@example.com')->firstOrFail();
        $this->assertTrue($user->permissions_are_customized);
        $this->assertTrue($user->hasDirectPermission('view reports'));
        $this->assertFalse($user->hasPermissionTo('manage stock'));
        $this->assertTrue($this->privilegedRole->fresh()->hasPermissionTo('manage stock'));
    }

    public function test_user_manager_cannot_grant_permissions_they_do_not_have()
    {
        $response = $this->actingAs($this->manager)->from(route('users.create'))->post(route('users.store'), [
            'name' => 'Unauthorized User',
            'email' => 'unauthorized@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => $this->privilegedRole->name,
            'permissions' => ['manage stock'],
        ]);

        $response->assertRedirect(route('users.create'));
        $response->assertSessionHasErrors('permissions.0');
        $this->assertDatabaseMissing('users', ['email' => 'unauthorized@example.com']);
    }

    public function test_edit_form_shows_only_permissions_the_current_user_can_grant()
    {
        $response = $this->actingAs($this->manager)->get(route('users.create'));

        $response->assertOk()
            ->assertSee('value="view reports"', false)
            ->assertSee('value="privileged"', false);
    }

    public function test_editing_a_user_replaces_their_direct_permissions()
    {
        $user = User::create([
            'name' => 'Inventory Clerk',
            'email' => 'clerk@example.com',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $user->assignRole($this->employeeRole);
        $user->givePermissionTo('view reports');

        $this->actingAs($this->manager)
            ->get(route('users.edit', $user))
            ->assertOk()
            ->assertSee('value="view reports"', false);

        $response = $this->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $this->employeeRole->name,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('users.index'));
        $this->assertFalse($user->fresh()->hasDirectPermission('view reports'));
    }

    public function test_custom_permissions_are_independent_for_users_with_the_same_role()
    {
        $firstUser = User::create([
            'name' => 'First Manager',
            'email' => 'first-manager@example.com',
            'password' => bcrypt('password'),
            'is_active' => true,
            'permissions_are_customized' => true,
        ]);
        $firstUser->assignRole($this->privilegedRole);
        $firstUser->givePermissionTo('view reports');

        $secondUser = User::create([
            'name' => 'Second Manager',
            'email' => 'second-manager@example.com',
            'password' => bcrypt('password'),
            'is_active' => true,
            'permissions_are_customized' => true,
        ]);
        $secondUser->assignRole($this->privilegedRole);

        $this->assertTrue($firstUser->hasPermissionTo('view reports'));
        $this->assertFalse($firstUser->hasPermissionTo('manage stock'));
        $this->assertFalse($secondUser->hasPermissionTo('view reports'));
        $this->assertFalse($secondUser->hasPermissionTo('manage stock'));
        $this->assertTrue($this->privilegedRole->fresh()->hasPermissionTo('manage stock'));
    }
}
