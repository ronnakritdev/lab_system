<?php

namespace App\Http\Controllers;

use App\Models\Borrowing;
use App\Models\Equipment;
use App\Models\Lab;

class DashboardController extends Controller
{
    public function index()
    {
        $done = ['approved', 'borrowed', 'returned'];
        $labs = Lab::orderBy('id')->get();

        // ตารางจำนวนเครื่องมือ: ห้อง × สถานะ
        $matrix = Equipment::selectRaw('lab_id, status, COUNT(*) AS total')
            ->groupBy('lab_id', 'status')->get()
            ->groupBy('lab_id')->map(fn ($rows) => $rows->pluck('total', 'status'));

        $kpi = [
            'total' => Equipment::count(),
            'borrowed' => Equipment::where('status', 'borrowed')->count(),
            'pending' => Borrowing::where('status', 'pending')->count(),
            'repair' => Equipment::where('status', 'repair')->count(),
        ];

        // สถิติการยืมรายเดือน (12 เดือน)
        $months = collect(range(11, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i)->format('Y-m'));
        $monthly = Borrowing::selectRaw("DATE_FORMAT(start_at, '%Y-%m') AS ym, COUNT(*) AS total")
            ->whereIn('status', $done)
            ->where('start_at', '>=', now()->startOfMonth()->subMonths(11))
            ->groupBy('ym')->pluck('total', 'ym');
        $monthlyData = $months->map(fn ($m) => (int) ($monthly[$m] ?? 0));

        // สถิติการยืมแยกตามห้อง
        $byLab = Borrowing::join('equipment', 'equipment.id', '=', 'borrowings.equipment_id')
            ->whereIn('borrowings.status', $done)
            ->selectRaw('equipment.lab_id, COUNT(*) AS total')
            ->groupBy('equipment.lab_id')->pluck('total', 'lab_id');
        $labChartData = $labs->map(fn ($l) => (int) ($byLab[$l->id] ?? 0));

        $topEquipment = Equipment::with('lab')
            ->withCount(['borrowings' => fn ($q) => $q->whereIn('status', $done)])
            ->orderByDesc('borrowings_count')->take(10)->get()
            ->filter(fn ($e) => $e->borrowings_count > 0);

        // รายการชำรุด / ส่งซ่อม / สูญหาย
        $damaged = Equipment::with(['lab', 'repairs'])->whereIn('status', ['repair', 'lost', 'unrepairable'])->get();

        $overdue = Borrowing::with('equipment.lab', 'user')
            ->where('status', 'borrowed')->where('end_at', '<', now())->get();

        $calibDue = Equipment::with('lab', 'responsible')
            ->where('needs_calibration', true)->whereNotNull('next_calibration_date')
            ->where('next_calibration_date', '<=', today()->addDays(30))
            ->whereNotIn('status', ['lost', 'retired'])
            ->orderBy('next_calibration_date')->get();

        return view('dashboard', compact(
            'labs', 'matrix', 'kpi', 'months', 'monthlyData', 'labChartData',
            'topEquipment', 'damaged', 'overdue', 'calibDue'
        ));
    }
}
