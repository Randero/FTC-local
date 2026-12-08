<?php

namespace App\Http\Controllers\Patients;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\SchoolClass;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Annual promotion: JSS1 → JSS2 and so on, with the final class graduating into the archive. */
class PromotionController extends Controller
{
    public function create(): View
    {
        $classes = SchoolClass::query()->ordered()->with('nextClass')->withCount(['patients as active_count' => fn ($q) => $q->where('status', 'active')->where('type', 'student')])->get();

        return view('patients.promotion', ['classes' => $classes]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'classes' => ['required', 'array', 'min:1'],
            'classes.*' => ['integer', 'exists:school_classes,id'],
            'hold_back' => ['nullable', 'string', 'max:2000'],
            'confirm' => ['accepted'],
        ], ['confirm.accepted' => 'Tick the box to confirm you have backed up and want to run the promotion.']);

        $hold = collect(preg_split('/[\s,;]+/', (string) ($data['hold_back'] ?? ''), -1, PREG_SPLIT_NO_EMPTY))->map('trim')->all();
        $promoted = $graduated = $held = 0;

        // highest level first, so a student is never moved twice
        $classes = SchoolClass::query()->whereIn('id', $data['classes'])->orderByDesc('level')->get();

        DB::transaction(function () use ($classes, $hold, &$promoted, &$graduated, &$held) {
            foreach ($classes as $class) {
                $students = Patient::query()->where('school_class_id', $class->id)->where('status', 'active')->where('type', 'student')
                    ->when($hold, fn ($q) => $q->whereNotIn('admission_no', $hold));

                $held += Patient::query()->where('school_class_id', $class->id)->where('status', 'active')->whereIn('admission_no', $hold ?: [''])->count();

                if ($class->is_final || ! $class->next_class_id) {
                    $graduated += (clone $students)->count();
                    (clone $students)->update(['status' => 'graduated', 'archived_at' => now(), 'archive_reason' => 'Graduated from '.$class->name]);
                } else {
                    $promoted += (clone $students)->count();
                    (clone $students)->update(['school_class_id' => $class->next_class_id]);
                }
            }
        });

        Audit::record('update', null, "Class promotion run: $promoted promoted, $graduated graduated, $held held back", null, compact('promoted', 'graduated', 'held'));

        return redirect()->route('patients.index')->with('success', "Promotion complete: $promoted promoted, $graduated graduated and archived, $held held back.");
    }
}
