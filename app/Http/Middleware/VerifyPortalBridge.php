<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Ecosystem\BridgeSignature;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Protege /interno/portal/*: servidor a servidor, firmado con el secreto del portal. Los errores no dicen que fallo. */
class VerifyPortalBridge
{
    public function __construct(private readonly BridgeSignature $signature) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->signature->portalConfigured()) {
            abort(404);
        }

        $ips = (array) config('ecosistema.puente.ips');

        if ($ips !== [] && ! in_array($request->ip(), $ips, true)) {
            return response()->json(['error' => 'forbidden'], 403);
        }

        if (! $this->signature->verifyPortal($request)) {
            return response()->json(['error' => 'unauthorized'], 401);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
