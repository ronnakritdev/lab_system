@extends('layouts.app')
@section('content')
<div class="text-center my-4">
  <h1 class="fw-bold">ห้องห้องปฏิบัติการวิจัย กองปฏิบัติการวิจัยและนวัตกรรม</h1>
  <p class="text-muted">ห้องปฏิบัติการวิจัย {{ $labs->count() }} ห้อง คลิกที่ชื่อห้องเพื่อดูรายละเอียด</p>
</div>

<div class="row g-4">
  @foreach($labs as $lab)
    <div class="col-md-6 col-lg-4">
      <a href="{{ route('labs.show', $lab) }}" class="card lab-card h-100 shadow-sm text-decoration-none">
        <img src="{{ $lab->cover_url }}" class="card-img-top" alt="{{ $lab->name }}">
        <div class="card-body">
          <h5 class="card-title text-primary fw-bold mb-1">{{ $lab->name }}</h5>
          <small class="text-muted">{{ $lab->location }}</small>
        </div>
      </a>
    </div>
  @endforeach
</div>
@endsection

