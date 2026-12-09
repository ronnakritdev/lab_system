@extends('layouts.app')
@section('title', 'แก้ไขข้อมูลห้อง')
@section('content')
<h1 class="h4 fw-bold mb-3">แก้ไขข้อมูลห้องแล็บ — {{ $lab->name }}</h1>

<form method="POST" action="{{ route('labs.update', $lab) }}" enctype="multipart/form-data" class="card card-body shadow-sm">
  @csrf @method('PUT')
  <div class="row g-3">
    <div class="col-md-8"><label class="form-label">ชื่อห้องแล็บ *</label>
      <input name="name" class="form-control" value="{{ old('name', $lab->name) }}" required></div>
    <div class="col-md-4"><label class="form-label">ที่ตั้ง</label>
      <input name="location" class="form-control" value="{{ old('location', $lab->location) }}"></div>

    <div class="col-12"><label class="form-label">วัตถุประสงค์</label>
      <textarea name="objective" rows="4" class="form-control">{{ old('objective', $lab->objective) }}</textarea></div>

    <div class="col-12"><label class="form-label">หัวข้อวิจัยที่รับดำเนินการ <small class="text-muted">(1 บรรทัด = 1 หัวข้อ)</small></label>
      <textarea name="research_topics" rows="6" class="form-control">{{ old('research_topics', $lab->research_topics) }}</textarea></div>

    @foreach(['cover_image' => ['รูปหน้าแรก (การ์ดห้อง)', $lab->cover_url],
              'detail_image' => ['รูปหน้ารายละเอียดห้อง', $lab->detail_url]] as $field => [$label, $url])
      <div class="col-md-6">
        <label class="form-label">{{ $label }}</label>
        <img src="{{ $url }}" id="preview-{{ $field }}" class="img-fluid rounded mb-2 d-block w-100" style="max-height:200px;object-fit:cover">
        <input type="file" name="{{ $field }}" accept="image/*" class="form-control"
               onchange="if (this.files[0]) document.getElementById('preview-{{ $field }}').src = URL.createObjectURL(this.files[0])">
        <small class="text-muted">JPG, PNG หรือ WEBP ไม่เกิน 5 MB แนะนำขนาด 1200×800</small>
      </div>
    @endforeach
  </div>

  <div class="d-flex gap-2 mt-4">
    <button class="btn btn-primary">บันทึก</button>
    <a href="{{ route('labs.show', $lab) }}" class="btn btn-outline-secondary">ยกเลิก</a>
  </div>
</form>
@endsection