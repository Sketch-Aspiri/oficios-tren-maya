<?php

namespace Tests\Feature\Oficios;

use App\Models\Estacion;
use App\Models\Oficio;
use App\Models\User;
use App\Services\Oficios\FolioService;
use App\Support\Roles;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OficiosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
        Storage::fake('local');
    }

    private function usuario(string $rol, ?Estacion $estacion = null): User
    {
        $u = User::factory()->create(['estacion_id' => $estacion?->id]);
        $u->assignRole($rol);

        return $u;
    }

    private function estacion(string $nombre = 'Puerto Morelos', ?string $clave = '23PMO'): Estacion
    {
        return Estacion::create(['nombre' => $nombre, 'clave' => $clave]);
    }

    private function datosEmitido(array $extra = []): array
    {
        return array_merge([
            'tipo' => 'emitido', 'asunto' => 'Solicitud de material', 'destinatario' => 'Dirección General',
            'fecha_oficio' => '2026-12-03',
        ], $extra);
    }

    public function test_folio_de_estacion_y_de_zona_son_consecutivos(): void
    {
        $folios = app(FolioService::class);
        $e = $this->estacion();

        $this->assertSame('T.M.M./RR.HH./23PMO/00001/2026', $folios->siguiente($e, 2026));
        $this->assertSame('T.M.M./RR.HH./23PMO/00002/2026', $folios->siguiente($e, 2026));
        $this->assertSame('TM/UAI/CGGIF/DGTZO/00001/2026', $folios->siguiente(null, 2026));
        $this->assertSame('T.M.M./RR.HH./23PMO/00001/2027', $folios->siguiente($e, 2027));
    }

    public function test_se_puede_continuar_la_numeracion_historica(): void
    {
        $folios = app(FolioService::class);
        $e = $this->estacion();
        $folios->fijarUltimo($e, 2026, 340);

        $this->assertSame('T.M.M./RR.HH./23PMO/00341/2026', $folios->siguiente($e, 2026));
    }

    public function test_estacion_sin_clave_no_genera_folio(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        app(FolioService::class)->siguiente($this->estacion('Sin clave', null), 2026);
    }

    public function test_jefatura_registra_emitido_con_folio_y_adjunto(): void
    {
        $jefe = $this->usuario(Roles::JEFE_ZONA);

        $r = $this->actingAs($jefe)->post(route('oficios.store'), $this->datosEmitido([
            'adjunto' => UploadedFile::fake()->create('oficio.pdf', 100, 'application/pdf'),
        ]));

        $oficio = Oficio::firstOrFail();
        $r->assertRedirect(route('oficios.show', $oficio));
        $this->assertSame('TM/UAI/CGGIF/DGTZO/00001/2026', $oficio->folio);
        Storage::disk('local')->assertExists($oficio->adjunto_ruta);
    }

    public function test_recibido_exige_numero_y_remitente(): void
    {
        $jefe = $this->usuario(Roles::ADMINISTRADOR);

        $this->actingAs($jefe)->post(route('oficios.store'), [
            'tipo' => 'recibido', 'asunto' => 'X', 'fecha_oficio' => '2026-12-01',
        ])->assertSessionHasErrors(['numero_externo', 'remitente']);

        $this->actingAs($jefe)->post(route('oficios.store'), [
            'tipo' => 'recibido', 'asunto' => 'Cita', 'numero_externo' => 'DG/123/2026',
            'remitente' => 'Dirección General', 'fecha_oficio' => '2026-12-01', 'fecha_limite' => '2026-12-10',
        ])->assertRedirect();

        $this->assertNull(Oficio::firstOrFail()->folio);
    }

    public function test_estacion_solo_registra_en_la_suya_aunque_mande_otra(): void
    {
        $propia = $this->estacion('Puerto Morelos', '23PMO');
        $otra = $this->estacion('Cancún', '23CUN');
        $user = $this->usuario(Roles::ESTACION, $propia);

        $this->actingAs($user)->post(route('oficios.store'), $this->datosEmitido(['estacion_id' => $otra->id]))
            ->assertRedirect();

        $oficio = Oficio::firstOrFail();
        $this->assertSame($propia->id, $oficio->estacion_id);
        $this->assertStringContainsString('23PMO', $oficio->folio);
    }

    public function test_estacion_no_ve_oficios_de_otra_y_recibe_404(): void
    {
        $propia = $this->estacion('Puerto Morelos', '23PMO');
        $otra = $this->estacion('Cancún', '23CUN');
        $ajeno = Oficio::create(['tipo' => 'recibido', 'asunto' => 'Ajeno', 'numero_externo' => 'A/1',
            'remitente' => 'X', 'fecha_oficio' => '2026-12-01', 'estacion_id' => $otra->id]);
        $user = $this->usuario(Roles::ESTACION, $propia);

        $this->actingAs($user)->get(route('oficios.show', $ajeno->id))->assertNotFound();
        $this->actingAs($user)->get(route('oficios.index'))->assertOk()->assertDontSee('Ajeno');
    }

    public function test_personal_no_accede_y_edificio_solo_lee(): void
    {
        $this->actingAs($this->usuario(Roles::PERSONAL))->get(route('oficios.index'))->assertForbidden();

        $edificio = $this->usuario(Roles::EDIFICIO);
        $this->actingAs($edificio)->get(route('oficios.index'))->assertOk();
        $this->actingAs($edificio)->post(route('oficios.store'), $this->datosEmitido())->assertForbidden();
    }

    public function test_cambio_de_estado_y_vencidos(): void
    {
        $jefe = $this->usuario(Roles::JEFE_ZONA);
        $o = Oficio::create(['tipo' => 'recibido', 'asunto' => 'Urgente', 'numero_externo' => 'B/1', 'remitente' => 'X',
            'fecha_oficio' => '2026-01-01', 'fecha_limite' => now()->subDay()->toDateString()]);

        $this->assertTrue($o->fresh()->estaVencido());
        $this->assertSame(1, Oficio::vencidos()->count());

        $this->actingAs($jefe)->put(route('oficios.estado', $o->id), ['estado' => 'atendido'])->assertRedirect();

        $this->assertSame(0, Oficio::vencidos()->count());
    }

    public function test_solo_jefatura_elimina_y_el_adjunto_exige_sesion(): void
    {
        $e = $this->estacion();
        $o = Oficio::create(['tipo' => 'recibido', 'asunto' => 'Z', 'numero_externo' => 'C/1', 'remitente' => 'X',
            'fecha_oficio' => '2026-12-01', 'estacion_id' => $e->id]);

        $this->actingAs($this->usuario(Roles::ESTACION, $e))->delete(route('oficios.destroy', $o->id))->assertForbidden();
        $this->actingAs($this->usuario(Roles::JEFE_ZONA))->delete(route('oficios.destroy', $o->id))->assertRedirect();
        $this->assertSoftDeleted($o);

        auth()->logout();
        $this->get(route('oficios.descargar', $o->id))->assertRedirect(route('login'));
    }
}
