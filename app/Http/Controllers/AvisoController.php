<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AvisoController extends Controller
{
    public function index(Request $request)
    {
        return view('avisos.index', ['avisos' => $request->user()->notifications()->paginate(20)]);
    }

    /** Abre un aviso: lo marca leido y lleva al oficio (la URL es siempre una ruta propia, construida en el servidor). */
    public function abrir(Request $request, string $aviso): RedirectResponse
    {
        $n = $request->user()->notifications()->findOrFail($aviso);
        $n->markAsRead();

        $oficioId = (int) ($n->data['oficio_id'] ?? 0);

        return $oficioId > 0 ? redirect()->route('oficios.show', $oficioId) : redirect()->route('avisos.index');
    }

    public function leerTodos(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }
}
