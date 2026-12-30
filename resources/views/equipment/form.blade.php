@extends('layouts.app')
@section('content')
@php
  $editing = $equipment->exists;
  $textFields = ['asset_code' => 'รหัสครุภัณฑ์ *', 'name' => 'ชื่อเครื่องมือ *', 'brand' => 'ยี่ห้อ',
                 'model' => 'รุ่น', 'serial_no' => 'Serial No.', 'location' => 'Location (ที่ตั้ง)'];
  $date = fn ($f) => old($f, $equipment->$f?->format('Y-m-d'));
@endphp

<h1 class="h4 fw-bold mb-3">{{ $editing ? 'แก้ไขข้อมูลเครื่องมือ' : 'เพิ่มเครื่องมือ' }} — {{ $lab->name }}</h1>

<form method="POST" enctype="multipart/form-data" class="card card-body shadow-sm mb-4"
      action="{{ $editing ? route('equipment.update', $equipment) : route('equipment.store', $lab) }}">
  @csrf @if($editing) @method('PUT') @endif

  <div class="row g-3">
    @foreach($textFields as $f => $label)
      <div class="col-md-4">
        <label class="form-label">{{ $label }}</label>
        <input name="{{ $f }}" class="form-control" value="{{ old($f, $equipment->$f) }}" @required(str_contains($label, '*'))>
      </div>
    @endforeach

    @foreach([1, 2, 3] as $responsibleNumber)
      <div class="col-md-4">
        <label class="form-label">ผู้รับผิดชอบคนที่ {{ $responsibleNumber }}</label>
        <select name="responsible_id{{ $responsibleNumber }}" class="form-select">
          <option value="">-- เลือก --</option>
          @foreach($admins as $a)
            <option value="{{ $a->id }}"
              @selected(old("responsible_id{$responsibleNumber}", $equipment->{'responsible_id'.$responsibleNumber}) == $a->id)>
              {{ $a->name }}
            </option>
          @endforeach
        </select>
      </div>
    @endforeach
    <div class="col-md-4">
      <label class="form-label">สถานะครุภัณฑ์ *</label>
      <select name="status" class="form-select" required>
        @foreach(\App\Models\Equipment::STATUSES as $key => [$label])
          <option value="{{ $key }}" @selected(old('status', $equipment->status) === $key)>{{ $label }}</option>
        @endforeach
      </select>
    </div>    

    <div class="col-md-3">
      <label class="form-label">วันที่ได้มา</label>
      <input type="date" name="acquired_date" class="form-control" value="{{ $date('acquired_date') }}">
    </div>

    <div class="col-md-6">
      <label class="form-label">รายละเอียด (spec)</label>
      <textarea name="description" rows="3" class="form-control">{{ old('description', $equipment->description) }}</textarea>
    </div>

    <div class="col-6">
      <label class="form-label">หมายเหตุ (note)</label>
      <textarea name="note" rows="3" class="form-control">{{ old('note', $equipment->note) }}</textarea>
    </div>

    <div class="col-md-3">
      <label class="form-label">รูปเครื่องมือ1</label>
      <input type="file" name="image" accept="image/*" class="form-control">
      @if($equipment->image)<img src="{{ $equipment->image_url }}" class="thumb mt-2 ms-1">@endif
    </div>

    <div class="col-md-3">
      <label class="form-label">รูปเครื่องมือ2</label>
      <input type="file" name="image_2" accept="image/*" class="form-control">
      @if($equipment->image)<img src="{{ $equipment->image_2_url }}" class="thumb mt-2 ms-1">@endif
    </div>

    <div class="col-md-3">
      <label class="form-label">รูปเครื่องมือ3</label>
      <input type="file" name="image_3" accept="image/*" class="form-control">
      @if($equipment->image)<img src="{{ $equipment->image_3_url }}" class="thumb mt-2 ms-1">@endif
    </div>

    <div class="col-md-3">
      <label class="form-label">รูปเครื่องมือ4</label>
      <input type="file" name="image_4" accept="image/*" class="form-control">
      @if($equipment->image)<img src="{{ $equipment->image_4_url }}" class="thumb mt-2 ms-1">@endif
    </div>


    {{-- สอบเทียบ --}}
    <div class="col-12"><hr><h6 class="fw-bold">การสอบเทียบ (Calibration)</h6></div>
    <div class="col-md-3 pt-2">
      @php($needsCalibration = old('needs_calibration', $equipment->needs_calibration ?? false))
      <div class="form-check">
        <input type="radio" name="needs_calibration" value="1" id="nc-yes" class="form-check-input" required
               @checked((bool) $needsCalibration)>
        <label for="nc-yes" class="form-check-label">ต้องสอบเทียบ</label>
      </div>
      <div class="form-check">
        <input type="radio" name="needs_calibration" value="0" id="nc-no" class="form-check-input" required
               @checked(! (bool) $needsCalibration)>
        <label for="nc-no" class="form-check-label">ไม่ต้องสอบเทียบ</label>
      </div>
    </div>
    <div class="col-md-2">
      <label class="form-label">รอบ (เดือน) *</label>
      <input type="number" name="calibration_interval_months" class="form-control" min="0" max="120" step="1" required
             value="{{ old('calibration_interval_months', $equipment->calibration_interval_months ?? 0) }}">
    </div>
    <div class="col-md-2">
      <label class="form-label">สอบเทียบล่าสุด</label>
      <input type="date" name="last_calibration_date" class="form-control" value="{{ $date('last_calibration_date') }}">
    </div>
    <div class="col-md-2">
      <label class="form-label">ครบกำหนดครั้งถัดไป</label>
      <input type="date" name="next_calibration_date" class="form-control" value="{{ $date('next_calibration_date') }}">
    </div>
    <div class="col-md-2">
      <label class="form-label">เตือนล่วงหน้า (วัน)</label>
      <input type="number" name="calibration_remind_days" class="form-control"
             value="{{ old('calibration_remind_days', $equipment->calibration_remind_days ?? 30) }}">
    </div>
  </div>
  <br><hr>
  <div class="d-flex gap-2 mt-1">
    <button class="btn btn-primary">บันทึก</button>
    <a href="{{ route('equipment.index', $lab) }}" class="btn btn-outline-secondary">กลับ</a>
  </div>
  <small class="text-muted mt-2">หมายเหตุ: ระบบไม่มีฟังก์ชันลบเครื่องมือ หากต้องการลบต้องดำเนินการผ่านฐานข้อมูล SQL</small>
