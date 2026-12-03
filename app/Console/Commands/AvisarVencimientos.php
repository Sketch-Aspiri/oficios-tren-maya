<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Oficios\VencimientosService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('oficios:avisar-vencimientos {--simular : Solo muestra lo que avisaria, sin enviar ni registrar}')]
#[Description('Avisa de oficios por vencer, que vencen hoy o ya vencidos')]
class AvisarVencimientos extends Command
{
    public function handle(VencimientosService $servicio): int
    {
        $simular = (bool) $this->option('simular');
        $filas = $servicio->procesar(simular: $simular);

        foreach ($filas as $f) {
            $this->line(sprintf('%s  %s  -> %d destinatario(s)', $f['tipo'], $f['oficio']->folio ?? $f['oficio']->numero_externo, $f['destinatarios']));
        }

        $this->info(($simular ? '[simulación] ' : '').count($filas).' aviso(s).');

        return self::SUCCESS;
    }
}
