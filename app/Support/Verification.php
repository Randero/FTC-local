<?php

namespace App\Support;

use App\Models\DocumentVerification;
use App\Models\School;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Throwable;

/**
 * Document verification: every official printout gets a short code and a QR code that opens the public
 * "Verify a document" page. Print views describe their document with describe(); the print layout, the letterhead
 * and the PDF reports then call issue() to get (or reuse) the record and show the QR code.
 */
class Verification
{
    /** @var array<string,mixed>|null */
    protected static ?array $pending = null;

    protected static ?DocumentVerification $issued = null;

    /** Called by a print view before the layout draws the letterhead. */
    public static function describe(string $type, ?string $ref, string $title, ?string $subject = null, ?string $summary = null, mixed $content = null): void
    {
        self::$pending = compact('type', 'ref', 'title', 'subject', 'summary', 'content');
        self::$issued = null;
    }

    /** Forget the current document (used between requests in long-running processes and tests). */
    public static function reset(): void
    {
        self::$pending = null;
        self::$issued = null;
    }

    /** "Amina Grace Obi" => "A. G. O." Patient names never appear on the public verification page. */
    public static function mask(?string $name): ?string
    {
        if (blank($name)) {
            return null;
        }

        return collect(preg_split('/\s+/', trim($name)))->filter()->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)).'.')->implode(' ');
    }

    /** Create (or reuse) the record for the document described by describe(). Never throws: a document must still print. */
    public static function issue(?string $fallbackTitle = null): ?DocumentVerification
    {
        if (self::$issued) {
            return self::$issued;
        }

        try {
            $d = self::$pending ?? ['type' => 'Document', 'ref' => null, 'title' => $fallbackTitle ?: 'Document', 'subject' => null, 'summary' => null, 'content' => null];
            $user = auth()->user();
            $school = School::current();

            // Documents with a reference number keep one code for every reprint of the same content.
            // Reports and other reference-less documents share a code for identical content printed on the same day.
            $fingerprint = hash('sha256', json_encode([$school->id, $d['type'], $d['ref'], $d['title'], $d['subject'], $d['summary'], $d['content'], $d['ref'] ? null : now()->toDateString()]));

            $record = DocumentVerification::query()->where('school_id', $school->id ?? 1)->where('fingerprint', $fingerprint)->first();
            if (! $record) {
                $record = DocumentVerification::create([
                    'school_id' => $school->id ?? 1, 'code' => self::newCode(), 'doc_type' => mb_substr($d['type'], 0, 80), 'doc_ref' => $d['ref'],
                    'title' => mb_substr($d['title'], 0, 160), 'subject' => $d['subject'], 'summary' => $d['summary'] ? mb_substr($d['summary'], 0, 255) : null,
                    'fingerprint' => $fingerprint, 'issued_by' => $user?->id, 'issued_by_name' => $user?->name, 'issued_by_role' => $user?->role?->name,
                    'issued_at' => now(),
                ]);
            }

            return self::$issued = $record;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    protected static function newCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $code = '';
            for ($i = 0; $i < 12; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (DocumentVerification::query()->where('code', $code)->exists());

        return $code;
    }

    /** The address the QR code opens. Set in School and clinic settings so phones on the school network can reach it. */
    public static function url(string $code): string
    {
        $base = trim((string) Settings::get('verify_base_url', ''));
        $base = $base !== '' ? rtrim($base, '/') : rtrim((string) config('app.url'), '/');

        return $base.route('verify.show', $code, false);
    }

    public static function baseLabel(): string
    {
        $base = trim((string) Settings::get('verify_base_url', '')) ?: (string) config('app.url');

        return preg_replace('#^https?://#', '', rtrim($base, '/'));
    }

    /** The QR code as an image data URI (SVG), usable in a web page and in PDF files alike. */
    public static function qrDataUri(DocumentVerification $record, int $size = 160): ?string
    {
        try {
            $writer = new Writer(new ImageRenderer(new RendererStyle($size, 0), new SvgImageBackEnd));
            $svg = $writer->writeString(self::url($record->code), 'utf-8', ErrorCorrectionLevel::M());

            return 'data:image/svg+xml;base64,'.base64_encode($svg);
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}
