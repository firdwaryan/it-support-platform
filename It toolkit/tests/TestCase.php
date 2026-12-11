<?php

namespace Tests;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Helper pengujian untuk login cepat dengan role tertentu.
     *
     * @param  array<string, mixed>  $overrides
     */
    protected function signInAsRole(string $roleSlug = Role::ADMIN_SLUG, array $overrides = []): User
    {
        if (! Role::query()->where('slug', $roleSlug)->exists()) {
            $this->seed(AccessControlSeeder::class);
        }

        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        $user = User::factory()->create(array_merge([
            'name' => 'Pengguna',
            'role_id' => $role->id,
            'is_active' => true,
        ], $overrides));

        $this->actingAs($user);

        return $user;
    }
}
