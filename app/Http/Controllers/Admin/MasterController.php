<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Arm;
use App\Models\Complaint;
use App\Models\Diagnosis;
use App\Models\Hostel;
use App\Models\House;
use App\Models\LabTest;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Models\Vaccine;
use App\Support\Lists;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * One controller for every simple master list: classes, arms, houses, hostels, sessions, terms, diagnoses, complaints, vaccines.
 * Each list is described once in definitions(); the same two screens (list + modal form) serve them all.
 */
class MasterController extends Controller
{
    protected function definitions(): array
    {
        return [
            'classes' => ['label' => 'Classes', 'icon' => 'school', 'model' => SchoolClass::class, 'hint' => 'Set "Moves to" so annual promotion knows where each class goes. The last class graduates.',
                'columns' => ['name' => 'Class', 'level' => 'Order', 'next' => 'Moves to', 'is_final' => 'Final year', 'is_active' => 'Active'], 'order' => ['level', 'name'],
                'fields' => [
                    ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => ['required', 'string', 'max:50']],
                    ['name' => 'level', 'label' => 'Order (1 = lowest)', 'type' => 'number', 'rules' => ['required', 'integer', 'between:1,30']],
                    ['name' => 'next_class_id', 'label' => 'Moves to', 'type' => 'select', 'options' => 'classes', 'rules' => ['nullable', 'exists:school_classes,id']],
                    ['name' => 'is_final', 'label' => 'Final year (graduates after this class)', 'type' => 'checkbox', 'rules' => ['boolean']],
                    ['name' => 'is_active', 'label' => 'Active', 'type' => 'checkbox', 'rules' => ['boolean'], 'default' => true],
                ]],
            'arms' => ['label' => 'Arms', 'icon' => 'split', 'model' => Arm::class, 'columns' => ['name' => 'Arm', 'is_active' => 'Active'], 'order' => ['name'],
                'fields' => [['name' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => ['required', 'string', 'max:50']], ['name' => 'is_active', 'label' => 'Active', 'type' => 'checkbox', 'rules' => ['boolean'], 'default' => true]]],
            'houses' => ['label' => 'Houses', 'icon' => 'flag', 'model' => House::class, 'columns' => ['name' => 'House', 'colour' => 'Colour', 'is_active' => 'Active'], 'order' => ['name'],
                'fields' => [['name' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => ['required', 'string', 'max:80']], ['name' => 'colour', 'label' => 'Colour', 'type' => 'color', 'rules' => ['nullable', 'string', 'max:20']], ['name' => 'is_active', 'label' => 'Active', 'type' => 'checkbox', 'rules' => ['boolean'], 'default' => true]]],
            'hostels' => ['label' => 'Hostels', 'icon' => 'building-2', 'model' => Hostel::class, 'columns' => ['name' => 'Hostel', 'gender' => 'For', 'capacity' => 'Capacity', 'is_active' => 'Active'], 'order' => ['name'],
                'fields' => [['name' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => ['required', 'string', 'max:80']], ['name' => 'gender', 'label' => 'For', 'type' => 'select', 'options' => 'wardGenders', 'rules' => ['required', 'in:male,female,mixed']],
                    ['name' => 'capacity', 'label' => 'Capacity', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0', 'max:2000']], ['name' => 'is_active', 'label' => 'Active', 'type' => 'checkbox', 'rules' => ['boolean'], 'default' => true]]],
            'sessions' => ['label' => 'Academic sessions', 'icon' => 'calendar-range', 'model' => AcademicSession::class, 'columns' => ['name' => 'Session', 'starts_on' => 'Starts', 'ends_on' => 'Ends', 'is_current' => 'Current'], 'order' => ['-name'], 'single_current' => 'is_current',
                'fields' => [['name' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => ['required', 'string', 'max:30']], ['name' => 'starts_on', 'label' => 'Starts', 'type' => 'date', 'rules' => ['nullable', 'date']],
                    ['name' => 'ends_on', 'label' => 'Ends', 'type' => 'date', 'rules' => ['nullable', 'date', 'after_or_equal:starts_on']], ['name' => 'is_current', 'label' => 'This is the current session', 'type' => 'checkbox', 'rules' => ['boolean']]]],
            'terms' => ['label' => 'Terms', 'icon' => 'calendar-days', 'model' => Term::class, 'columns' => ['session' => 'Session', 'name' => 'Term', 'starts_on' => 'Starts', 'ends_on' => 'Ends', 'is_current' => 'Current'], 'order' => ['-starts_on'], 'single_current' => 'is_current', 'with' => ['session'],
                'fields' => [['name' => 'academic_session_id', 'label' => 'Session', 'type' => 'select', 'options' => 'sessions', 'rules' => ['required', 'exists:academic_sessions,id']], ['name' => 'name', 'label' => 'Term', 'type' => 'text', 'rules' => ['required', 'string', 'max:50']],
                    ['name' => 'starts_on', 'label' => 'Starts', 'type' => 'date', 'rules' => ['required', 'date']], ['name' => 'ends_on', 'label' => 'Ends', 'type' => 'date', 'rules' => ['required', 'date', 'after_or_equal:starts_on']], ['name' => 'is_current', 'label' => 'This is the current term', 'type' => 'checkbox', 'rules' => ['boolean']]]],
            'lab-tests' => ['label' => 'Laboratory tests', 'icon' => 'flask-conical', 'model' => LabTest::class, 'searchable' => ['name', 'category'], 'paginate' => 40,
                'hint' => 'The tests the laboratory can do. For a number test give the normal range. For a choice test list the answers separated by commas and give the normal answer, for example Positive,Negative with normal answer Negative.',
                'columns' => ['name' => 'Test', 'category' => 'Category', 'specimen' => 'Specimen', 'result_type' => 'Result', 'unit' => 'Unit', 'is_active' => 'Active'], 'order' => ['category', 'name'],
                'fields' => [
                    ['name' => 'name', 'label' => 'Test name', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']],
                    ['name' => 'category', 'label' => 'Category', 'type' => 'select', 'options' => 'labCategories', 'rules' => ['required', 'string', 'max:60']],
                    ['name' => 'specimen', 'label' => 'Specimen (blood, urine, stool, swab)', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:60']],
                    ['name' => 'result_type', 'label' => 'How the result is entered', 'type' => 'select', 'options' => 'labResultTypes', 'rules' => ['required', 'in:numeric,choice,text']],
                    ['name' => 'unit', 'label' => 'Unit (for numbers)', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:30']],
                    ['name' => 'ref_low', 'label' => 'Lowest normal (numbers)', 'type' => 'number', 'rules' => ['nullable', 'numeric']],
                    ['name' => 'ref_high', 'label' => 'Highest normal (numbers)', 'type' => 'number', 'rules' => ['nullable', 'numeric', 'gte:ref_low']],
                    ['name' => 'options', 'label' => 'Answers (choice tests, separated by commas)', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:300']],
                    ['name' => 'ref_text', 'label' => 'Normal answer (choice tests) or reference note', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:100']],
                    ['name' => 'is_active', 'label' => 'Active (can be ordered)', 'type' => 'checkbox', 'rules' => ['boolean'], 'default' => true],
                ]],
            'diagnoses' => ['label' => 'Diagnoses (ICD-10)', 'icon' => 'clipboard-list', 'model' => Diagnosis::class, 'searchable' => ['name', 'code', 'category'], 'columns' => ['code' => 'ICD-10', 'name' => 'Diagnosis', 'category' => 'Category', 'is_common' => 'Quick pick', 'is_active' => 'Active'], 'order' => ['-is_common', 'name'], 'paginate' => 30,
                'fields' => [['name' => 'code', 'label' => 'ICD-10 code', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:12']], ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => ['required', 'string', 'max:200']], ['name' => 'category', 'label' => 'Category', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:80']],
                    ['name' => 'is_common', 'label' => 'Show as a quick pick on the consultation screen', 'type' => 'checkbox', 'rules' => ['boolean']], ['name' => 'is_active', 'label' => 'Active', 'type' => 'checkbox', 'rules' => ['boolean'], 'default' => true]]],
            'complaints' => ['label' => 'Complaints', 'icon' => 'message-square-text', 'model' => Complaint::class, 'searchable' => ['name'], 'columns' => ['name' => 'Complaint', 'is_active' => 'Active'], 'order' => ['name'], 'paginate' => 40,
                'fields' => [['name' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']], ['name' => 'is_active', 'label' => 'Active', 'type' => 'checkbox', 'rules' => ['boolean'], 'default' => true]]],
            'vaccines' => ['label' => 'Vaccines', 'icon' => 'syringe', 'model' => Vaccine::class, 'columns' => ['name' => 'Vaccine', 'disease' => 'Protects against', 'doses_required' => 'Doses', 'interval_days' => 'Days between', 'is_routine' => 'Routine', 'is_active' => 'Active'], 'order' => ['name'],
                'fields' => [['name' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']], ['name' => 'disease', 'label' => 'Protects against', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:150']],
                    ['name' => 'doses_required', 'label' => 'Doses required', 'type' => 'number', 'rules' => ['required', 'integer', 'between:1,10']], ['name' => 'interval_days', 'label' => 'Days between doses', 'type' => 'number', 'rules' => ['nullable', 'integer', 'between:1,3650']],
                    ['name' => 'is_routine', 'label' => 'Routine vaccine (counted in coverage and due lists)', 'type' => 'checkbox', 'rules' => ['boolean'], 'default' => true], ['name' => 'is_active', 'label' => 'Active', 'type' => 'checkbox', 'rules' => ['boolean'], 'default' => true]]],
        ];
    }

    protected function def(string $resource): array
    {
        $d = $this->definitions()[$resource] ?? null;
        abort_unless($d, 404);

        return $d + ['key' => $resource];
    }

    public function index(): View
    {
        $defs = collect($this->definitions())->map(fn ($d, $k) => $d + ['key' => $k, 'count' => $d['model']::query()->count()]);

        return view('admin.master.index', ['lists' => $defs]);
    }

    public function list(Request $request, string $resource): View
    {
        $d = $this->def($resource);
        $query = $d['model']::query()->when($d['with'] ?? null, fn ($q, $w) => $q->with($w));
        if ($request->filled('q') && ! empty($d['searchable'])) {
            $query->where(fn ($w) => collect($d['searchable'])->each(fn ($col) => $w->orWhere($col, 'like', '%'.$request->query('q').'%')));
        }
        foreach ($d['order'] as $o) {
            str_starts_with($o, '-') ? $query->orderByDesc(substr($o, 1)) : $query->orderBy($o);
        }

        return view('admin.master.list', [
            'd' => $d, 'rows' => $query->paginate($d['paginate'] ?? 50)->withQueryString(), 'options' => $this->options(),
            'lists' => collect($this->definitions())->map(fn ($x, $k) => ['label' => $x['label'], 'icon' => $x['icon']])->all(),
        ]);
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        $d = $this->def($resource);
        $data = $this->validated($request, $d);
        $row = $d['model']::create($data);
        $this->singleCurrent($d, $row);

        return redirect()->route('master.list', $resource)->with('success', $d['label'].': added.');
    }

    /** "Add several at once": one name per line (or separated by commas) for arms, houses and hostels. */
    public function bulk(Request $request, string $resource): RedirectResponse
    {
        abort_unless(in_array($resource, ['arms', 'houses', 'hostels'], true), 404);
        $d = $this->def($resource);
        $request->validate(['names' => ['required', 'string', 'max:3000']]);

        $names = collect(preg_split('/[\r\n,;]+/', (string) $request->input('names')))->map(fn ($n) => trim(preg_replace('/\s+/', ' ', $n)))->filter()->unique(fn ($n) => mb_strtolower($n));
        $existing = $d['model']::query()->pluck('name')->map(fn ($n) => mb_strtolower($n))->all();
        $added = 0;
        foreach ($names as $name) {
            if (in_array(mb_strtolower($name), $existing, true) || mb_strlen($name) > 80) {
                continue;
            }
            $d['model']::create($resource === 'hostels' ? ['name' => $name, 'gender' => 'mixed'] : ['name' => $name]);
            $added++;
        }
        $skipped = $names->count() - $added;

        return redirect()->route('master.list', $resource)->with('success', $added.' added.'.($skipped ? " $skipped already existed or were too long, so they were skipped." : ''));
    }

    public function update(Request $request, string $resource, int $id): RedirectResponse
    {
        $d = $this->def($resource);
        $row = $d['model']::query()->findOrFail($id);
        $row->update($this->validated($request, $d));
        $this->singleCurrent($d, $row);

        return redirect()->route('master.list', $resource)->with('success', 'Saved.');
    }

    public function destroy(string $resource, int $id): RedirectResponse
    {
        $d = $this->def($resource);
        $row = $d['model']::query()->findOrFail($id);
        try {
            $row->delete();
        } catch (QueryException) {
            // referenced by patients, visits, etc.: keep the history intact and hide it instead
            if (array_key_exists('is_active', $row->getAttributes())) {
                $row->update(['is_active' => false]);

                return back()->with('warning', 'It is used by existing records, so it was turned off instead of deleted.');
            }

            return back()->with('error', 'It is used by existing records and cannot be removed.');
        }

        return back()->with('success', 'Removed.');
    }

    protected function validated(Request $request, array $d): array
    {
        $rules = collect($d['fields'])->mapWithKeys(fn ($f) => [$f['name'] => $f['rules']])->all();
        $data = $request->validate($rules);
        foreach ($d['fields'] as $f) {
            if ($f['type'] === 'checkbox') {
                $data[$f['name']] = $request->boolean($f['name']);
            }
        }

        return $data;
    }

    protected function singleCurrent(array $d, $row): void
    {
        $flag = $d['single_current'] ?? null;
        if ($flag && $row->{$flag}) {
            $d['model']::query()->where('id', '!=', $row->id)->update([$flag => false]);
        }
    }

    protected function options(): array
    {
        return [
            'classes' => SchoolClass::query()->ordered()->pluck('name', 'id')->all(),
            'sessions' => AcademicSession::query()->orderByDesc('name')->pluck('name', 'id')->all(),
            'wardGenders' => Lists::wardGenders(),
            'labCategories' => Lists::labCategories(),
            'labResultTypes' => Lists::labResultTypes(),
        ];
    }
}