</form>

@if($editing)
@php($repairs = $equipment->repairs->sortBy('id'))
<div class="card shadow-sm">
  <div class="card-header fw-semibold">ประวัติการซ่อม</div>
  <div class="card-body">
    <form method="POST" action="{{ route('repairs.store', $equipment) }}" class="row g-2 mb-4">@csrf
      <div class="col-md-1"><label class="form-label"><b>แจ้งซ่อม</b></label></div>
      <div class="col-md-9"><input name="issue" class="form-control" placeholder="อาการเสีย / ปัญหา *" required></div>
      <div class="col-md-2"><button class="btn btn-sm btn-success">บันทึกใบแจ้งซ่อม</button></div>
    </form>

    <div class="table-responsive">
      <table class="table table-sm align-middle">
        <thead class="table-light"><tr><th>รายการที่</th><th>วันที่แจ้ง</th><th>ปัญหา</th><th>ผู้ซ่อม</th><th>วันที่เริ่มซ่อม</th><th>การแก้ไข</th><th>วันที่ซ่อมเสร็จ</th><th>การรับประกัน</th><th>อัปเดตสถานะ</th></tr></thead>
        <tbody>
        @forelse($repairs as $rp)
          <tr>
            <td>{{ $rp->id }}</td>
            <td>{{ $rp->report_date->format('d/m/Y') }}</td>
            <td style="max-width:150px">{{ $rp->issue }}</td>
            <td>{{ $rp->vendor ?: '-' }}</td>
            <td>{{ $rp->start_fix_date?->format('d/m/Y') ?? '-' }}</td>
            <td style="max-width:150px">{{ $rp->action_taken }}</td>
            <td>{{ $rp->fixed_date?->format('d/m/Y') ?? '-' }}</td>
            <td>{{ $rp->warranty_data }}</td>
            <td>
              <span class="badge text-bg-secondary">{{ \App\Models\Repair::STATUSES[$rp->status] }}</span>
              <button type="button" class="btn btn-sm btn-outline-primary ms-1" data-bs-toggle="modal"
                      data-bs-target="#editRepairModal-{{ $rp->id }}">
                แก้ไขข้อมูลใบแจ้งซ่อม
              </button>
            </td>
          </tr>
        @empty
          <tr><td colspan="8" class="text-muted text-center">ยังไม่มีประวัติการซ่อม</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>

@foreach($repairs as $rp)
<div class="modal fade" id="editRepairModal-{{ $rp->id }}" tabindex="-1"
     aria-labelledby="editRepairModalTitle-{{ $rp->id }}" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <form method="POST" action="{{ route('repairs.update', $rp) }}" class="modal-content">@csrf @method('PUT')
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="editRepairModalTitle-{{ $rp->id }}">แก้ไขข้อมูลใบแจ้งซ่อมที่ {{ $rp->id }}</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">วันที่แจ้ง *</label>
            <input type="date" name="report_date" class="form-control"
                   value="{{ $rp->report_date->format('Y-m-d') }}" required>
          </div>
          <div class="col-md-8">
            <label class="form-label">ปัญหา / อาการเสีย *</label>
            <textarea name="issue" rows="2" class="form-control" required>{{ $rp->issue }}</textarea>
          </div>
          <div class="col-md-4">
            <label class="form-label">วันที่เริ่มซ่อม</label>
            <input type="date" name="start_fix_date" class="form-control"
                   value="{{ $rp->start_fix_date?->format('Y-m-d') }}">
          </div>
          <div class="col-md-4">
            <label class="form-label">ผู้ซ่อม / บริษัท</label>
            <input name="vendor" class="form-control" value="{{ $rp->vendor }}">
          </div>
          <div class="col-md-4">
            <label class="form-label">วันที่ซ่อมเสร็จ</label>
            <input type="date" name="fixed_date" class="form-control"
                   value="{{ $rp->fixed_date?->format('Y-m-d') }}">
          </div>
          <div class="col-md-6">
            <label class="form-label">การแก้ไข</label>
            <textarea name="action_taken" rows="3" class="form-control">{{ $rp->action_taken }}</textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label">ข้อมูลการรับประกันหลังซ่อม</label>
            <textarea name="warranty_data" rows="3" class="form-control">{{ $rp->warranty_data }}</textarea>
          </div>
          <div class="col-md-4">
            <label class="form-label">ค่าใช้จ่าย</label>
            <input type="number" step="0.01" min="0" name="cost" class="form-control" value="{{ $rp->cost }}">
          </div>
          <div class="col-md-4">
            <label class="form-label">สถานะ *</label>
            <select name="status" class="form-select" required>
              @foreach(\App\Models\Repair::STATUSES as $key => $label)
                <option value="{{ $key }}" @selected($rp->status === $key)>{{ $label }}</option>
              @endforeach
            </select>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button>
        <button class="btn btn-primary">บันทึก</button>
      </div>
    </form>
  </div>
</div>
@endforeach
@endif
@endsection