<div class="card border-warning shadow-sm mb-4">
  <div class="card-header bg-warning-subtle fw-semibold">
    คำขอยืมและรายการที่กำลังดำเนินการ ({{ $requests->count() }})
  </div>
  @if($requests->isEmpty())
    <div class="card-body text-muted">ไม่มีรายการ</div>
  @else
  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
      <thead><tr><th>เลขที่</th><th>เครื่องมือ</th><th>ผู้ยืม</th><th>ช่วงเวลา</th><th>วัตถุประสงค์</th><th>สถานะ</th><th class="text-end">ดำเนินการ</th></tr></thead>
      <tbody>
      @foreach($requests as $r)
        <tr @class(['table-danger' => $r->is_overdue])>
          <td class="text-nowrap">{{ $r->borrow_no }}</td>
          <td>{{ $r->equipment->asset_code }}<br><small>{{ $r->equipment->name }}</small></td>
          <td>{{ $r->user->name }}<br>
            <small>รหัส {{ $r->user->employee_id }} | ภายใน {{ $r->user->phone_internal }} | มือถือ {{ $r->user->phone_mobile }}</small></td>
          <td><small>{{ $r->start_at->format('d/m/Y H:i') }}<br>ถึง {{ $r->end_at->format('d/m/Y H:i') }}</small></td>
          <td><small>{{ $r->purpose }}</small></td>
          <td>
            <span class="badge text-bg-{{ $r->status_color }}">{{ $r->status_label }}</span>
            @if($r->is_overdue)<span class="badge text-bg-danger">เกินกำหนดคืน</span>@endif
          </td>
          <td class="text-end">
            @if($r->status === 'pending')
              @if(! $r->approver_id || (int) $r->approver_id === (int) auth()->id())
                <form method="POST" action="{{ route('borrowings.approve', $r) }}" class="d-inline">@csrf
                  <button class="btn btn-sm btn-success" onclick="return confirm('ยืนยันอนุมัติการยืม?')">อนุมัติ</button>
                </form>
                <form method="POST" action="{{ route('borrowings.reject', $r) }}" class="d-inline"
                      onsubmit="const x = prompt('ระบุเหตุผลที่ไม่อนุมัติ'); if (x === null) return false; this.reject_reason.value = x;">@csrf
                  <input type="hidden" name="reject_reason">
                  <button class="btn btn-sm btn-outline-danger">ไม่อนุมัติ</button>
                </form>
              @else
                <small class="text-muted">รอผู้อนุมัติที่ผู้ยืมเลือก</small>
              @endif
            @else
              <a href="{{ route('borrowings.pdf', $r) }}" target="_blank" class="btn btn-sm btn-outline-secondary">PDF</a>
            @endif

            @if($r->approved_by !== null && (int) $r->approved_by === (int) auth()->id())
              @if($r->status === 'approved')
                <form method="POST" action="{{ route('borrowings.pickup', $r) }}" class="d-inline">@csrf
                  <button class="btn btn-sm btn-primary" onclick="return confirm('ยืนยันว่าผู้ยืมรับของแล้ว?')">ส่งมอบของแล้ว</button>
                </form>
              @elseif($r->status === 'borrowed')
                <form method="POST" action="{{ route('borrowings.return', $r) }}" class="d-inline-flex gap-1 mt-1">@csrf
                  <select name="return_condition" class="form-select form-select-sm" required>
                    <option value="normal">สภาพปกติ</option>
                    <option value="damaged">ชำรุด</option>
                  </select>
                  <input name="return_note" class="form-control form-control-sm" placeholder="หมายเหตุ">
                  <button class="btn btn-sm btn-dark text-nowrap" onclick="return confirm('ยืนยันรับคืน?')">รับคืน</button>
                </form>
              @endif
            @endif
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>