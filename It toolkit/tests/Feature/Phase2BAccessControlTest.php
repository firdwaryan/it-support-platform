<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Location;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\AdministrationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase2BAccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_protected_routes(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/settings')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/operations')->assertRedirect(route('login'));
    }

    public function test_user_can_login_with_username_only_and_logout_with_audit_logs(): void
    {
        $this->seed([AdministrationSeeder::class, AccessControlSeeder::class]);

        // Login menggunakan username (tanpa email)
        $loginResponse = $this->post(route('login.store'), [
            'username' => 'admin',
            'password' => 'password',
        ]);

        $loginResponse->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $dashboard = $this->get('/');
        $dashboard->assertStatus(200);
        $dashboard->assertSee('Administrator');

        // Logout
        $logoutResponse = $this->post(route('logout'));
        $logoutResponse->assertRedirect(route('login'));
        $this->assertGuest();

        $this->assertSame(
            1,
            AuditLog::query()->where('entity_type', 'auth')->where('action', 'login')->count()
        );
        $this->assertSame(
            1,
            AuditLog::query()->where('entity_type', 'auth')->where('action', 'logout')->count()
        );
    }

    public function test_inactive_user_cannot_login_and_deactivated_session_is_logged_out(): void
    {
        $this->seed(AccessControlSeeder::class);
        $supportRole = Role::query()->where('slug', Role::SUPPORT_SLUG)->firstOrFail();

        $user = User::factory()->create([
            'username' => 'nonaktif',
            'email' => null,
            'password' => 'password123',
            'role_id' => $supportRole->id,
            'is_active' => false,
        ]);

        $this->post(route('login.store'), [
            'username' => 'nonaktif',
            'password' => 'password123',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();

        // Jika aktif lalu dinonaktifkan saat sesi berjalan, middleware mengeluarkan user
        $user->update(['is_active' => true]);
        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $this->get('/')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_rbac_enforces_permissions_across_it_support_supervisor_and_admin(): void
    {
        $this->seed(AccessControlSeeder::class);

        // 1. IT Support: boleh akses /operations, dilarang akses /admin
        $this->signInAsRole(Role::SUPPORT_SLUG, ['name' => 'Teknisi Lapangan']);
        $this->get('/')->assertStatus(200);
        $this->get('/operations')->assertStatus(200);
        $this->get('/admin')->assertStatus(403);
        $this->get('/admin/users')->assertStatus(403);
        $this->get('/admin/settings')->assertStatus(403);

        // 2. Supervisor IT: boleh akses /admin, departemen & audit log; dilarang akses users, roles, settings
        $this->signInAsRole(Role::SUPERVISOR_SLUG, ['name' => 'Supervisor IT']);
        $this->get('/admin')->assertStatus(200);
        $this->get('/admin/departments')->assertStatus(200);
        $this->get('/admin/audit-logs')->assertStatus(200);
        $this->get('/admin/users')->assertStatus(403);
        $this->get('/admin/roles')->assertStatus(403);
        $this->get('/admin/settings')->assertStatus(403);

        // 3. Administrator: akses penuh
        $this->signInAsRole(Role::ADMIN_SLUG, ['name' => 'Super Admin']);
        $this->get('/admin')->assertStatus(200);
        $this->get('/admin/settings')->assertStatus(200);
        $this->get('/admin/users')->assertStatus(200);
        $this->get('/admin/roles')->assertStatus(200);
    }

    public function test_admin_can_manage_users_with_self_protection_and_audit_logs(): void
    {
        $this->seed([AdministrationSeeder::class, AccessControlSeeder::class]);
        $admin = $this->signInAsRole(Role::ADMIN_SLUG, ['name' => 'Admin Utama']);

        $supportRole = Role::query()->where('slug', Role::SUPPORT_SLUG)->firstOrFail();
        $dept = Department::query()->where('name', 'like', '%(IT)%')->firstOrFail();
        $loc = Location::query()->where('name', 'Ruang Server')->firstOrFail();

        // Create user (username wajib, email boleh kosong)
        $this->post(route('admin.users.store'), [
            'name' => 'Rina Support',
            'username' => 'rina.it',
            'email' => '',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'role_id' => $supportRole->id,
            'department_id' => $dept->id,
            'location_id' => $loc->id,
            'job_title' => 'IT Support Engineer',
            'is_active' => '1',
        ])->assertRedirect(route('admin.users.index'));

        $created = User::query()->where('username', 'rina.it')->first();
        $this->assertNotNull($created);
        $this->assertNull($created->email);

        // Update user
        $this->put(route('admin.users.update', $created), [
            'name' => 'Rina Senior Support',
            'username' => 'rina.it',
            'email' => '',
            'role_id' => $supportRole->id,
            'department_id' => $dept->id,
            'location_id' => $loc->id,
            'job_title' => 'Senior IT Support',
            'is_active' => '1',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertSame('Rina Senior Support', $created->fresh()->name);

        // Toggle inactive
        $this->post(route('admin.users.toggle', $created));
        $this->assertFalse($created->fresh()->is_active);

        // Tidak boleh menonaktifkan / menghapus akun sendiri
        $this->post(route('admin.users.toggle', $admin));
        $this->assertTrue($admin->fresh()->is_active);

        $this->delete(route('admin.users.destroy', $admin));
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // Delete target user
        $this->delete(route('admin.users.destroy', $created))
            ->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseMissing('users', ['id' => $created->id]);

        $this->assertSame(
            ['created', 'updated', 'toggled', 'deleted'],
            AuditLog::query()->where('entity_type', 'user')->pluck('action')->all()
        );
    }

    public function test_admin_can_manage_custom_roles_while_system_roles_are_protected(): void
    {
        $this->seed(AccessControlSeeder::class);
        $this->signInAsRole(Role::ADMIN_SLUG);

        $scriptsViewId = Permission::query()->where('slug', 'scripts.view')->value('id');
        $adminAccessId = Permission::query()->where('slug', 'admin.access')->value('id');

        // Create custom role
        $this->post(route('admin.roles.store'), [
            'name' => 'Helpdesk Viewer',
            'description' => 'Hanya melihat Script Library.',
            'permissions' => [$scriptsViewId],
        ])->assertRedirect(route('admin.roles.index'));

        $customRole = Role::query()->where('slug', 'helpdesk-viewer')->first();
        $this->assertNotNull($customRole);
        $this->assertTrue($customRole->hasPermission('scripts.view'));
        $this->assertFalse($customRole->hasPermission('scripts.manage'));

        // Update permissions
        $this->put(route('admin.roles.update', $customRole), [
            'name' => 'Helpdesk Viewer',
            'description' => 'Diperbarui.',
            'permissions' => [$scriptsViewId, $adminAccessId],
        ])->assertRedirect(route('admin.roles.index'));

        $this->assertTrue($customRole->fresh()->hasPermission('admin.access'));

        // System role cannot be deleted
        $systemRole = Role::query()->where('slug', Role::SUPPORT_SLUG)->firstOrFail();
        $this->delete(route('admin.roles.destroy', $systemRole));
        $this->assertDatabaseHas('tk_roles', ['id' => $systemRole->id]);

        // Custom role can be deleted when unused
        $this->delete(route('admin.roles.destroy', $customRole))
            ->assertRedirect(route('admin.roles.index'));
        $this->assertDatabaseMissing('tk_roles', ['id' => $customRole->id]);
    }

    public function test_logged_in_user_can_update_own_password_from_settings(): void
    {
        $user = $this->signInAsRole(Role::SUPPORT_SLUG, [
            'password' => 'old-password-123',
        ]);

        $this->put(route('settings.password'), [
            'current_password' => 'old-password-123',
            'password' => 'new-password-456',
            'password_confirmation' => 'new-password-456',
        ])->assertRedirect(route('settings'));

        $this->assertTrue(Hash::check('new-password-456', $user->fresh()->password));
    }
}
