<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Hostel;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Services\ReportService;
use App\Support\Audit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(protected ReportService $reports) {}

    public function index(Request $request): View
    {
        $available = $this->reports->available($request->user());

        return view('reports.index', [
            'groups' => collect($available)->groupBy('group', true),
            'restricted' => collect($this->reports->catalog())->diffKeys($available),
            'detailed' => $request->user()->hasPermission('reports.detailed'),
        ]);
    }

    public function show(Request $request, string $report): View
    {
        $f = $this->reports->filters($request->query());
        $data = $this->reports->run($report, $f, $request->user());
        Audit::record('view', null, 'Opened report: '.$data['title'].' ('.$data['period'].')');

        $view = $request->boolean('print') ? 'reports.print' : 'reports.show';
        if ($request->boolean('print')) {
            Audit::record('print', null, 'Printed report: '.$data['title']);
        }

        return view($view, [
            'report' => $data, 'f' => $f, 'key' => $report, 'catalog' => $this->reports->catalog(),
            'classes' => SchoolClass::query()->ordered()->pluck('name', 'id')->all(),
            'hostels' => Hostel::query()->orderBy('name')->pluck('name', 'id')->all(),
            'terms' => Term::query()->with('session')->orderByDesc('starts_on')->get()->mapWithKeys(fn ($t) => [$t->id => $t->label])->all(),
            'back' => route('reports.index'),
        ]);
    }

    public function export(Request $request, string $report, string $format)
    {
        $f = $this->reports->filters($request->query());
        $data = $this->reports->run($report, $f, $request->user());
        $file = str($data['title'])->slug().'-'.now()->format('Ymd');
        Audit::export($data['title'].' as '.strtoupper($format), $request->query());

        return $format === 'pdf' ? $this->pdf($data, $file) : $this->xlsx($data, $file);
    }

    protected function pdf(array $data, string $file)
    {
        // a long register can take a while and needs more memory than PHP's default allows
        @ini_set('memory_limit', '768M');
        @set_time_limit(300);

        $school = School::current();
        $logo = null;
        if ($school->logo_path && Storage::disk('public')->exists($school->logo_path)) {
            $logo = 'data:'.Storage::disk('public')->mimeType($school->logo_path).';base64,'.base64_encode(Storage::disk('public')->get($school->logo_path));
        }

        // wide tables (more than six columns) print better on a landscape page
        $wide = (collect($data['sections'])->max(fn ($s) => count($s['columns'])) ?? 0) > 6;

        // verification record and QR code, as on the printed version
        \App\Support\Verification::describe('Report', null, $data['title'], null, $data['period'], collect($data['sections'])->map(fn ($s) => [$s['title'], $s['rows']])->all());
        $verification = \App\Support\Verification::issue($data['title']);
        $qr = $verification ? \App\Support\Verification::qrDataUri($verification, 220) : null;
        \App\Support\Verification::reset();

        return Pdf::loadView('reports.pdf', ['report' => $data, 'school' => $school, 'logo' => $logo, 'user' => auth()->user(), 'verification' => $verification, 'qr' => $qr])
            ->setOption(['enable_font_subsetting' => true, 'default_font' => 'DejaVu Sans'])
            ->setPaper('a4', $wide ? 'landscape' : 'portrait')
            ->download($file.'.pdf');
    }

    protected function xlsx(array $data, string $file): StreamedResponse
    {
        return response()->streamDownload(function () use ($data) {
            $writer = new Writer;
            $writer->openToFile('php://output');
            $head = (new Style)->setFontBold();
            $first = true;

            foreach ($data['sections'] ?: [['title' => 'Summary', 'columns' => [], 'rows' => []]] as $i => $s) {
                $sheet = $first ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
                $first = false;
                $sheet->setName(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '', ($i + 1).' '.$s['title']), 0, 31));

                $writer->addRow(Row::fromValues([School::current()->name], $head));
                $writer->addRow(Row::fromValues([$data['title'].' · '.$data['period']]));
                if ($i === 0) {
                    foreach ($data['stats'] ?? [] as [$label, $value]) {
                        $writer->addRow(Row::fromValues([$label, (string) $value]));
                    }
                }
                $writer->addRow(Row::fromValues([]));
                $writer->addRow(Row::fromValues([$s['title']], $head));
                $writer->addRow(Row::fromValues($s['columns'], $head));
                foreach ($s['rows'] as $row) {
                    $writer->addRow(Row::fromValues(array_map(fn ($v) => is_scalar($v) || $v === null ? $v : (string) $v, $row)));
                }
                $writer->addRow(Row::fromValues([]));
                $writer->addRow(Row::fromValues([\App\Support\Settings::get('print_footer')]));
            }
            $writer->close();
        }, $file.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
