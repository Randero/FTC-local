<?php

namespace App\Http\Controllers\Emergency;

use App\Http\Controllers\Controller;
use App\Models\EmergencyProtocol;
use Illuminate\View\View;

/** Quick-reference emergency protocols: asthma, sickle cell crisis, seizures, anaphylaxis, fractures, fainting, burns. */
class ProtocolController extends Controller
{
    public function index(): View
    {
        return view('emergency.protocols', ['protocols' => EmergencyProtocol::query()->orderBy('sort_order')->get()]);
    }

    public function show(EmergencyProtocol $protocol): View
    {
        return view('emergency.protocol', ['protocol' => $protocol, 'all' => EmergencyProtocol::query()->orderBy('sort_order')->get(['id', 'title', 'icon'])]);
    }
}
