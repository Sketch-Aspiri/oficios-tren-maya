<?php

namespace Tests\Feature\Ecosystem;

use App\Models\Estacion;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PortalBridgeTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'a-very-long-shared-secret-of-32-chars-or-more!!';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
        config(['ecosistema.puente.secreto_portal' => self::SECRET]);
    }

    /** Llamada firmada igual que BridgeClient del portal. */
    private function llamar(string $method, string $path, array $query = [], ?array $body = null, ?string $secret = null, ?int $fecha = null)
    {
        $json = $body === null ? '' : json_encode($body);
        $date = (string) ($fecha ?? now()->getTimestamp());
        $nonce = Str::random(40);
        ksort($query);
        $firma = hash_hmac('sha256', implode("\n", [
            $method, '/'.ltrim($path, '/'), http_build_query($query, '', '&', PHP_QUERY_RFC3986), 'portal', $date, $nonce, hash('sha256', $json),
        ]), $secret ?? self::SECRET);

        $server = [
            'HTTP_X_PUENTE_SISTEMA' => 'portal', 'HTTP_X_PUENTE_FECHA' => $date,
            'HTTP_X_PUENTE_NONCE' => $nonce, 'HTTP_X_PUENTE_FIRMA' => $firma,
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
        ];
        $uri = $path.($query === [] ? '' : '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986));

        return $this->call($method, $uri, [], [], [], $server, $json);
    }

    private function alta(array $extra = []): array
    {
        return array_merge([
            'portal_user_id' => (string) Str::uuid(), 'name' => 'Ana Pérez', 'email' => 'ana@ejemplo.test',
            'password_hash' => password_hash('secreto-123', PASSWORD_BCRYPT), 'role' => 'personal',
        ], $extra);
    }

    public function test_sin_secreto_configurado_las_rutas_no_existen(): void
    {
        config(['ecosistema.puente.secreto_portal' => null]);
        $this->llamar('GET', 'interno/portal/catalogo')->assertNotFound();
    }

    public function test_firma_mala_vieja_o_repetida_se_rechaza(): void
    {
        $this->llamar('GET', 'interno/portal/catalogo', secret: 'otro-secreto-distinto-de-32-caracteres-xx')->assertUnauthorized();
        $this->llamar('GET', 'interno/portal/catalogo', fecha: now()->subMinutes(10)->getTimestamp())->assertUnauthorized();
        $this->getJson('interno/portal/catalogo')->assertUnauthorized();
        $this->llamar('GET', 'interno/portal/catalogo')->assertOk();
    }

    public function test_el_nonce_solo_sirve_una_vez(): void
    {
        $date = (string) now()->getTimestamp();
        $nonce = Str::random(40);
        $firma = hash_hmac('sha256', implode(chr(10), ['GET', '/interno/portal/catalogo', '', 'portal', $date, $nonce, hash('sha256', '')]), self::SECRET);
        $server = ['HTTP_X_PUENTE_SISTEMA' => 'portal', 'HTTP_X_PUENTE_FECHA' => $date, 'HTTP_X_PUENTE_NONCE' => $nonce,
            'HTTP_X_PUENTE_FIRMA' => $firma, 'HTTP_ACCEPT' => 'application/json'];

        $this->call('GET', 'interno/portal/catalogo', [], [], [], $server)->assertOk();
        $this->call('GET', 'interno/portal/catalogo', [], [], [], $server)->assertUnauthorized();
    }

    public function test_catalogo_lista_roles_y_estaciones_sin_datos_de_usuarios(): void
    {
        Estacion::create(['nombre' => 'Puerto Morelos', 'clave' => '23PMO']);

        $r = $this->llamar('GET', 'interno/portal/catalogo')->assertOk();
        $this->assertSame(['jefe_zona', 'administrador', 'edificio', 'estacion', 'personal'], array_column($r->json('roles'), 'clave'));
        $this->assertSame('Puerto Morelos', $r->json('estaciones.0.nombre'));
    }

    public function test_alta_crea_la_cuenta_con_la_misma_contrasena_y_es_idempotente(): void
    {
        $datos = $this->alta();

        $this->llamar('POST', 'interno/portal/cuentas', body: $datos)->assertOk()->assertJson(['estado' => 'creada']);

        $u = User::where('email', 'ana@ejemplo.test')->firstOrFail();
        $this->assertTrue($u->hasRole(Roles::PERSONAL));
        $this->assertSame($datos['password_hash'], $u->password);
        $this->post('/login', ['email' => 'ana@ejemplo.test', 'password' => 'secreto-123'])->assertRedirect();
        $this->assertAuthenticatedAs($u);

        $this->llamar('POST', 'interno/portal/cuentas', body: $datos)->assertOk()->assertJson(['estado' => 'ya_aprovisionada']);
        $this->assertSame(1, User::count());
    }

    public function test_alta_con_correo_ajeno_da_409_y_no_toca_esa_cuenta(): void
    {
        $existente = User::factory()->create(['email' => 'ana@ejemplo.test']);

        $this->llamar('POST', 'interno/portal/cuentas', body: $this->alta())->assertStatus(409);

        $this->assertNull($existente->fresh()->portal_user_id);
    }

    public function test_alta_valida_hash_rol_y_estacion(): void
    {
        $this->llamar('POST', 'interno/portal/cuentas', body: $this->alta(['password_hash' => 'texto-plano']))->assertUnprocessable();
        $this->llamar('POST', 'interno/portal/cuentas', body: $this->alta(['role' => 'superadmin']))->assertUnprocessable();
        $this->llamar('POST', 'interno/portal/cuentas', body: $this->alta(['role' => 'estacion']))->assertUnprocessable();

        $e = Estacion::create(['nombre' => 'Cancún', 'clave' => '23CUN']);
        $this->llamar('POST', 'interno/portal/cuentas', body: $this->alta(['role' => 'estacion', 'estacion_id' => $e->id]))->assertOk();
        $this->assertSame($e->id, User::firstOrFail()->estacion_id);
    }

    public function test_baja_reactivacion_y_cambio_de_rol_por_portal_user_id(): void
    {
        $datos = $this->alta();
        $this->llamar('POST', 'interno/portal/cuentas', body: $datos);
        $ruta = 'interno/portal/cuentas/'.$datos['portal_user_id'];

        $this->llamar('PUT', $ruta, body: ['estado' => 'inactivo'])->assertOk();
        $u = User::firstOrFail();
        $this->assertFalse($u->activo);
        $this->post('/login', ['email' => 'ana@ejemplo.test', 'password' => 'secreto-123']);
        $this->assertGuest();

        $this->llamar('PUT', $ruta, body: ['estado' => 'activo', 'role' => 'edificio'])->assertOk();
        $this->assertTrue($u->fresh()->activo);
        $this->assertTrue($u->fresh()->hasRole(Roles::EDIFICIO));
        $this->assertFalse($u->fresh()->hasRole(Roles::PERSONAL));

        $this->llamar('PUT', 'interno/portal/cuentas/'.Str::uuid(), body: ['estado' => 'inactivo'])->assertNotFound();
        $this->llamar('PUT', 'interno/portal/cuentas/no-es-uuid', body: ['estado' => 'inactivo'])->assertNotFound();
    }

    public function test_no_se_puede_dar_de_baja_a_la_ultima_jefatura(): void
    {
        $datos = $this->alta(['email' => 'jefe@ejemplo.test', 'role' => 'jefe_zona']);
        $this->llamar('POST', 'interno/portal/cuentas', body: $datos);
        $ruta = 'interno/portal/cuentas/'.$datos['portal_user_id'];

        $this->llamar('PUT', $ruta, body: ['estado' => 'inactivo'])->assertStatus(409);
        $this->llamar('PUT', $ruta, body: ['role' => 'personal'])->assertStatus(409);
        $this->assertTrue(User::firstOrFail()->activo);

        $otro = User::factory()->create();
        $otro->assignRole(Roles::ADMINISTRADOR);
        $this->llamar('PUT', $ruta, body: ['estado' => 'inactivo'])->assertOk();
    }

    public function test_listado_no_expone_contrasenas(): void
    {
        $this->llamar('POST', 'interno/portal/cuentas', body: $this->alta());

        $r = $this->llamar('GET', 'interno/portal/cuentas', ['limite' => 10])->assertOk();

        $this->assertTrue($r->json('cuentas.0.emparejada'));
        $this->assertStringNotContainsString('password', $r->getContent());
    }
}
