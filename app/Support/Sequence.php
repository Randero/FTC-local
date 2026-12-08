<?php

namespace App\Support;

use App\Models\School;
use Illuminate\Support\Facades\DB;

/** Gap-free, race-safe numbering for clinic numbers, visits, prescriptions and the like. */
class Sequence
{
    public static function next(string $name, string $prefix, int $pad = 5, bool $withYear = false): string
    {
        $schoolId = School::currentId();

        $n = DB::transaction(function () use ($schoolId, $name) {
            $row = DB::table('sequences')->where('school_id', $schoolId)->where('name', $name)->lockForUpdate()->first();
            if (! $row) {
                DB::table('sequences')->insert(['school_id' => $schoolId, 'name' => $name, 'value' => 1]);

                return 1;
            }
            DB::table('sequences')->where('id', $row->id)->update(['value' => $row->value + 1]);

            return $row->value + 1;
        });

        $mid = $withYear ? '-'.now()->format('y') : '';

        return $prefix.$mid.'-'.str_pad((string) $n, $pad, '0', STR_PAD_LEFT);
    }
}
