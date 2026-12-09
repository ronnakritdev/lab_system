<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'ระบบจัดการครุภัณฑ์') | กองปฏิบัติการวิจัยและนวัตกรรม</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Sarabun', sans-serif; background: #f4f6fa; }
    .lab-card img { height: 210px; object-fit: cover; }
    .lab-card:hover { transform: translateY(-4px); transition: .2s; }
    .thumb { width: 70px; height: 70px; object-fit: cover; border-radius: 8px; }
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container">
    <a class="navbar-brand fw-bold" href="{{ route('home') }}">กองปฏิบัติการวิจัยและนวัตกรรม</a>
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
        @auth
          @if(auth()->user()->isAdmin())
            <li class="nav-item"><a class="nav-link" href="{{ route('admin.dashboard') }}">Dashboard</a></li>
          @endif
          <li class="nav-item"><a class="nav-link" href="{{ route('borrowings.mine') }}">การยืมของฉัน</a></li>
          <li class="nav-item"><a class="nav-link" href="{{ route('profile.edit') }}">{{ auth()->user()->name }}</a></li>
          <li class="nav-item">
            <form method="POST" action="{{ route('logout') }}">@csrf
              <button class="btn btn-sm btn-outline-light">ออกจากระบบ</button>
            </form>
          </li>
        @else
          <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">เข้าสู่ระบบ</a></li>
          <li class="nav-item"><a class="btn btn-sm btn-light" href="{{ route('register') }}">สมัครสมาชิก</a></li>
        @endauth
      </ul>
    </div>
  </div>
</nav>

<main class="@yield('container', 'container') py-4">
  @auth
    @if(! auth()->user()->email)
      <div class="alert alert-warning">กรุณาเพิ่มอีเมลเพื่อรับผลการอนุมัติ <a href="{{ route('profile.edit') }}" class="alert-link">แก้ไขข้อมูลส่วนตัว</a></div>
    @endif
  @endauth

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}
      @if(session('pdf_url')) <a href="{{ session('pdf_url') }}" target="_blank" class="alert-link ms-2">เปิดไฟล์ PDF</a> @endif
    </div>
  @endif
  @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
  @if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
  @endif
  @yield('content')
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>