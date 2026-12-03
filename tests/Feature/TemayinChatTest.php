<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Roles;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Widget de Temayin IA: llamada firmada servidor a servidor, errores explicados en el panel. */
class TemayinChatTest extends TestCase
{
    use RefreshDatabase;

    private const SECRETO = 'secreto-oficios-a-temayin-de-prueba-0123456789a';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesSeeder::class);
        config(['ecosistema.temayin.secreto' => self::SECRETO, 'ecosistema.temayin.puente_url' => 'https://temayin.test', 'ecosistema.temayin.url' => 'https://temayin.test']);
    }

    private function usuario(bool $conPortal = true): User
    {
        $u = User::factory()->create();
        $u->assignRole(Roles::ADMINISTRADOR);
        if ($conPortal) {
            $u->forceFill(['portal_user_id' => (string) Str::uuid()])->save();
        }

        return $u;
    }

    public function test_el_widget_solo_aparece_con_el_puente_configurado_y_sesion(): void
    {
        $this->actingAs($this->usuario())->get(route('oficios.index'))->assertOk()
            ->assertSee('data-temayin', false)->assertSee('temayin-pregunta', false);

        config(['ecosistema.temayin.secreto' => null]);
        $this->get(route('oficios.index'))->assertOk()->assertDontSee('data-temayin', false);

        auth()->logout();
        config(['ecosistema.temayin.secreto' => self::SECRETO]);
        $this->get(route('login'))->assertOk()->assertDontSee('data-temayin', false);
    }

    public function test_la_pregunta_viaja_firmada_con_el_id_del_portal_y_devuelve_respuesta_y_fuentes(): void
    {
        $u = $this->usuario();
        Http::fake(['temayin.test/interno/chat' => Http::response([
            'respuesta' => 'Así se hace', 'fuentes' => [['titulo' => 'Oficios', 'enlace' => '/tutoriales/oficios-guia'], ['titulo' => 'Malo', 'enlace' => 'https://evil.test/x']],
        ])]);

        $r = $this->actingAs($u)->postJson(route('temayin.chat'), ['pregunta' => '¿Cómo registro un oficio?', 'historial' => [['role' => 'user', 'content' => 'hola']]])->assertOk();

        $r->assertJsonPath('respuesta', 'Así se hace')->assertJsonPath('fuentes.0.titulo', 'Oficios')->assertJsonPath('fuentes.1.url', null);
        $this->assertStringEndsWith('/tutoriales/oficios-guia', $r->json('fuentes.0.url'));

        Http::assertSent(function (Request $q) use ($u): bool {
            $esperada = hash_hmac('sha256', implode("\n", [
                'POST', '/interno/chat', '', 'oficios', $q->header('X-Puente-Fecha')[0], $q->header('X-Puente-Nonce')[0], hash('sha256', $q->body()),
            ]), self::SECRETO);

            return $q->header('X-Puente-Sistema')[0] === 'oficios' && hash_equals($esperada, $q->header('X-Puente-Firma')[0])
                && $q['portal_user_id'] === $u->portal_user_id && $q['pregunta'] === '¿Cómo registro un oficio?';
        });
    }

    public function test_errores_de_temayin_se_traducen_y_ofrecen_configurar(): void
    {
        Http::fake(['temayin.test/*' => Http::sequence()
            ->push(['codigo' => 'sin_clave', 'mensaje' => 'x'], 409)
            ->push(['codigo' => 'limite_diario', 'mensaje' => 'Llegaste al límite de preguntas de hoy.'], 429)
            ->push('<html>boom detalle interno</html>', 500)
            ->pushFailedConnection('caído')]);
        $this->actingAs($this->usuario());

        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertStatus(409)->assertJsonPath('codigo', 'sin_clave')
            ->assertJsonPath('configurar', 'https://temayin.test/mi-ia');
        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertStatus(429)->assertJsonPath('codigo', 'limite_diario');
        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertStatus(503)->assertJsonPath('codigo', 'no_disponible')->assertDontSee('boom');
        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertStatus(503);
    }

    public function test_invitado_cuenta_sin_portal_validacion_y_sin_secreto(): void
    {
        Http::fake();
        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertUnauthorized();

        $this->actingAs($this->usuario(false));
        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertStatus(404)->assertJsonPath('codigo', 'sin_cuenta');
        Http::assertNothingSent();

        $this->actingAs($this->usuario());
        $this->postJson(route('temayin.chat'), ['pregunta' => ''])->assertStatus(422);
        $this->postJson(route('temayin.chat'), ['pregunta' => str_repeat('a', 1600)])->assertStatus(422);

        config(['ecosistema.temayin.secreto' => null]);
        $this->postJson(route('temayin.chat'), ['pregunta' => 'hola'])->assertStatus(503)->assertJsonPath('codigo', 'no_disponible');
    }

    public function test_limite_por_minuto(): void
    {
        config(['ecosistema.temayin.limite_por_minuto' => 2]);
        Http::fake(['temayin.test/*' => Http::response(['respuesta' => 'ok', 'fuentes' => []])]);
        $this->actingAs($this->usuario());

        $this->postJson(route('temayin.chat'), ['pregunta' => 'a'])->assertOk();
        $this->postJson(route('temayin.chat'), ['pregunta' => 'b'])->assertOk();
        $this->postJson(route('temayin.chat'), ['pregunta' => 'c'])->assertStatus(429);
    }
}
