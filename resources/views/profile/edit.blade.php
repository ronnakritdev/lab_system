@extends('layouts.app')
@section('title', 'ข้อมูลส่วนตัว')
@section('content')
<div class="row justify-content-center"><div class="col-md-6">
  <div class="card shadow-sm"><div class="card-body p-4">
    <h1 class="h4 fw-bold mb-3">ข้อมูลส่วนตัว</h1>
    <form method="POST" action="{{ route('profile.update') }}">@csrf @method('PUT')
      <div class="mb-3"><label class="form-label">เลขประจำตัวพนักงาน</label>
        <input class="form-control" value="{{ $user->employee_id }}" disabled></div>
      <div class="mb-3"><label class="form-label">ชื่อ-สกุล</label>
        <input name="name" class="form-control" value="{{ old('name', $user->name) }}" required></div>
      <div class="mb-3"><label class="form-label">อีเมล</label>
        <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required></div>
      <div class="row">
        <div class="col-md-6 mb-3"><label class="form-label">เบอร์ภายใน</label>
          <input name="phone_internal" class="form-control" value="{{ old('phone_internal', $user->phone_internal) }}" required></div>
        <div class="col-md-6 mb-3"><label class="form-label">เบอร์มือถือ</label>
          <input name="phone_mobile" class="form-control" value="{{ old('phone_mobile', $user->phone_mobile) }}" required></div>
      </div>
      <hr><p class="small text-muted">เปลี่ยนรหัสผ่าน (เว้นว่างได้ถ้าไม่เปลี่ยน)</p>
      <div class="mb-3"><input type="password" name="password" class="form-control" placeholder="รหัสผ่านใหม่"></div>
      <div class="mb-3"><input type="password" name="password_confirmation" class="form-control" placeholder="ยืนยันรหัสผ่านใหม่"></div>
      <button class="btn btn-primary w-100">บันทึก</button>
    </form>
  </div></div>
</div></div>
@endsection