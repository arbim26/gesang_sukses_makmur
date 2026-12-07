<?php

namespace App\Http\Controllers;

use App\Models\MachineReport;
use Illuminate\Http\Request;

class MachineReportController extends Controller
{
    public function index(Request $request)
    {
        $query = MachineReport::query()
            ->select([
                'id',
                'report_code',
                'id_pegawai',
                'machine_name',
                'shift',
                'machine_status',
                'has_photo',
                'photo_path',
                'reported_at',
            ])
            ->with('pegawai')
            ->latest('reported_at');

        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(function ($qb) use ($q) {
                $qb->where('machine_name', 'like', "%$q%")
                   ->orWhere('id_pegawai', 'like', "%$q%")
                   ->orWhere('report_code', 'like', "%$q%");
            });
        }

        if ($request->filled('status')) {
            $query->where('machine_status', $request->status);
        }

        if ($request->filled('shift')) {
            $query->where('shift', $request->shift);
        }

        $reports  = $query->paginate(15)->withQueryString();
        $statuses = MachineReport::distinct()->pluck('machine_status');
        $shifts   = MachineReport::distinct()->pluck('shift');

        return view('machine-report.machine-reports-index', compact('reports', 'statuses', 'shifts'));
    }

    public function show(MachineReport $machineReport)
    {
        $machineReport->load('pegawai');
        return view('machine-report.machine-reports-show', compact('machineReport'));
    }
}