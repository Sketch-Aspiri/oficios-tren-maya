<?php

namespace Tests\Feature\Oficios;

use App\Models\Estacion;
use App\Models\Oficio;
use App\Models\User;
use App\Notifications\AvisoOficio;
use App\Services\Oficios\VencimientosService;
use App\Support\Roles;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TurnadoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
    }

    private function usuario(string $rol, ?Estacion $e = null, array $extra = []): User
    {
        $u = User::factory()->create(array_merge(['estacion_id' => $e?->id], $extra));
        $u->assignRole($rol);

        return $u;
    }

    private function oficio(array $extra = []): Oficio
    {
        return Oficio::create(array_merge([
            'tipo' => 'recibido', 'asunto' => 'Asunto', 'numero_externo' => 'DG/1/2026',
            'remitente' => 'DG', 'fecha_oficio' => '2026-12-01',
        ], $extra));
    }

    public function test_jefatura_turna_y_el_usuario_recibe_aviso_y_ve_el_oficio(): void
    {
        $jefe = $this->usuario(Roles::JEFE_ZONA);
        $personal = $this->usuario(Roles::PERSONAL);
        $o = $this->oficio();

        $this->actingAs($jefe)->post(route('oficios.turnos.store', $o->id), [
            'usuarios' => [$personal->id], 'instrucciones' => 'Responder esta semana',
        ])->assertRedirect();

        $this->assertSame(Oficio::EN_ATENCION, $o->fresh()->estado);
        $this->assertSame(1, $personal->unreadNotifications()->count());

        $this->actingAs($personal)->get(route('oficios.show', $o->id))->assertOk()->assertSee('Responder esta semana');
    }

    public function test_personal_sin_turno_no_ve_el_oficio(): void
    {
        $o = $this->oficio();
        $this->actingAs($this->usuario(Roles::PERSONAL))->get(route('oficios.show', $o->id))->assertNotFound();
    }

    public function test_turnar_dos_veces_no_duplica(): void
    {
        $jefe = $this->usuario(Roles::ADMINISTRADOR);
        $p = $this->usuario(Roles::PERSONAL);
        $o = $this->oficio();

        foreach ([1, 2] as $_) {
            $this->actingAs($jefe)->post(route('oficios.turnos.store', $o->id), ['usuarios' => [$p->id]]);
        }

        $this->assertSame(1, $o->turnos()->count());
        $this->assertSame(1, $p->notifications()->count());
    }

    public function test_estacion_solo_turna_a_su_gente(): void
    {
        $e1 = Estacion::create(['nombre' => 'A', 'clave' => '23A']);
        $e2 = Estacion::create(['nombre' => 'B', 'clave' => '23B']);
        $jefeEst = $this->usuario(Roles::ESTACION, $e1);
        $propio = $this->usuario(Roles::PERSONAL, $e1);
        $ajeno = $this->usuario(Roles::PERSONAL, $e2);
        $o = $this->oficio(['estacion_id' => $e1->id]);

        $this->actingAs($jefeEst)->post(route('oficios.turnos.store', $o->id), ['usuarios' => [$ajeno->id]])->assertStatus(422);
        $this->assertSame(0, $o->turnos()->count());

        $this->actingAs($jefeEst)->post(route('oficios.turnos.store', $o->id), ['usuarios' => [$propio->id, $ajeno->id]])->assertRedirect();
        $this->assertSame([$propio->id], $o->turnos()->pluck('user_id')->all());
    }

    public function test_quien_recibe_un_turno_no_puede_turnar_ni_cambiar_estado(): void
    {
        $p = $this->usuario(Roles::PERSONAL);
        $otro = $this->usuario(Roles::PERSONAL);
        $o = $this->oficio();
        $o->turnos()->create(['user_id' => $p->id]);

        $this->actingAs($p)->post(route('oficios.turnos.store', $o->id), ['usuarios' => [$otro->id]])->assertForbidden();
        $this->actingAs($p)->put(route('oficios.estado', $o->id), ['estado' => 'atendido'])->assertForbidden();
    }

    public function test_atender_cierra_el_oficio_cuando_todos_atienden_y_solo_el_dueno_puede(): void
    {
        $a = $this->usuario(Roles::PERSONAL);
        $b = $this->usuario(Roles::PERSONAL);
        $o = $this->oficio(['estado' => Oficio::EN_ATENCION]);
        $ta = $o->turnos()->create(['user_id' => $a->id]);
        $o->turnos()->create(['user_id' => $b->id]);

        $this->actingAs($b)->post(route('oficios.turnos.atender', [$o->id, $ta->id]))->assertNotFound();

        $this->actingAs($a)->post(route('oficios.turnos.atender', [$o->id, $ta->id]))->assertRedirect();
        $this->assertSame(Oficio::EN_ATENCION, $o->fresh()->estado);

        $tb = $o->turnos()->where('user_id', $b->id)->first();
        $this->actingAs($b)->post(route('oficios.turnos.atender', [$o->id, $tb->id]));
        $this->assertSame(Oficio::ATENDIDO, $o->fresh()->estado);
    }

    public function test_vencimientos_avisan_una_sola_vez_por_tipo(): void
    {
        $hoy = Carbon::parse('2026-12-10');
        $creador = $this->usuario(Roles::JEFE_ZONA);
        $turnado = $this->usuario(Roles::PERSONAL);
        $o = $this->oficio(['fecha_limite' => '2026-12-13', 'creado_por' => $creador->id]);
        $o->turnos()->create(['user_id' => $turnado->id]);
        $lejano = $this->oficio(['numero_externo' => 'X/2', 'fecha_limite' => '2026-12-30']);

        $servicio = app(VencimientosService::class);

        $this->assertCount(1, $servicio->procesar($hoy, simular: true));
        $this->assertSame(0, $turnado->notifications()->count());

        $this->assertCount(1, $servicio->procesar($hoy));
        $this->assertCount(0, $servicio->procesar($hoy));
        $this->assertSame(1, $turnado->notifications()->count());
        $this->assertSame(1, $creador->notifications()->count());
        $this->assertSame(AvisoOficio::POR_VENCER, $turnado->notifications()->first()->data['tipo']);

        // Cambia el tipo: se vuelve a avisar.
        $this->assertCount(1, $servicio->procesar(Carbon::parse('2026-12-13')));
        $this->assertCount(1, $servicio->procesar(Carbon::parse('2026-12-14')));
    }

    public function test_atendidos_e_inactivos_no_reciben_aviso_de_vencimiento(): void
    {
        $inactivo = $this->usuario(Roles::PERSONAL, null, ['activo' => false]);
        $o = $this->oficio(['fecha_limite' => '2026-12-10']);
        $o->turnos()->create(['user_id' => $inactivo->id]);
        $atendido = $this->oficio(['numero_externo' => 'Y/1', 'fecha_limite' => '2026-12-10', 'estado' => Oficio::ATENDIDO]);

        $r = app(VencimientosService::class)->procesar(Carbon::parse('2026-12-10'));

        $this->assertCount(1, $r);
        $this->assertSame(0, $inactivo->notifications()->count());
    }

    public function test_comando_simular_no_registra_nada(): void
    {
        $this->oficio(['fecha_limite' => now()->toDateString()]);

        $this->artisan('oficios:avisar-vencimientos --simular')->assertSuccessful();
        $this->assertDatabaseCount('oficio_avisos', 0);

        $this->artisan('oficios:avisar-vencimientos')->assertSuccessful();
        $this->assertDatabaseCount('oficio_avisos', 1);
    }

    public function test_abrir_un_aviso_lo_marca_leido_y_es_privado(): void
    {
        $p = $this->usuario(Roles::PERSONAL);
        $otro = $this->usuario(Roles::PERSONAL);
        $o = $this->oficio();
        $p->notify(new AvisoOficio($o, AvisoOficio::TURNADO));
        $aviso = $p->notifications()->first();

        $this->actingAs($otro)->get(route('avisos.abrir', $aviso->id))->assertNotFound();
        $this->actingAs($p)->get(route('avisos.abrir', $aviso->id))->assertRedirect(route('oficios.show', $o->id));
        $this->assertSame(0, $p->unreadNotifications()->count());
        $this->actingAs($p)->get(route('avisos.index'))->assertOk();
    }
}
