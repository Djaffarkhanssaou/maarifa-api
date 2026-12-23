<?php

namespace App\Http\Controllers;

use App\Services\GameSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** Pages publiques demandées par Google Play, et page d'administration. */
class PageController extends Controller
{
    public function privacy(): View
    {
        GameSettings::load();

        return view('privacy', ['policy' => json_decode(file_get_contents(resource_path('privacy.json')), true), 'contact' => config('maarifa.contact_email')]);
    }

    public function admin(): Response
    {
        return response(file_get_contents(public_path('admin/index.html')))->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public function deleteAccount(Request $request): View
    {
        GameSettings::load();
        $nonce = Str::random(24);
        $request->attributes->set('csp.nonce', $nonce); // seul script autorisé sur cette page

        return view('delete-account', ['nonce' => $nonce, 'contact' => config('maarifa.contact_email')]);
    }
}
