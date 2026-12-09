@extends('layouts.app')
@section('title', 'สมัครสมาชิก')
@section('content')
<div class="row justify-content-center"><div class="col-md-6">
  <div class="card shadow-sm"><div class="card-body p-4">
    <h1 class="h4 fw-bold mb-3">สมัครสมาชิก</h1>
    <form method="POST" action="{{ route('register') }}">@csrf
      <div class="mb-3"><label class="form-label">ชื่อ-สกุล</label>
        <input name="name" class="form-control" value="{{ old('name') }}" required></div>
      <div class="mb-3"><label class="form-label">เลขประจำตัวพนักงาน (ใช้เป็นชื่อเข้าระบบ)</label>
        <input name="employee_id" class="form-control" value="{{ old('employee_id') }}" required></div>
      <div class="mb-3"><label class="form-label">อีเมล (สำหรับรับผลการอนุมัติ)</label>
        <input type="email" name="email" class="form-control" value="{{ old('email') }}" required></div>
      <div class="row">
        <div class="col-md-6 mb-3"><label class="form-label">เบอร์โทรศัพท์ภายใน</label>
          <input name="phone_internal" class="form-control" value="{{ old('phone_internal') }}" required></div>
        <div class="col-md-6 mb-3"><label class="form-label">เบอร์มือถือ</label>
          <input name="phone_mobile" class="form-control" value="{{ old('phone_mobile') }}" placeholder="0812345678" required></div>
      </div>
      <div class="mb-3"><label class="form-label">รหัสผ่าน (อย่างน้อย 8 ตัว)</label>
        <input type="password" name="password" class="form-control" required></div>
      <div class="mb-3"><label class="form-label">ยืนยันรหัสผ่าน</label>
        <input type="password" name="password_confirmation" class="form-control" required></div>
      <button class="btn btn-primary w-100">สมัครสมาชิก</button>
      <p class="text-center mt-3 mb-0">มีบัญชีแล้ว? <a href="{{ route('login') }}">เข้าสู่ระบบ</a></p>
    </form>
  </div></div>
</div></div>
@endsection