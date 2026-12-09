<?php
namespace App\Http\Controllers;

use App\Models\{Equipment, Lab};
use App\Services\QrCodeService;
use Illuminate\Http\Request;

class QrController extends Controller
{
    public function __construct(private QrCodeService $qr) {}

    // ดาวน์โหลด QR ทีละเครื่อง (SVG คมชัดทุกขนาด)
    public function single(Equipment $equipment)
    {
        $this->authorizeLab($equipment->lab_id);
        $svg  = $this->qr->svg(route('equipment.show', $equipment), 400);
        $name = preg_replace('/[^A-Za-z0-9\-_]/', '_', $equipment->asset_code);

        return response($svg, 200, [
            'Content-Type'        => 'image/svg+xml',
            'Content-Disposition' => "attachment; filename=\"QR-{$name}.svg\"",
        ]);
    }

    // หน้าพิมพ์ป้าย QR ทั้งห้อง (เลือกบางรายการได้ด้วย ?ids[]=1&ids[]=2)
    public function labels(Request $request, Lab $lab)
    {
        $this->authorizeLab($lab->id);

        $labels = $lab->equipment()
            ->where('status', '!=', 'retired')
            ->when($request->filled('ids'), fn ($q) => $q->whereIn('id', (array) $request->input('ids')))
            ->orderBy('asset_code')->get()
            ->map(fn ($e) => ['e' => $e, 'svg' => $this->qr->svg(route('equipment.show', $e), 150)]);

        return view('equipment.qr-labels', compact('lab', 'labels'));
    }
}