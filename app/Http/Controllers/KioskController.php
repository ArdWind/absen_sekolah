<?php

namespace App\Http\Controllers;

use App\Models\AuthConfig;
use Illuminate\View\View;

class KioskController extends Controller
{
    public function index(): View
    {
        $config = AuthConfig::current();

        return view('kiosk.index', compact('config'));
    }
}
