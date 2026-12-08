<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves uploaded logos and student photos through the application itself.
 * This works on any address (localhost, the PC name, clinic.local) and on Windows without the storage symlink,
 * which is why pictures never fail to load.
 */
class MediaController extends Controller
{
    /** Logos (letterhead and system). Public, because the sign-in page shows the system logo before anyone is signed in. */
    public function brand(string $file): Response
    {
        return $this->send('school/'.$file, 'public, max-age=86400');
    }

    /** Student and staff photos. Signed-in staff only. */
    public function photo(string $file): Response
    {
        return $this->send('patients/photos/'.$file, 'private, max-age=3600');
    }

    protected function send(string $path, string $cache): Response
    {
        abort_if(str_contains($path, '..') || str_contains($path, '\\') || substr_count($path, '/') > 2, 404);
        abort_unless(Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, null, ['Cache-Control' => $cache, 'X-Content-Type-Options' => 'nosniff']);
    }
}
