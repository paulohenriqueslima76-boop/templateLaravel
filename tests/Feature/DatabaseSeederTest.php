<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['admin.email' => 'dono@template.test', 'admin.password' => null]);
    }

    public function test_seeded_admin_can_use_the_central_panel(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'dono@template.test')->sole();

        $this->actingAs($admin)->get('/admin/tabelas')->assertOk();
        $this->assertTrue(Hash::check('password', $admin->password));
    }

    public function test_seeding_again_keeps_the_existing_admin_and_password(): void
    {
        $this->seed();
        User::query()->sole()->update(['password' => 'trocada-depois']);

        $this->seed();

        $this->assertTrue(Hash::check('trocada-depois', User::query()->sole()->password));
    }

    public function test_production_requires_a_configured_password(): void
    {
        $this->app['env'] = 'production';

        $this->assertThrows(fn () => app(DatabaseSeeder::class)->run(), RuntimeException::class, 'ADMIN_PASSWORD');
        $this->assertDatabaseEmpty('users');
    }
}
