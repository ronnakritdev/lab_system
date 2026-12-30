@extends('layouts.app')
@section('title', $equipment->name)
@section('content')
<nav><ol class="breadcrumb">
  <li class="breadcrumb-item"><a href="{{ route('home') }}">หน้าแรก</a></li>
  <li class="breadcrumb-item"><a href="{{ route('labs.show', $equipment->lab) }}">{{ $equipment->lab->name }}</a></li>
  <li class="breadcrumb-item"><a href="{{ route('equipment.index', $equipment->lab) }}">เครื่องมือ</a></li>
  <li class="breadcrumb-item active">{{ $equipment->asset_code }}</li>
</ol></nav>

<div class="row g-4">
  <div class="col-md-4">
    <div class="d-flex flex-wrap gap-2">
      @foreach([$equipment->image_url, $equipment->image_2_url, $equipment->image_3_url, $equipment->image_4_url] as $imageUrl)
        <button type="button" class="btn p-0 border-0 rounded shadow-sm overflow-hidden"
          data-bs-toggle="modal" data-bs-target="#equipmentImageModal"
          data-image-url="{{ $imageUrl }}" data-image-alt="{{ $equipment->name }}">
          <img src="{{ $imageUrl }}" class="d-block" style="width:100px;height:100px;object-fit:cover" alt="{{ $equipment->name }}">
        </button>
      @endforeach
    </div>
    @if($isLabAdmin)
      <div class="d-flex gap-2 mt-3">
        @if($canEditEquipment)
          <a href="{{ route('equipment.edit', $equipment) }}" class="btn btn-warning btn-sm">Edit</a>
          <form method="POST" action="{{ route('equipment.toggle-hide', $equipment) }}">
            @csrf
            <button type="submit" class="btn btn-sm {{ $equipment->hide ? 'btn-outline-success' : 'btn-outline-danger' }}">
              {{ $equipment->hide ? 'Unhide' : 'Hide' }}
            </button>
          </form>
        @endif
        <a href="{{ route('qr.single', $equipment) }}" class="btn btn-outline-dark btn-sm">ดาวน์โหลด QR</a>
      </div>
    @endif
  </div>

  <div class="col-md-8">
    <h1 class="h4 fw-bold">{{ $equipment->name }}</h1>
    <span class="badge text-bg-{{ $equipment->status_color }}">{{ $equipment->status_label }}</span>
    @if($equipment->calibration_due_soon)<span class="badge text-bg-warning">ใกล้ครบรอบสอบเทียบ</span>@endif

    <table class="table table-sm mt-3 bg-white">
      @foreach([
        'รหัสครุภัณฑ์' => $equipment->asset_code,
        'ยี่ห้อ / รุ่น' => trim($equipment->brand . ' / ' . $equipment->model, ' /'),
        'Serial No.'   => $equipment->serial_no,
        'Location'     => $equipment->location,
        'รายละเอียด (spec)'    => $equipment->description,
        'หมายเหตุ (note)'    => $equipment->note,
        'ครบกำหนดสอบเทียบ' => $equipment->next_calibration_date?->format('d/m/Y'),
      ] as $label => $value)
        <tr><th class="w-25 bg-light">{{ $label }}</th><td>{{ $value ?: '-' }}</td></tr>
      @endforeach
      <tr>
        <th class="w-25 bg-light">ผู้รับผิดชอบ</th>
        <td>
          @forelse($equipment->responsibleUsers() as $responsible)
            <div>
              {{ $responsible->name }}
              <small class="text-muted">
                (โทรภายใน {{ $responsible->phone_internal ?: '-' }} / มือถือ {{ $responsible->phone_mobile ?: '-' }})
              </small>
            </div>
          @empty
            -
          @endforelse
        </td>
      </tr>
    </table>

    {{-- ===== ผู้ยืมล่าสุด (เฉพาะ Admin ของห้อง) ===== --}}
@if($isLabAdmin)
  <div class="card mb-4">
    <div class="card-header fw-bold">ผู้ยืมล่าสุด</div>
    <div class="card-body">
      @if($latestBorrowing)
        <table class="table table-sm mb-0">
          <tr>
            <th style="width:180px">เลขที่ใบยืม</th>
            <td>{{ $latestBorrowing->borrow_no }}</td>
          </tr>
          <tr>
            <th>ชื่อผู้ยืม</th>
            <td>{{ $latestBorrowing->user?->name ?? '-' }}</td>
          </tr>
          <tr>
            <th>รหัสพนักงาน</th>
            <td>{{ $latestBorrowing->user?->employee_id ?? '-' }}</td>
          </tr>
          <tr>
            <th>เบอร์ติดต่อ</th>
            <td>{{ $latestBorrowing->user?->phone_mobile ?? '-' }}</td>
          </tr>
          <tr>
            <th>วันที่ยืม</th>
            <td>{{ $latestBorrowing->start_at?->format('d/m/Y H:i')}} &emsp;&emsp;&emsp;<b>กำหนดคืน</b>&emsp;&emsp;{{ $latestBorrowing->end_at?->format('d/m/Y H:i') }}</td>
          </tr>
          <tr>
            <th>วันที่รับของ</th>
            <td>{{ $latestBorrowing->picked_up_at?->format('d/m/Y H:i') }} &emsp;&emsp;&emsp;<b>วันที่คืน</b>&emsp;&emsp;&emsp;{{ $latestBorrowing->returned_at?->format('d/m/Y H:i') }}</td>
          </tr>
          <tr>
            <th>สถานะ</th>
            <td>{{ $latestBorrowing->status }}&emsp;&emsp;&emsp;&emsp;&emsp;&emsp;&emsp;&ensp;<b>สภาพ</b>&emsp;&emsp;&emsp;&ensp;{{ $latestBorrowing->return_condition ?? '-' }}</td>
          </tr>
          <tr>
            <th>หมายเหตุ</th>
            <td>{{ $latestBorrowing->notes ?? '-' }}</td>
          </tr>
        </table>
      @else
        <p class="text-muted mb-0">ยังไม่มีประวัติการยืม</p>
      @endif
    </div>
  </div>
