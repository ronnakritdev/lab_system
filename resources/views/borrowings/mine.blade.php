@extends('layouts.app')
@section('title', 'การยืมของฉัน')
@section('content')
<h1 class="h4 fw-bold mb-3">ประวัติการยืมของฉัน</h1>
<div class="table-responsive bg-white rounded shadow-sm">
  <table class="table align-middle mb-0">
    <thead class="table-light"><tr><th>เลขที่</th><th>เครื่องมือ</th><th>ห้องแล็บ</th><th>ช่วงเวลา</th><th>สถานะ</th><th></th></tr></thead>
    <tbody>
    @forelse($borrowings as $b)
      <tr>
        <td>{{ $b->borrow_no }}</td>
        <td>{{ $b->equipment->asset_code }} - {{ $b->equipment->name }}</td>
        <td>{{ $b->equipment->lab->name }}</td>
        <td><small>{{ $b->start_at->format('d/m/Y H:i') }} – {{ $b->end_at->format('d/m/Y H:i') }}</small></td>
        <td><span class="badge text-bg-{{ $b->status_color }}">{{ $b->status_label }}</span>
          @if($b->reject_reason)<br><small class="text-danger">{{ $b->reject_reason }}</small>@endif</td>
        <td class="text-end">
          @if(in_array($b->status, ['approved', 'borrowed', 'returned']))
            <a href="{{ route('borrowings.pdf', $b) }}" target="_blank" class="btn btn-sm btn-outline-secondary">PDF</a>
          @endif
          @if($b->status === 'pending')
            <form method="POST" action="{{ route('borrowings.cancel', $b) }}" class="d-inline">@csrf
              <button class="btn btn-sm btn-outline-danger" onclick="return confirm('ยกเลิกคำขอ?')">ยกเลิก</button>
            </form>
          @endif
        </td>
      </tr>
    @empty
      <tr><td colspan="6" class="text-center text-muted py-4">ยังไม่มีรายการยืม</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
<div class="mt-3">{{ $borrowings->links() }}</div>
@endsection