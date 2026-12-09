@extends('layouts.app')
@section('title', 'เข้าสู่ระบบ')
@section('content')
<div class="row justify-content-center"><div class="col-md-5">
  <div class="card shadow-sm"><div class="card-body p-4">
    <h1 class="h4 fw-bold mb-3">เข้าสู่ระบบ</h1>
    <form method="POST" action="{{ route('login') }}">@csrf
      <div class="mb-3"><label class="form-label">เลขประจำตัวพนักงาน</label>
        <input name="employee_id" class="form-control" value="{{ old('employee_id') }}" required autofocus></div>
      <div class="mb-3"><label class="form-label">รหัสผ่าน</label>
        <input type="password" name="password" class="form-control" required></div>
      <div class="form-check mb-3"><input type="checkbox" name="remember" class="form-check-input" id="rm">
        <label for="rm" class="form-check-label">จดจำการเข้าสู่ระบบ</label></div>
      <button class="btn btn-primary w-100">เข้าสู่ระบบ</button>
      <p class="text-center mt-3 mb-0">ยังไม่มีบัญชี? <a href="{{ route('register') }}">สมัครสมาชิก</a></p>
    </form>
  </div></div>
</div></div>
@endsection