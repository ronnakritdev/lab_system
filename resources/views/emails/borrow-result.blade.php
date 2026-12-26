@php $e = $borrowing->equipment; $ok = $borrowing->status !== 'rejected'; @endphp
<div style="font-family:Tahoma,sans-serif;font-size:14px;color:#222">
  <p>เรียน คุณ{{ $borrowing->user->name }}</p>

  @if($ok)
    <h2 style="color:#198754">คำขอยืมเลขที่ {{ $borrowing->borrow_no }} ได้รับการอนุมัติแล้ว</h2>
  @else
    <h2 style="color:#dc3545">คำขอยืมเลขที่ {{ $borrowing->borrow_no }} ไม่ได้รับการอนุมัติ</h2>
    <p><b>เหตุผล:</b> {{ $borrowing->reject_reason ?: '-' }}</p>
  @endif

  <table border="1" cellpadding="6" style="border-collapse:collapse">
    <tr><td>เครื่องมือ</td><td>{{ $e->asset_code }} - {{ $e->name }}</td></tr>
    <tr><td>ห้องแล็บ / Location</td><td>{{ $e->lab->name }} / {{ $e->location }}</td></tr>
    <tr><td>ช่วงเวลา</td><td>{{ $borrowing->start_at->format('d/m/Y H:i') }} ถึง {{ $borrowing->end_at->format('d/m/Y H:i') }}</td></tr>
    <tr><td>ผู้พิจารณา</td><td>{{ $borrowing->approver?->name }}</td></tr>
  </table>

  @if($ok)
    <p><b>ขั้นตอนถัดไป:</b> พิมพ์แบบฟอร์มที่แนบมา (PDF) แล้วนำไปติดต่อรับเครื่องมือกับ
      {{ $e->responsibleUsers()->map(fn ($responsible) => $responsible->name)->implode(', ') ?: 'ผู้รับผิดชอบเครื่องมือ' }}
      @if($e->responsibleUsers()->isNotEmpty())
        (โทรภายใน {{ $e->responsibleUsers()->map(fn ($responsible) => $responsible->phone_internal)->filter()->implode(', ') }})
      @endif
      ตามวันเวลาที่ยืม และลงลายมือชื่อในช่องรับครุภัณฑ์</p>
  @endif

  <p><a href="{{ route('borrowings.mine') }}">ดูรายการยืมของฉัน</a></p>
</div>