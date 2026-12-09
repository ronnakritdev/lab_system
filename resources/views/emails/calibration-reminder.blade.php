<div style="font-family:Tahoma,sans-serif;font-size:14px">
  <h2 style="color:#d63384">แจ้งเตือน: ครุภัณฑ์ใกล้ครบรอบสอบเทียบ</h2>
  <p><b>{{ $equipment->asset_code }}</b> - {{ $equipment->name }}<br>
     ห้องแล็บ: {{ $equipment->lab->name }}<br>
     Serial No.: {{ $equipment->serial_no }}<br>
     สอบเทียบล่าสุด: {{ $equipment->last_calibration_date?->format('d/m/Y') ?? '-' }}<br>
     <b>ครบกำหนด: {{ $equipment->next_calibration_date->format('d/m/Y') }}</b></p>
  <p>เมื่อสอบเทียบเสร็จ กรุณาเข้าไปอัปเดตวันที่สอบเทียบในระบบ:
     <a href="{{ route('equipment.edit', $equipment) }}">แก้ไขข้อมูลเครื่องมือ</a></p>
</div>