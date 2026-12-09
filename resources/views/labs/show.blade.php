@extends('layouts.app')
@section('title', $lab->name)
@section('content')
<nav><ol class="breadcrumb">
  <li class="breadcrumb-item"><a href="{{ route('home') }}">หน้าแรก</a></li>
  <li class="breadcrumb-item active">{{ $lab->name }}</li>
</ol></nav>

<div class="card shadow-sm">
  <img src="{{ $lab->detail_url }}" class="card-img-top" alt="{{ $lab->name }}" style="max-height:400px;object-fit:cover">
  <div class="card-body p-4">
    <h1 class="h3 fw-bold">{{ $lab->name }}</h1>

    <h5 class="mt-4 text-primary">วัตถุประสงค์</h5>
    <p>{!! nl2br(e($lab->objective)) !!}</p>

    <h5 class="mt-4 text-primary">หัวข้อวิจัยที่รับดำเนินการ</h5>
    <ul>@foreach($lab->research_topic_list as $topic)<li>{{ $topic }}</li>@endforeach</ul>

    @if($lab->admins->isNotEmpty())
      <h5 class="mt-4 text-primary">ผู้รับผิดชอบเครื่องมือ</h5>
      <ul>@foreach($lab->admins as $a)<li>{{ $a->name }} (โทรภายใน {{ $a->phone_internal }})</li>@endforeach</ul>
    @endif

    <a href="{{ route('equipment.index', $lab) }}" class="btn btn-primary btn-lg mt-3">แสดงเครื่องมือของห้องแล็ป</a>

    @if(auth()->user()?->isAdminOfLab($lab->id))
    <a href="{{ route('labs.edit', $lab) }}" class="btn btn-outline-warning btn-lg mt-3">แก้ไขข้อมูลห้อง</a>
    @endif

  </div>
</div>
@endsection


