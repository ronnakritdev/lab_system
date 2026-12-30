<!DOCTYPE html>
<html><head><meta charset="utf-8">
<style>
  body { font-family: garuda; font-size: 11pt; }
  .center { text-align: center; }
  h2, h3 { margin: 4px 0; }
  h4 { margin: 12px 0 4px; background: #e9ecef; padding: 4px 8px; }
  table { width: 100%; border-collapse: collapse; }
  .info td { border: 1px solid #999; padding: 5px 8px; }
  .info td.l { width: 28%; background: #f6f6f6; }
  .box { border: 1px solid #333; padding: 8px 10px; }
  .sign td { width: 50%; text-align: center; padding-top: 28px; vertical-align: top; }
</style></head>
<body>
@php
  $e = $borrowing->equipment; $u = $borrowing->user;
  $th = fn ($d) => $d ? $d->copy()->locale('th')->translatedFormat('j F') . ' ' . ($d->year + 543) . ' เวลา ' . $d->format('H:i') . ' น.' : '-';
@endphp

<div class="center">
  <h2>กองปฏิบัติการวิจัยและนวัตกรรม</h2>
  <h3>แบบฟอร์มการยืม-คืนครุภัณฑ์ห้องปฏิบัติการ</h3>
  <div>เลขที่ <b>{{ $borrowing->borrow_no }}</b> &nbsp; ห้องแล็บ <b>{{ $e->lab->name }}</b></div>
</div>

<h4>1. ข้อมูลผู้ยืม</h4>
<table class="info">
  <tr><td class="l">ชื่อ-สกุล</td><td>{{ $u->name }}</td></tr>
  <tr><td class="l">เลขประจำตัวพนักงาน</td><td>{{ $u->employee_id }}</td></tr>
  <tr><td class="l">เบอร์ภายใน / มือถือ</td><td>{{ $u->phone_internal }} / {{ $u->phone_mobile }}</td></tr>
</table>

<h4>2. ข้อมูลครุภัณฑ์</h4>
<table class="info">
  <tr><td class="l">รหัสครุภัณฑ์</td><td>{{ $e->asset_code }}</td></tr>
  <tr><td class="l">ชื่อเครื่องมือ</td><td>{{ $e->name }}</td></tr>
  <tr><td class="l">ยี่ห้อ / รุ่น</td><td>{{ $e->brand }} / {{ $e->model }}</td></tr>
  <tr><td class="l">Serial No.</td><td>{{ $e->serial_no }}</td></tr>
  <tr><td class="l">Location</td><td>{{ $e->location }}</td></tr>
  <tr><td class="l">ผู้รับผิดชอบเครื่องมือ</td><td>{{ $e->responsibleUsers()->map(fn ($responsible) => $responsible->name)->implode(', ') ?: '-' }}</td></tr>
</table>

<h4>3. รายละเอียดการยืม</h4>
<table class="info">
  <tr><td class="l">ระยะเวลายืม</td><td>{{ $th($borrowing->start_at) }} ถึง {{ $th($borrowing->end_at) }}</td></tr>
  <tr><td class="l">วัตถุประสงค์</td><td>{{ $borrowing->purpose }}</td></tr>
  <tr><td class="l">ผู้อนุมัติ</td><td>{{ $borrowing->approver?->name }} ({{ $th($borrowing->approved_at) }})</td></tr>
</table>

<h4>4. การรับครุภัณฑ์ (ตอนรับของ)</h4>
<div class="box">
  สภาพครุภัณฑ์เมื่อรับ ( ) ปกติ ( ) อื่นๆ ระบุ ..................................................................
  <table class="sign"><tr>
    <td>ลงชื่อ ........................................ ผู้ยืม (ผู้รับของ)<br>( {{ $u->name }} )<br>วันที่ ........../........../..........</td>
    <td>ลงชื่อ ........................................ ผู้ส่งมอบ<br>( {{ $borrowing->approver?->name }} )<br>วันที่ ......../........../.......... เวลา ..............</td>
  </tr></table>
</div>

<h4>5. การคืนครุภัณฑ์ (ตอนคืน)</h4>
<div class="box">
  สภาพครุภัณฑ์เมื่อคืน ( ) ปกติ ( ) ชำรุด ระบุ ..................................................................
  <table class="sign"><tr>
    <td>ลงชื่อ ........................................ ผู้ยืม (ผู้คืน)<br>( {{ $u->name }} )<br>วันที่ ........../........../..........</td>
    <td>ลงชื่อ ........................................ ผู้รับคืน<br>( {{ $borrowing->approver?->name }} )<br>วันที่ ......../........../.......... เวลา..............</td>
  </tr></table>
</div>
</body></html>