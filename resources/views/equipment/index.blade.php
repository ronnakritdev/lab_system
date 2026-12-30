@extends('layouts.app')
@section('container', 'container-fluid px-4')
@section('title', 'เครื่องมือ - ' . $lab->name)
@section('content')
<nav><ol class="breadcrumb">
  <li class="breadcrumb-item"><a href="{{ route('home') }}">หน้าแรก</a></li>
  <li class="breadcrumb-item"><a href="{{ route('labs.show', $lab) }}">{{ $lab->name }}</a></li>
  <li class="breadcrumb-item active">เครื่องมือ</li>
</ol></nav>

@if($isLabAdmin)
  <form action="{{ route('equipment.import', $lab) }}" method="POST" enctype="multipart/form-data" class="d-flex gap-2 mb-3">
    @csrf
    <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required style="max-width:350px">
    <button class="btn btn-success">นำเข้าจาก Excel</button>
  </form>
@endif


<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h4 fw-bold mb-0">เครื่องมือของห้องแล็ป {{ $lab->name }}</h1>
  <div class="d-flex gap-2">
    @guest
      <a href="{{ route('login') }}" class="btn btn-outline-primary">เข้าสู่ระบบ</a>
      <a href="{{ route('register') }}" class="btn btn-primary">สมัครสมาชิก</a>
    @endguest
    @if($isLabAdmin)
      <a href="{{ route('equipment.create', $lab) }}" class="btn btn-success">+ เพิ่มเครื่องมือ</a>
    @endif
    @if($isLabAdmin)
     <a href="{{ route('qr.labels', $lab) }}" target="_blank" class="btn btn-outline-dark">พิมพ์ QR ทั้งห้อง</a>
    @endif
  </div>
</div>

{{-- ค้นหา --}}
<form method="GET" class="row g-2 mb-3">
  <div class="col-md-6">
    <input name="q" value="{{ request('q') }}" class="form-control" placeholder="ค้นหาชื่อเครื่องมือ / รหัสครุภัณฑ์ / ชื่อผู้ดูแล">
  </div>
  <div class="col-md-4">
    <select name="responsible" class="form-select">
      <option value="">-- ผู้ดูแลเครื่องมือทั้งหมด --</option>
      @foreach($admins as $a)
        <option value="{{ $a->id }}" @selected(request('responsible') == $a->id)>{{ $a->name }}</option>
      @endforeach
    </select>
  </div>
  <div class="col-md-2 d-grid"><button class="btn btn-secondary">ค้นหา</button></div>
</form>

{{-- ส่วนอนุมัติ (แสดงเฉพาะ admin ของห้องนี้) --}}
@if($isLabAdmin) @include('equipment._requests') @endif

<div class="table-responsive bg-white rounded shadow-sm">
  <table class="table table-hover align-middle mb-0">
    <thead class="table-light">
      <tr class="text-nowrap">
        <th>รูป</th><th style="min-width:170px">รหัสครุภัณฑ์/<br>Serial No.</th><th>ชื่อเครื่องมือ</th><th>ยี่ห้อ / รุ่น</th>
        <th>รายละเอียด (spec)</th><th>หมายเหตุ (note)</th><th style="min-width:150px">Location</th><th style="min-width:150px">ผู้รับผิดชอบ</th><th>สถานะ</th>
        @if($isLabAdmin)<th>ซ่อนเครื่องมือ</th>@endif
      </tr>
    </thead>
    <tbody>
    @forelse($equipment as $item)
      <tr>
        <td><img src="{{ $item->image_url }}" class="thumb" alt="{{ $item->name }}"></td>
        {{--<td class="text-nowrap">{{ $item->asset_code }}{{ $item->serial_no ? ' / ' . $item->serial_no : '' }}</td>--}}
        {{--<td>{{ $item->asset_code }}{{ $item->serial_no ? ' / ' . $item->serial_no : '' }}</td>--}}
        <td>{{ $item->asset_code }}<br>{{ $item->serial_no }}</td>
        <td style="max-width:180px" ><a href="{{ route('equipment.show', $item) }}">{{ $item->name }}</a></td>
        {{--<td>{{ $item->brand }}{{ $item->model ? ' / ' . $item->model : '' }}</td>--}}
        <td>{{ $item->brand }}<br>{{ $item->model }}</td>
        <td>{{ $item->description }}</td>
        <td>{{ $item->note }}</td>
        <td>{{ $item->location }}</td>
        <td>
          {{ $item->responsibleUsers()->isNotEmpty()
            ? $item->responsibleUsers()->map(fn ($responsible) => $responsible->name)->implode(', ')
            : '-' }}
          {{--@if($item->responsibleUsers()->isNotEmpty())
            <br><small class="text-muted">โทร {{ $item->responsibleUsers()->map(fn ($responsible) => $responsible->phone_internal)->filter()->implode(', ') }}</small>
          @endif*/--}}
        </td>
        <td>
          <span class="badge text-bg-{{ $item->status_color }}">{{ $item->status_label }}</span>
          @if($item->calibration_due_soon)<br><span class="badge text-bg-warning mt-1">ใกล้ครบรอบสอบเทียบ</span>@endif
        </td>
        @if($isLabAdmin)
          <td>
            @if(in_array((int) auth()->id(), $item->responsibleIds(), true))
              <form method="POST" action="{{ route('equipment.toggle-hide', $item) }}">
                @csrf
                <button type="submit" class="btn btn-sm {{ $item->hide ? 'btn-outline-success' : 'btn-outline-danger' }}">
                  {{ $item->hide ? 'Unhide' : 'Hide' }}
                </button>
              </form>
            @endif
          </td>
        @endif
      </tr>
    @empty
      <tr><td colspan="{{ $isLabAdmin ? 10 : 9 }}" class="text-center text-muted py-4">ไม่พบรายการเครื่องมือ</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
<div class="mt-3">{{ $equipment->links() }}</div>

@endsection