<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PreferenciaController extends Controller
{
    /**
     * Invierte la preferencia de riel contraído. Vive en la sesión, no en la base.
     */
    public function menu(Request $request): RedirectResponse
    {
        $request->session()->put('menu_contraido', ! $request->session()->get('menu_contraido', false));

        return back(fallback: route('inicio'));
    }
}
