<?php
namespace App\Http\Controllers;

use App\Exports\LabReportExport;
use App\Models\Lab;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function export(Request $request)
    {
        $data = $request->validate([
            'lab_id' => 'nullable|exists:labs,id',
            'from'   => 'required|date',
            'to'     => 'required|date|after_or_equal:from',
        ]);

        $lab  = ! empty($data['lab_id']) ? Lab::find($data['lab_id']) : null;
        $file = sprintf('lab-report_%s_%s_%s.xlsx', $lab?->code ?? 'ALL', $data['from'], $data['to']);

        return Excel::download(new LabReportExport($lab?->id, $data['from'], $data['to']), $file);
    }
}