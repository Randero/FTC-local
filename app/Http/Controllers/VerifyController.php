<?php

namespace App\Http\Controllers;

use App\Models\DocumentVerification;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Public "Verify a document" pages. Anyone holding a printout can scan its QR code or type the code. No sign-in, no clinical details. */
class VerifyController extends Controller
{
    public function index(): View
    {
        return view('verify.index', ['school' => School::query()->first()]);
    }

    public function lookup(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:30']], ['code.required' => 'Type the verification code printed under the QR code.']);
        $code = $this->normalise($data['code']);

        return redirect()->route('verify.show', $code ?: 'invalid');
    }

    public function show(string $code): View
    {
        $record = DocumentVerification::query()->with('school')->where('code', $this->normalise($code))->first();
        if ($record) {
            $record->increment('checks');
            $record->forceFill(['last_checked_at' => now()])->saveQuietly();
        }

        return view('verify.show', ['record' => $record, 'school' => $record?->school ?? School::query()->first(), 'typed' => $this->normalise($code)]);
    }

    protected function normalise(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
    }
}
