<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $logs = AuditLog::query()->with('user', 'patient')
            ->when($request->filled('user'), fn ($q) => $q->where('user_id', $request->query('user')))
            ->when($request->filled('event'), fn ($q) => $q->where('event', $request->query('event')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->query('to')))
            ->when($request->filled('patient'), fn ($q) => $q->whereHas('patient', fn ($p) => $p->search($request->query('patient'))))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('description', 'like', '%'.$request->query('q').'%')->orWhere('ip_address', 'like', '%'.$request->query('q').'%')))
            ->latest('created_at')->latest('id')->paginate(50)->withQueryString();

        return view('admin.audit', [
            'logs' => $logs,
            'users' => User::query()->where('school_id', $request->user()->school_id)->orderBy('name')->pluck('name', 'id')->all(),
            'events' => AuditLog::query()->select('event')->distinct()->orderBy('event')->pluck('event')->all(),
            'today' => AuditLog::query()->whereDate('created_at', today())->count(),
            'failed' => AuditLog::query()->where('event', 'login_failed')->whereDate('created_at', '>=', today()->subDays(7))->count(),
            'top' => AuditLog::query()->where('event', 'view')->whereDate('created_at', '>=', today()->subDays(7))->select('user_name', DB::raw('count(*) as c'))->groupBy('user_name')->orderByDesc('c')->limit(3)->get(),
        ]);
    }
}
