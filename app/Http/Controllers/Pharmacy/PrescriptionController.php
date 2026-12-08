<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Dispensing;
use App\Models\DosingTemplate;
use App\Models\Item;
use App\Models\MedicationSchedule;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Visit;
use App\Services\PrescriptionSafety;
use App\Services\StockService;
use App\Support\Audit;
use App\Support\Lists;
use App\Support\Sequence;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class PrescriptionController extends Controller
{
    public function __construct(protected PrescriptionSafety $safety, protected StockService $stock) {}

    // ------------------------------------------------------------- prescribing
    public function create(Request $request, Visit $visit): View
    {
        $this->guardRestricted($visit);
        $patient = $visit->patient->load('allergies', 'conditions', 'medications', 'guardians', 'schoolClass', 'arm');
        $weight = $visit->vitals()->whereNotNull('weight_kg')->latest('recorded_at')->value('weight_kg') ?? $patient->weight_kg;

        $items = Item::query()->active()->where('type', 'drug')->withBalances()->orderBy('generic_name')->get();

        return view('pharmacy.prescriptions.create', [
            'visit' => $visit,
            'patient' => $patient,
            'weight' => $weight,
            'drugs' => $items->map(fn ($i) => [
                'id' => $i->id, 'name' => $i->full_label, 'short' => $i->display_name, 'unit' => $i->unit, 'stock' => $i->usableQty(), 'class' => $i->drug_class,
            ])->values(),
            'templates' => DosingTemplate::query()->with('item')->where('is_active', true)->orderBy('condition_name')->orderBy('weight_min_kg')->get()->map(fn ($t) => [
                'id' => $t->id, 'name' => $t->name, 'condition' => $t->condition_name, 'item_id' => $t->item_id, 'item' => $t->item->full_label, 'min' => $t->weight_min_kg, 'max' => $t->weight_max_kg,
                'dose_qty' => $t->dose_qty, 'frequency' => $t->frequency, 'route' => $t->route, 'days' => $t->duration_days, 'instructions' => $t->instructions,
            ])->values(),
            'frequencies' => collect(config('clinic.frequencies'))->map(fn ($f, $k) => ['key' => $k, 'label' => $f['label'], 'per_day' => $f['per_day']])->values(),
            'routes' => array_values(Lists::routes()),
        ]);
    }

    /** Live safety check while the prescription is being written. */
    public function check(Request $request): JsonResponse
    {
        $data = $request->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'item_id' => ['required', 'exists:items,id'],
            'dose_qty' => ['required', 'numeric', 'gt:0'],
            'doses_per_day' => ['required', 'integer', 'between:1,12'],
            'weight_kg' => ['nullable', 'numeric', 'gt:0'],
            'other_item_ids' => ['nullable', 'array'],
            'other_item_ids.*' => ['integer'],
        ]);

        $patient = Patient::query()->with('allergies', 'medications')->findOrFail($data['patient_id']);
        $item = Item::query()->findOrFail($data['item_id']);
        $others = Item::query()->whereIn('id', $data['other_item_ids'] ?? [])->get();

        return response()->json(['warnings' => $this->safety->check($patient, $item, (float) $data['dose_qty'], (int) $data['doses_per_day'], isset($data['weight_kg']) ? (float) $data['weight_kg'] : null, $others)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'visit_id' => ['required', Rule::exists('visits', 'id')->where('school_id', $request->user()->school_id)],
            'weight_kg' => ['nullable', 'numeric', 'between:3,300'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'allergy_override_reason' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', Rule::exists('items', 'id')->where('school_id', $request->user()->school_id)],
            'items.*.dose_qty' => ['required', 'numeric', 'gt:0'],
            'items.*.frequency' => ['required', Rule::in(array_keys(config('clinic.frequencies')))],
            'items.*.route' => ['required', 'string', 'max:20'],
            'items.*.duration_days' => ['required', 'integer', 'between:1,90'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.instructions' => ['nullable', 'string', 'max:255'],
        ], ['items.required' => 'Add at least one drug.']);

        $visit = Visit::query()->with('patient.allergies', 'patient.medications')->findOrFail($data['visit_id']);
        $this->guardRestricted($visit);
        $patient = $visit->patient;
        $catalogue = Item::query()->whereIn('id', collect($data['items'])->pluck('item_id'))->get()->keyBy('id');
        $chosen = $catalogue->values();

        // run the safety checks again on the server: the browser check is advice, this is the rule
        $rows = [];
        $needsOverride = false;
        foreach ($data['items'] as $row) {
            $item = $catalogue[$row['item_id']];
            $perDay = config('clinic.frequencies')[$row['frequency']]['per_day'];
            $warnings = $this->safety->check($patient, $item, (float) $row['dose_qty'], $perDay, isset($data['weight_kg']) ? (float) $data['weight_kg'] : null, $chosen->where('id', '!=', $item->id));
            $needsOverride = $needsOverride || $this->safety->hasDanger($warnings);
            $rows[] = $row + ['doses_per_day' => $perDay, 'warnings' => $warnings];
        }
        if ($needsOverride && blank($data['allergy_override_reason'] ?? null)) {
            return back()->withInput()->withErrors(['allergy_override_reason' => 'A drug on this prescription conflicts with an allergy or exceeds the safe dose. Write the clinical reason to prescribe anyway, or remove the drug.']);
        }

        $rx = DB::transaction(function () use ($data, $rows, $visit, $request) {
            $rx = Prescription::create([
                'rx_no' => Sequence::next('rx_no', 'RX', 5, true),
                'visit_id' => $visit->id,
                'patient_id' => $visit->patient_id,
                'prescribed_by' => $request->user()->id,
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
                'weight_kg' => $data['weight_kg'] ?? null,
                'allergy_override_reason' => $data['allergy_override_reason'] ?? null,
            ]);
            foreach ($rows as $r) {
                $rx->items()->create([
                    'item_id' => $r['item_id'], 'dose_qty' => $r['dose_qty'], 'frequency' => $r['frequency'], 'doses_per_day' => $r['doses_per_day'],
                    'route' => $r['route'], 'duration_days' => $r['duration_days'], 'quantity' => $r['quantity'], 'instructions' => $r['instructions'] ?? null,
                    'warnings' => $r['warnings'] ?: null, 'status' => 'pending',
                ]);
            }
            if ($visit->status === 'waiting') {
                $visit->update(['status' => 'with_clinician', 'called_at' => now(), 'attended_by' => $visit->attended_by ?? $request->user()->id]);
            }

            return $rx;
        });

        return redirect()->route('visits.show', $visit)->withFragment('prescriptions')->with('success', "Prescription {$rx->rx_no} saved and sent to the pharmacy.");
    }

    // ------------------------------------------------------------- dispensing
    public function index(Request $request): View
    {
        $status = $request->query('status', 'open');
        $prescriptions = Prescription::query()->with('patient.schoolClass', 'patient.arm', 'items.item', 'prescriber')
            ->when($status === 'open', fn ($q) => $q->whereIn('status', ['pending', 'partial']))
            ->when($status === 'dispensed', fn ($q) => $q->where('status', 'dispensed'))
            ->when($status === 'cancelled', fn ($q) => $q->where('status', 'cancelled'))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->whereHas('patient', fn ($p) => $p->search($request->query('q')))->orWhere('rx_no', 'like', '%'.$request->query('q').'%')))
            ->orderBy('created_at', $status === 'open' ? 'asc' : 'desc')->paginate(25)->withQueryString();

        return view('pharmacy.prescriptions.index', [
            'prescriptions' => $prescriptions, 'status' => $status,
            'counts' => Prescription::query()->select('status', DB::raw('count(*) as c'))->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(Request $request, Prescription $prescription): View
    {
        $this->requireAny('pharmacy.dispense', 'prescriptions.create', 'patients.medical');
        $prescription->load('patient.allergies', 'patient.medications', 'patient.schoolClass', 'patient.arm', 'patient.guardians', 'items.item', 'prescriber', 'visit');
        $patient = $prescription->patient;
        Audit::view($prescription, "Opened prescription {$prescription->rx_no}", $patient->id);

        $lines = $prescription->items->map(function (PrescriptionItem $pi) use ($patient, $prescription) {
            $batches = $pi->item->batches()->usable()->fefo()->get();
            $others = $prescription->items->where('id', '!=', $pi->id)->pluck('item');

            return [
                'line' => $pi,
                'batches' => $batches,
                'available' => (float) $batches->sum('quantity_remaining'),
                'expiredStock' => (float) $pi->item->batches()->expired()->where('quantity_remaining', '>', 0)->sum('quantity_remaining'),
                'warnings' => $this->safety->check($patient, $pi->item, $pi->dose_qty, $pi->doses_per_day, $prescription->weight_kg, $others),
            ];
        });

        return view('pharmacy.prescriptions.show', [
            'prescription' => $prescription, 'patient' => $patient, 'lines' => $lines,
            'dispensings' => Dispensing::query()->with('item', 'batch', 'dispenser')->whereIn('prescription_item_id', $prescription->items->pluck('id'))->latest('dispensed_at')->get(),
            'canDispense' => $request->user()->can('pharmacy.dispense') && ! in_array($prescription->status, ['cancelled', 'dispensed'], true) && $patient->status === 'active',
            'boarder' => $patient->residence === 'boarding' || $patient->admissions()->where('status', 'admitted')->exists(),
        ]);
    }

    public function dispense(Request $request, Prescription $prescription): RedirectResponse
    {
        $data = $request->validate([
            'dispense' => ['required', 'array'],
            'dispense.*' => ['nullable', 'numeric', 'min:0'],
            'supervise' => ['nullable', 'array'],
            'override' => ['nullable', 'boolean'],
        ]);
        abort_if(in_array($prescription->status, ['cancelled', 'dispensed'], true), 422, 'This prescription is already '.$prescription->status.'.');

        $prescription->load('patient.allergies', 'patient.medications', 'items.item');
        $patient = $prescription->patient;
        $user = $request->user();
        $dispensed = 0;

        // refuse an allergy conflict unless the dispenser explicitly confirms
        foreach ($prescription->items as $pi) {
            $qty = (float) ($data['dispense'][$pi->id] ?? 0);
            if ($qty > 0) {
                $w = $this->safety->check($patient, $pi->item, $pi->dose_qty, $pi->doses_per_day, $prescription->weight_kg, $prescription->items->where('id', '!=', $pi->id)->pluck('item'));
                if (collect($w)->contains(fn ($x) => $x['type'] === 'allergy') && ! $request->boolean('override') && blank($prescription->allergy_override_reason)) {
                    return back()->with('error', "Allergy conflict for {$pi->item->display_name}. Confirm with the prescriber, then tick “I have confirmed with the prescriber”.");
                }
            }
        }

        try {
            DB::transaction(function () use ($prescription, $data, $user, $patient, &$dispensed) {
                foreach ($prescription->items as $pi) {
                    $qty = (float) ($data['dispense'][$pi->id] ?? 0);
                    if ($qty <= 0 || $pi->status === 'cancelled') {
                        continue;
                    }
                    if ($qty > $pi->remaining() + 0.0001) {
                        throw new RuntimeException("{$pi->item->display_name}: only ".rtrim(rtrim(number_format($pi->remaining(), 2), '0'), '.').' still to dispense.');
                    }

                    $allocations = $this->stock->take($pi->item, $qty, 'dispensed', "Prescription {$prescription->rx_no} for {$patient->full_name}", $pi, $user->id);
                    foreach ($allocations as $a) {
                        Dispensing::create([
                            'prescription_item_id' => $pi->id, 'patient_id' => $patient->id, 'visit_id' => $prescription->visit_id,
                            'item_id' => $pi->item_id, 'batch_id' => $a['batch']->id, 'quantity' => $a['quantity'],
                            'dispensed_by' => $user->id, 'dispensed_at' => now(),
                        ]);
                    }

                    $newTotal = $pi->quantity_dispensed + $qty;
                    $pi->update(['quantity_dispensed' => $newTotal, 'status' => $newTotal + 0.0001 >= $pi->quantity ? 'dispensed' : 'partial']);
                    $dispensed++;

                    if (! empty($data['supervise'][$pi->id])) {
                        $this->createSchedule($pi, $patient, $prescription, $user->id);
                    }
                }
                $prescription->refresh()->refreshStatus();
            });
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($dispensed === 0) {
            return back()->with('warning', 'Nothing was dispensed. Enter a quantity for at least one drug.');
        }

        return redirect()->route('prescriptions.show', $prescription)->with('success', "Dispensed $dispensed drug".($dispensed > 1 ? 's' : '').'. Stock was deducted from the earliest-expiry batch first.');
    }

    protected function createSchedule(PrescriptionItem $pi, Patient $patient, Prescription $rx, int $userId): void
    {
        $times = config('clinic.dose_times')[min(4, max(1, $pi->doses_per_day))];
        $schedule = MedicationSchedule::create([
            'patient_id' => $patient->id, 'visit_id' => $rx->visit_id, 'prescription_item_id' => $pi->id, 'item_id' => $pi->item_id,
            'drug_name' => $pi->item->display_name, 'dose' => rtrim(rtrim(number_format($pi->dose_qty, 2), '0'), '.').' '.$pi->item->unit,
            'route' => $pi->route, 'times' => $times, 'starts_on' => today(), 'ends_on' => today()->addDays($pi->duration_days - 1),
            'source' => 'clinic', 'instructions' => $pi->instructions, 'is_active' => true, 'created_by' => $userId,
            'sickbay_admission_id' => $patient->admissions()->where('status', 'admitted')->value('id'),
        ]);
        $schedule->generateDoses();
        // doses whose time has already passed today are not chased
        $schedule->administrations()->where('status', 'pending')->where('scheduled_at', '<', now()->subHours(2))->delete();
    }

    public function cancel(Request $request, Prescription $prescription): RedirectResponse
    {
        $this->requireAny('pharmacy.dispense', 'prescriptions.create');
        abort_if($prescription->status === 'dispensed', 422, 'A fully dispensed prescription cannot be cancelled.');
        $prescription->items()->whereIn('status', ['pending'])->update(['status' => 'cancelled']);
        $prescription->refresh()->refreshStatus();

        return back()->with('success', 'Prescription cancelled. Anything already dispensed stays on record.');
    }

    // ---------------------------------------------------------------- printing
    public function print(Prescription $prescription): View
    {
        $this->requireAny('pharmacy.dispense', 'prescriptions.create', 'patients.medical');
        $prescription->load('patient.schoolClass', 'patient.arm', 'patient.allergies', 'items.item', 'prescriber.role');
        Audit::print($prescription, "prescription {$prescription->rx_no}", $prescription->patient_id);

        return view('pharmacy.prescriptions.print', ['rx' => $prescription, 'back' => route('prescriptions.show', $prescription)]);
    }

    public function label(PrescriptionItem $prescriptionItem): View
    {
        $this->requireAny('pharmacy.dispense', 'prescriptions.create');
        $prescriptionItem->load('item', 'prescription.patient.schoolClass', 'prescription.patient.arm');
        $last = Dispensing::query()->with('batch')->where('prescription_item_id', $prescriptionItem->id)->latest('dispensed_at')->first();
        Audit::print($prescriptionItem->prescription, 'drug label', $prescriptionItem->prescription->patient_id);

        return view('pharmacy.prescriptions.label', ['pi' => $prescriptionItem, 'rx' => $prescriptionItem->prescription, 'last' => $last, 'back' => route('prescriptions.show', $prescriptionItem->prescription)]);
    }
}
