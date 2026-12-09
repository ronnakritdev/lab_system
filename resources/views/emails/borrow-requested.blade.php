@php $e = $borrowing->equipment; $u = $borrowing->user; @endphp
<div style="font-family:Tahoma,sans-serif;font-size:14px;color:#222">
  <h2 style="color:#0d6efd">มีคำขอยืมครุภัณฑ์ใหม่ เลขที่ {{ $borrowing->borrow_no }}</h2>

  <h3>รายละเอียดเครื่องมือ</h3>
  <table border="1" cellpadding="6" style="border-collapse:collapse">
    <tr><td>รหัสครุภัณฑ์</td><td>{{ $e->asset_code }}</td></tr>
    <tr><td>ชื่อเครื่องมือ</td><td>{{ $e->name }}</td></tr>
    <tr><td>ยี่ห้อ / รุ่น</td><td>{{ $e->brand }} / {{ $e->model }}</td></tr>
    <tr><td>Serial No.</td><td>{{ $e->serial_no }}</td></tr>
    <tr><td>ห้องแล็บ / Location</td><td>{{ $e->lab->name }} / {{ $e->location }}</td></tr>
  </table>

  <h3>รายละเอียดผู้ยืม</h3>
  <table border="1" cellpadding="6" style="border-collapse:collapse">
    <tr><td>ชื่อ-สกุล</td><td>{{ $u->name }}</td></tr>
    <tr><td>เลขประจำตัวพนักงาน</td><td>{{ $u->employee_id }}</td></tr>
    <tr><td>เบอร์ภายใน</td><td>{{ $u->phone_internal }}</td></tr>
    <tr><td>เบอร์มือถือ</td><td>{{ $u->phone_mobile }}</td></tr>
    <tr><td>อีเมล</td><td>{{ $u->email }}</td></tr>
  </table>

  <h3>ช่วงเวลาที่ยืม</h3>
  <p>{{ $borrowing->start_at->format('d/m/Y H:i') }} ถึง {{ $borrowing->end_at->format('d/m/Y H:i') }}<br>
     วัตถุประสงค์: {{ $borrowing->purpose }}</p>

  <p><a href="{{ route('equipment.index', $e->lab) }}"
        style="background:#0d6efd;color:#fff;padding:10px 16px;text-decoration:none;border-radius:6px">
     เข้าสู่ระบบเพื่ออนุมัติ</a></p>
</div>