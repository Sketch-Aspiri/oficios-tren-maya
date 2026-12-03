<?php

declare(strict_types=1);

namespace App\Services\Ecosystem;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Verifica las llamadas del portal. Mismo formato que BridgeClient del portal y BridgeSignature de Tickets
 * (no cambiar uno sin los otros):
 *
 *   firma = hex(hmac_sha256(secreto, METODO \n /ruta \n consulta_normalizada \n sistema \n fecha \n nonce \n sha256(cuerpo)))
 *
 * Fecha dentro de la ventana, nonce de un solo uso y firma con el secreto del portal.
 */
final class BridgeSignature
{
    public function portalConfigured(): bool
    {
        return strlen((string) config('ecosistema.puente.secreto_portal')) >= 32;
    }

    public function verifyPortal(Request $request): bool
    {
        $date = (string) $request->header('X-Puente-Fecha', '');
        $nonce = (string) $request->header('X-Puente-Nonce', '');
        $signature = (string) $request->header('X-Puente-Firma', '');

        if (! $this->portalConfigured()
            || $request->header('X-Puente-Sistema') !== 'portal'
            || preg_match('/^\d{1,12}$/D', $date) !== 1
            || preg_match('/^[A-Za-z0-9]{20,64}$/D', $nonce) !== 1
            || abs(now()->getTimestamp() - (int) $date) > (int) config('ecosistema.puente.ventana_segundos', 300)) {
            return false;
        }

        $query = $request->query->all();
        ksort($query);

        $expected = hash_hmac('sha256', implode("\n", [
            strtoupper($request->getMethod()),
            '/'.ltrim($request->path(), '/'),
            http_build_query($query, '', '&', PHP_QUERY_RFC3986),
            'portal',
            $date,
            $nonce,
            hash('sha256', (string) $request->getContent()),
        ]), (string) config('ecosistema.puente.secreto_portal'));

        return hash_equals($expected, $signature)
            && Cache::add('ecosistema:puente:portal:'.hash('sha256', $nonce), true, 660);
    }
}
