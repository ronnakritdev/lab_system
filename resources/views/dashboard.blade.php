@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<h1 class="h4 fw-bold mb-3">Dashboard ภาพรวมครุภัณฑ์</h1>

<div class="row g-3 mb-4">
  @foreach([['ครุภัณฑ์ทั้งหมด', $kpi['total'], 'primary'], ['กำลังถูกยืม', $kpi['borrowed'], 'warning'],
            ['คำขอรออนุมัติ', $kpi['pending'], 'info'], ['ส่งซ่อม', $kpi['repair'], 'danger']] as [$label, $val, $color])
    <div class="col-6 col-md-3"><div class="card border-{{ $color }} shadow-sm"><div class="card-body">
      <div class="text-muted small">{{ $label }}</div><div class="fs-3 fw-bold text-{{ $color }}">{{ number_format($val) }}</div>
    </div></div></div>
  @endforeach
</div>

<div class="card shadow-sm mb-4">
  <div class="card-header fw-semibold">ส่งออกรายงาน Excel</div>
  <div class="card-body">
    <form method="GET" action="{{ route('reports.export') }}" class="row g-2 align-items-end">
      <div class="col-md-4"><label class="form-label">ห้องแล็บ</label>
        <select name="lab_id" class="form-select">
          <option value="">ทุกห้อง</option>
          @foreach($labs as $l)
            <option value="{{ $l->id }}" @selected(auth()->user()->lab_id == $l->id)>{{ $l->name }}</option>
          @endforeach
        </select></div>
      <div class="col-md-3"><label class="form-label">ตั้งแต่วันที่</label>
        <input type="date" name="from" class="form-control" value="{{ now()->startOfYear()->format('Y-m-d') }}" required></div>
      <div class="col-md-3"><label class="form-label">ถึงวันที่</label>
        <input type="date" name="to" class="form-control" value="{{ today()->format('Y-m-d') }}" required></div>
      <div class="col-md-2 d-grid"><button class="btn btn-success">ดาวน์โหลด .xlsx</button></div>
    </form>
    <small class="text-muted">ช่วงวันที่ใช้กับชีตประวัติการยืมและประวัติการซ่อม</small>
  </div>
</div>

<div class="card shadow-sm mb-4"><div class="card-header fw-semibold">สรุปครุภัณฑ์แยกตามห้องและสถานะ</div>
  <div class="table-responsive"><table class="table table-sm table-bordered text-center mb-0">
    <thead class="table-light"><tr><th class="text-start">ห้องแล็บ</th>
      @foreach(\App\Models\Equipment::STATUSES as [$label])<th><small>{{ $label }}</small></th>@endforeach<th>รวม</th></tr></thead>
    <tbody>
      @foreach($labs as $lab)
        @php $row = $matrix[$lab->id] ?? collect(); @endphp
        <tr><td class="text-start">{{ $lab->name }}</td>
          @foreach(array_keys(\App\Models\Equipment::STATUSES) as $s)<td>{{ $row[$s] ?? 0 }}</td>@endforeach
          <td class="fw-bold">{{ $row->sum() }}</td></tr>
      @endforeach
    </tbody>
  </table></div>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-7"><div class="card shadow-sm h-100"><div class="card-header fw-semibold">สถิติการยืม 12 เดือนล่าสุด</div>
    <div class="card-body"><canvas id="monthlyChart"></canvas></div></div></div>
  <div class="col-lg-5"><div class="card shadow-sm h-100"><div class="card-header fw-semibold">จำนวนการยืมแยกตามห้อง</div>
    <div class="card-body"><canvas id="labChart"></canvas></div></div></div>
</div>

<div class="row g-4">
  <div class="col-lg-6"><div class="card shadow-sm"><div class="card-header fw-semibold">เครื่องมือที่ถูกยืมมากที่สุด</div>
    <ul class="list-group list-group-flush">
      @forelse($topEquipment as $e)
        <li class="list-group-item d-flex justify-content-between"><span>{{ $e->asset_code }} - {{ $e->name }} <small class="text-muted">({{ $e->lab->code }})</small></span><span class="badge text-bg-primary">{{ $e->borrowings_count }} ครั้ง</span></li>
      @empty <li class="list-group-item text-muted">ยังไม่มีข้อมูล</li> @endforelse
    </ul></div></div>

  <div class="col-lg-6"><div class="card shadow-sm border-danger"><div class="card-header fw-semibold text-danger">รายการชำรุด / ส่งซ่อม / สูญหาย</div>
    <ul class="list-group list-group-flush">
      @forelse($damaged as $e)
        <li class="list-group-item"><b>{{ $e->asset_code }}</b> {{ $e->name }} <small class="text-muted">({{ $e->lab->code }})</small>
          <span class="badge text-bg-{{ $e->status_color }}">{{ $e->status_label }}</span>
          @if($e->repairs->first())<br><small>ล่าสุด: {{ $e->repairs->first()->issue }}</small>@endif</li>
      @empty <li class="list-group-item text-muted">ไม่มีรายการ</li> @endforelse
    </ul></div></div>

  <div class="col-lg-6"><div class="card shadow-sm border-warning"><div class="card-header fw-semibold">ยืมเกินกำหนดคืน</div>
    <ul class="list-group list-group-flush">
      @forelse($overdue as $b)
        <li class="list-group-item">{{ $b->borrow_no }} | {{ $b->equipment->name }} | {{ $b->user->name }} ({{ $b->user->phone_mobile }})
          <br><small class="text-danger">กำหนดคืน {{ $b->end_at->format('d/m/Y H:i') }}</small></li>
      @empty <li class="list-group-item text-muted">ไม่มีรายการ</li> @endforelse
    </ul></div></div>

  <div class="col-lg-6"><div class="card shadow-sm"><div class="card-header fw-semibold">ครบรอบสอบเทียบภายใน 30 วัน</div>
    <ul class="list-group list-group-flush">
      @forelse($calibDue as $e)
        <li class="list-group-item">{{ $e->asset_code }} - {{ $e->name }} <small class="text-muted">({{ $e->lab->code }})</small>
          <br><small>ครบกำหนด {{ $e->next_calibration_date->format('d/m/Y') }} | ผู้รับผิดชอบ {{ $e->responsibleUsers()->map(fn ($responsible) => $responsible->name)->implode(', ') ?: '-' }}</small></li>
      @empty <li class="list-group-item text-muted">ไม่มีรายการ</li> @endforelse
    </ul></div></div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
new Chart(document.getElementById('monthlyChart'), {
  type: 'line',
  data: { labels: @json($months), datasets: [{ label: 'จำนวนการยืม', data: @json($monthlyData), tension: .3, fill: true }] }
});
new Chart(document.getElementById('labChart'), {
  type: 'bar',
  data: { labels: @json($labs->pluck('code')), datasets: [{ label: 'จำนวนการยืม', data: @json($labChartData) }] }
});
</script>
@endpush