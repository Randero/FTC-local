<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocumentVerification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The list of every document the clinic has printed with a QR code, with the option to withdraw one. */
class VerificationController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));
        $rows = DocumentVerification::query()
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('code', 'like', '%'.strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $term)).'%')
                ->orWhere('doc_ref', 'like', "%$term%")->orWhere('doc_type', 'like', "%$term%")->orWhere('title', 'like', "%$term%")->orWhere('issued_by_name', 'like', "%$term%")))
            ->latest('issued_at')->paginate(30)->withQueryString();

        return view('admin.verifications', ['rows' => $rows]);
    }

    public function revoke(Request $request, DocumentVerification $verification): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:200']]);
        $verification->forceFill(['revoked_at' => now(), 'revoked_reason' => $data['reason']])->save();

        return back()->with('success', 'The document was withdrawn. Anyone who scans its QR code is now told not to rely on it.');
    }

    public function restore(DocumentVerification $verification): RedirectResponse
    {
        $verification->forceFill(['revoked_at' => null, 'revoked_reason' => null])->save();

        return back()->with('success', 'The document is valid again.');
    }
}
