<?php
namespace App\Services;

use App\Models\Borrowing;
use Illuminate\Support\Facades\{File, Storage};
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class BorrowingPdfService
{
    public function generate(Borrowing $borrowing): string
    {
        $borrowing->load('equipment.lab', 'equipment.responsible', 'user', 'approver');

        $tempDir = storage_path('app/mpdf-temp');
        File::ensureDirectoryExists($tempDir);

        $mpdf = new Mpdf([
            'mode' => 'utf-8', 'format' => 'A4',
            'default_font' => 'garuda',          // ฟอนต์ไทยที่มากับ mPDF
            'tempDir' => $tempDir,
            'margin_top' => 12, 'margin_bottom' => 12, 'margin_left' => 15, 'margin_right' => 15,
        ]);
        $mpdf->autoScriptToLang = true;
        $mpdf->autoLangToFont   = true;
        $mpdf->SetTitle("แบบฟอร์มยืม-คืน {$borrowing->borrow_no}");
        $mpdf->WriteHTML(view('pdf.borrowing', compact('borrowing'))->render());

        $path = "borrow-forms/{$borrowing->borrow_no}.pdf";
        Storage::disk('local')->put($path, $mpdf->Output('', Destination::STRING_RETURN));
        return $path;
    }
}