@endif

    @if($upcoming->isNotEmpty())
      <h6 class="fw-bold">ช่วงเวลาที่ถูกจอง / ยืมแล้ว</h6>
      <ul class="small">
        @foreach($upcoming as $u)
          <li>{{ $u->start_at->format('d/m/Y H:i') }} – {{ $u->end_at->format('d/m/Y H:i') }}</li>
        @endforeach
      </ul>
    @endif

    {{-- ฟอร์มขอยืม --}}
    @if($equipment->canBeRequested())
      @auth
        <form method="POST" action="{{ route('borrowings.store', $equipment) }}" class="card card-body shadow-sm">@csrf
          <h6 class="fw-bold">ขอยืมเครื่องมือ</h6>
          <div class="row g-2">
            <div class="col-md-6"><label class="form-label small">วัน-เวลาที่ยืม</label>
              <input type="datetime-local" name="start_at" class="form-control" value="{{ old('start_at') }}" required></div>
            <div class="col-md-6"><label class="form-label small">วัน-เวลาที่คืน</label>
              <input type="datetime-local" name="end_at" class="form-control" value="{{ old('end_at') }}" required></div>
            @if($equipment->responsibleUsers()->count() > 1)
              <div class="col-12">
                <label class="form-label small">เลือกผู้อนุมัติ 1 คน *</label>
                @foreach($equipment->responsibleUsers() as $responsible)
                  <div class="form-check">
                    <input class="form-check-input" type="radio" name="approver_id"
                           id="approver-show-{{ $responsible->id }}" value="{{ $responsible->id }}"
                           @checked(old('approver_id') == $responsible->id) required>
                    <label class="form-check-label" for="approver-show-{{ $responsible->id }}">
                      {{ $responsible->name }}
                    </label>
                  </div>
                @endforeach
              </div>
            @elseif($equipment->responsibleUsers()->count() === 1)
              <div class="col-12">
                <small class="text-muted">
                  ผู้อนุมัติ: {{ $equipment->responsibleUsers()->first()->name }}
                </small>
              </div>
            @endif
            <div class="col-12"><textarea name="purpose" rows="2" class="form-control" placeholder="วัตถุประสงค์การใช้งาน" required>{{ old('purpose') }}</textarea></div>
          </div>
          <button class="btn btn-primary mt-2">ส่งคำขอยืม</button>
        </form>
      @else
        <a href="{{ route('login') }}" class="btn btn-primary">เข้าสู่ระบบเพื่อยืม</a>
        <a href="{{ route('register') }}" class="btn btn-outline-primary">สมัครสมาชิก</a>
      @endauth
    @else
      <div class="alert alert-secondary">เครื่องมือนี้ไม่เปิดให้ยืมในขณะนี้</div>
    @endif
  </div>
</div>

<div class="modal fade" id="equipmentImageModal" tabindex="-1" aria-labelledby="equipmentImageModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-xl">
    <div class="modal-content bg-dark">
      <div class="modal-header border-0">
        <h2 class="modal-title fs-6 text-white" id="equipmentImageModalTitle">{{ $equipment->name }}</h2>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="ปิด"></button>
      </div>
      <div class="modal-body pt-0 text-center">
        <img id="equipmentImageModalPreview" class="img-fluid rounded"
          style="max-height:calc(100vh - 8rem);width:auto" alt="{{ $equipment->name }}">
      </div>
    </div>
  </div>
</div>
@push('scripts')
<script>
document.getElementById('equipmentImageModal').addEventListener('show.bs.modal', event => {
  const button = event.relatedTarget;
  const preview = document.getElementById('equipmentImageModalPreview');
  preview.src = button.dataset.imageUrl;
  preview.alt = button.dataset.imageAlt;
});
</script>
@endpush

 {{-- ประวัติการซ่อม {{ $rp->report_date->format('d/m/Y') }} --}}
@if( $equipment->repairs->isNotEmpty())
  @php($repairs = $equipment->repairs->sortBy('id'))
  <div class="card shadow-sm mt-4"><div class="card-header fw-semibold">ประวัติการซ่อม</div>
    <ul class="list-group list-group-flush">
      @foreach($repairs as $rp)
        <li class="list-group-item small"> 
          {{ $rp->id }}.&ensp;
          <span class="badge text-bg-secondary">สถานะ: &ensp;{{ \App\Models\Repair::STATUSES[$rp->status] }} &ensp; </span>
           &ensp; <b>แจ้งซ่อม:</b>{{ $rp->report_date->format('d/m/Y') }}
           &emsp;<b>อาการเสีย:</b> &ensp;{{ $rp->issue }} 
           &emsp; <b>วันที่เริ่มซ่อม:</b> &ensp;{{ $rp->start_fix_date?->format('d/m/Y') ?: '-' }}
           &emsp; <b>ซ่อมโดย:</b> &ensp;{{ $rp->vendor ?: '-' }} 
           &emsp;<b>วันที่ซ่อมเสร็จ:</b> &ensp;{{ $rp->fixed_date?->format('d/m/Y') ?: '-' }}
           &emsp; <b>การแก้ไข:</b> &ensp;{{ $rp->action_taken ?: '-' }}
           &emsp; <b>การรับประกันหลังซ่อม:</b> &ensp;{{ $rp->warranty_data ?: '-' }}
        </li>

      @endforeach
    </ul>
  </div>
@endif
@endsection