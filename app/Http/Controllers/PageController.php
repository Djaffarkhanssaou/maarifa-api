<?php

namespace App\Http\Controllers;

use App\Services\GameSettings;
use Illuminate\Contracts\View\View;

/** Pages publiques demandées par Google Play. */
class PageController extends Controller
{
    public function privacy(): View
    {
        GameSettings::load();

        return view('privacy', ['policy' => json_decode(file_get_contents(resource_path('privacy.json')), true), 'contact' => config('maarifa.contact_email')]);
    }

    public function deleteAccount(): View
    {
        GameSettings::load();

        return view('delete-account', ['contact' => config('maarifa.contact_email')]);
    }
}
