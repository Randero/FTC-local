<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Blank paper forms to use when the power or the network is down. Fill them in by hand,
 * then enter the visit afterwards (the sign-in screen accepts the real arrival time).
 */
class DowntimeFormController extends Controller
{
    public const FORMS = [
        'visit-sheet' => ['Clinic visit sheet', 'Sign-in, vital signs, consultation (SOAP), diagnosis, treatment and outcome on one page.', 'clipboard-list'],
        'queue-log' => ['Waiting-room log', 'One line per student: time in, class, complaint, who sent them, priority.', 'list-ordered'],
        'medication-chart' => ['Medication administration chart', 'Doses given, missed or refused, with initials. For boarders and the sick bay.', 'pill'],
        'observation-chart' => ['Sick bay observation chart', 'Vital signs, fluids and nurse notes at set intervals, with shift handover.', 'activity'],
        'excuse-slip' => ['Excuse slip', 'A blank slip for teachers: excused from class, sports or prep.', 'file-text'],
        'referral-letter' => ['Referral letter', 'Referral to hospital on the school letterhead.', 'ambulance'],
        'incident-report' => ['Injury / incident report', 'Location, witnesses, action taken.', 'triangle-alert'],
    ];

    public function index(): View
    {
        return view('forms.index', ['forms' => self::FORMS]);
    }

    public function show(string $form): View
    {
        abort_unless(isset(self::FORMS[$form]), 404);

        return view('forms.print', ['form' => $form, 'title' => self::FORMS[$form][0], 'back' => route('forms.index')]);
    }
}
