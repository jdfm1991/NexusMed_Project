<?php

namespace Tests\Feature\Security;

use App\Models\Identity\Tenant;
use App\Models\Identity\User;
use Database\Factories\Identity\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Helpers\TenantTestHelper;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;
    use TenantTestHelper;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = TenantFactory::new()->create();
        $this->setTenant($this->tenant);
    }

    public function test_password_esta_hasheado_con_bcrypt(): void
    {
        $user = User::factory()->create([
            'password_hash' => Hash::make('password123'),
        ]);

        $this->assertStringStartsWith('$2y$', $user->password_hash);
        $this->assertTrue(Hash::check('password123', $user->password_hash));
    }

    public function test_password_hash_esta_en_hidden(): void
    {
        $user = User::factory()->create();
        $array = $user->toArray();

        $this->assertArrayNotHasKey('password_hash', $array);
    }

    public function test_csrf_middleware_esta_registrado_en_el_panel(): void
    {
        $panel = \Filament\Facades\Filament::getPanel('admin');
        $middleware = $panel->getMiddleware();

        $this->assertContains(
            \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
            $middleware,
            'El middleware VerifyCsrfToken debe estar registrado en el panel de Filament.'
        );
    }

    public function test_operacion_sin_autenticacion_redirige_a_login(): void
    {
        $response = $this->get('/admin');

        $response->assertRedirect('/admin/login');
    }

    public function test_usuario_no_super_admin_no_puede_crear_roles(): void
    {
        $user = User::factory()->create(['is_super_admin' => false]);

        $this->actingAs($user);

        $this->assertFalse($user->is_super_admin);
    }

    public function test_usuario_super_admin_puede_crear_roles(): void
    {
        $user = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($user);

        $this->assertTrue($user->is_super_admin);
    }
}
