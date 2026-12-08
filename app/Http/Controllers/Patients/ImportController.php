<?php

namespace App\Http\Controllers\Patients;

use App\Http\Controllers\Controller;
use App\Models\Arm;
use App\Models\Hostel;
use App\Models\House;
use App\Models\Patient;
use App\Models\SchoolClass;
use App\Support\Audit;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Bulk import of students from Excel (.xlsx) or CSV.
 * Step 1 uploads the file and shows a checked preview; step 2 confirms and writes the rows.
 */
class ImportController extends Controller
{
    protected const COLUMNS = [
        'admission_no', 'first_name', 'last_name', 'other_names', 'gender', 'date_of_birth', 'class', 'arm', 'house', 'hostel',
        'residence', 'blood_group', 'genotype', 'guardian_name', 'guardian_relationship', 'guardian_phone', 'guardian_email',
    ];

    public function create(): View
    {
        return view('patients.import', ['columns' => self::COLUMNS, 'preview' => null]);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $writer = new CsvWriter;
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValues(self::COLUMNS));
            $writer->addRow(Row::fromValues(['2026/0001', 'Ada', 'Okafor', '', 'female', '2012-03-14', 'JSS1', 'A', 'Blue House', 'Girls Hostel A', 'boarding', 'O+', 'AA', 'Mrs Okafor', 'Mother', '08031234567', 'mother@example.com']));
            $writer->close();
        }, 'student-import-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function preview(Request $request): View
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:10240']]);

        $ext = strtolower($request->file('file')->getClientOriginalExtension()) === 'xlsx' ? 'xlsx' : 'csv';
        $token = Str::uuid()->toString();
        File::ensureDirectoryExists(storage_path('app/imports'));
        $request->file('file')->move(storage_path('app/imports'), "$token.$ext");

        $result = $this->parse(storage_path("app/imports/$token.$ext"), $ext);

        return view('patients.import', [
            'columns' => self::COLUMNS,
            'preview' => $result + ['token' => $token, 'ext' => $ext, 'filename' => $request->file('file')->getClientOriginalName()],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['token' => ['required', 'uuid'], 'ext' => ['required', 'in:csv,xlsx'], 'update_existing' => ['boolean']]);
        $path = storage_path("app/imports/{$data['token']}.{$data['ext']}");
        abort_unless(File::exists($path), 404, 'The uploaded file has expired. Upload it again.');

        $parsed = $this->parse($path, $data['ext']);
        $created = $updated = $skipped = 0;

        Audit::disable(); // one summary entry is written instead of thousands
        try {
            DB::transaction(function () use ($parsed, $request, &$created, &$updated, &$skipped) {
                foreach ($parsed['rows'] as $row) {
                    if ($row['errors']) {
                        $skipped++;

                        continue;
                    }
                    $attrs = $row['attrs'];
                    $existing = $attrs['admission_no'] ? Patient::query()->where('admission_no', $attrs['admission_no'])->first() : null;

                    if ($existing) {
                        if ($request->boolean('update_existing')) {
                            $existing->update($attrs);
                            $updated++;
                        } else {
                            $skipped++;
                        }

                        continue;
                    }

                    $patient = Patient::create($attrs + ['type' => 'student', 'status' => 'active']);
                    if ($row['guardian']) {
                        $patient->guardians()->create($row['guardian'] + ['is_preferred' => true]);
                    }
                    $created++;
                }
            });
        } finally {
            Audit::enable();
        }

        File::delete($path);
        Audit::record('create', null, "Imported students from file: $created added, $updated updated, $skipped skipped", null, compact('created', 'updated', 'skipped'));

        return redirect()->route('patients.index')->with('success', "Import finished: $created added, $updated updated, $skipped skipped.");
    }

    // ---------------------------------------------------------------------- parsing
    /** @return array{rows:array,ok:int,bad:int,duplicates:int,headers:array} */
    protected function parse(string $path, string $ext): array
    {
        $reader = $ext === 'xlsx' ? new XlsxReader : new CsvReader;
        $reader->open($path);

        $byName = fn ($model) => $model::query()->get(['id', 'name'])->mapWithKeys(fn ($m) => [Str::lower($m->name) => $m->id])->all();
        $maps = [
            'class' => $byName(SchoolClass::class),
            'arm' => $byName(Arm::class),
            'house' => $byName(House::class),
            'hostel' => $byName(Hostel::class),
        ];
        $existing = Patient::query()->whereNotNull('admission_no')->pluck('id', 'admission_no')->all();

        $headers = null;
        $rows = [];
        $seen = [];
        $line = 0;

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $line++;
                    $cells = array_map(fn ($c) => $c instanceof \DateTimeInterface ? $c->format('Y-m-d') : trim((string) $c), $row->toArray());
                    if ($headers === null) {
                        $headers = array_map(fn ($h) => Str::snake(Str::lower(trim($h))), $cells);

                        continue;
                    }
                    if (count(array_filter($cells, fn ($c) => $c !== '')) === 0) {
                        continue;
                    }
                    $values = [];
                    foreach ($headers as $i => $h) {
                        $values[$h] = $cells[$i] ?? '';
                    }
                    $rows[] = $this->buildRow($line, $values, $maps, $existing, $seen);
                }
                break; // first sheet only
            }
        } finally {
            $reader->close();
        }

        return [
            'rows' => $rows,
            'headers' => $headers ?? [],
            'ok' => collect($rows)->where('errors', [])->count(),
            'bad' => collect($rows)->filter(fn ($r) => $r['errors'])->count(),
            'duplicates' => collect($rows)->where('duplicate', true)->count(),
        ];
    }

    protected function buildRow(int $line, array $v, array $maps, array $existing, array &$seen): array
    {
        $errors = [];
        $get = fn ($k) => ($v[$k] ?? '') === '' ? null : $v[$k];

        $first = $get('first_name');
        $last = $get('last_name');
        if (! $first) {
            $errors[] = 'first name missing';
        }
        if (! $last) {
            $errors[] = 'last name missing';
        }

        $gender = $get('gender') ? Str::lower(substr($get('gender'), 0, 1)) : null;
        $gender = $gender === 'm' ? 'male' : ($gender === 'f' ? 'female' : null);
        if (! $gender) {
            $errors[] = 'gender must be male or female';
        }

        $dob = null;
        if ($get('date_of_birth')) {
            $dob = $this->date($get('date_of_birth'));
            if (! $dob) {
                $errors[] = 'date of birth not understood';
            }
        }

        $lookup = function (string $key, ?string $value) use (&$errors, $maps) {
            if (! $value) {
                return null;
            }
            $id = $maps[$key][Str::lower($value)] ?? null;
            if (! $id) {
                $errors[] = "$key \"$value\" does not exist";
            }

            return $id;
        };

        $adm = $get('admission_no');
        $duplicate = $adm && (isset($existing[$adm]) || isset($seen[$adm]));
        if ($adm) {
            $seen[$adm] = true;
        }

        $residence = Str::lower($get('residence') ?? '');
        $residence = in_array($residence, ['boarding', 'boarder', 'b']) ? 'boarding' : 'day';

        $bg = $get('blood_group') ? strtoupper($get('blood_group')) : null;
        if ($bg && ! in_array($bg, config('clinic.blood_groups'))) {
            $errors[] = "blood group \"$bg\" not recognised";
            $bg = null;
        }
        $gt = $get('genotype') ? strtoupper($get('genotype')) : null;
        if ($gt && ! in_array($gt, config('clinic.genotypes'))) {
            $errors[] = "genotype \"$gt\" not recognised";
            $gt = null;
        }

        $guardian = $get('guardian_name') ? [
            'name' => $get('guardian_name'), 'relationship' => $get('guardian_relationship'), 'phone' => $get('guardian_phone'), 'email' => $get('guardian_email'),
        ] : null;

        return [
            'line' => $line,
            'errors' => $errors,
            'duplicate' => $duplicate,
            'name' => trim("$first $last"),
            'class' => $get('class'),
            'attrs' => [
                'admission_no' => $adm, 'first_name' => $first, 'last_name' => $last, 'other_names' => $get('other_names'),
                'gender' => $gender, 'date_of_birth' => $dob,
                'school_class_id' => $lookup('class', $get('class')), 'arm_id' => $lookup('arm', $get('arm')),
                'house_id' => $lookup('house', $get('house')), 'hostel_id' => $lookup('hostel', $get('hostel')),
                'residence' => $residence, 'blood_group' => $bg, 'genotype' => $gt,
            ],
            'guardian' => $guardian,
        ];
    }

    protected function date(string $value): ?string
    {
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'm/d/Y'] as $format) {
            try {
                $d = Carbon::createFromFormat($format, $value);
                if ($d && $d->format($format) === $value && $d->year > 1950 && $d->lt(now())) {
                    return $d->format('Y-m-d');
                }
            } catch (Throwable) {
            }
        }

        return null;
    }
}
