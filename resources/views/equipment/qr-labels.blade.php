<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<title>QR Labels - {{ $lab->code }}</title>
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;700&display=swap" rel="stylesheet">
<style>
  @page { size: A4; margin: 8mm; }
  body { font-family: 'Sarabun', sans-serif; margin: 0; }
  .toolbar { padding: 10px; background: #f1f3f5; margin-bottom: 8px; }
  .sheet { display: grid; grid-template-columns: repeat(3, 1fr); gap: 3mm; }
  .label { border: 1px dashed #999; padding: 2.5mm; height: 36mm; box-sizing: border-box;
           display: flex; gap: 2.5mm; align-items: center; break-inside: avoid; }
  .label svg { width: 30mm; height: 30mm; flex: none; }
  .code { font-weight: 700; font-size: 10.5pt; }
  .name { font-size: 8.5pt; line-height: 1.2; margin: 1mm 0; }
  .lab  { font-size: 7.5pt; color: #555; }
  @media print { .toolbar { display: none; } }
</style>
</head>
<body>
<div class="toolbar">
  <button onclick="window.print()">พิมพ์ป้าย</button>
  {{ $lab->name }} — {{ $labels->count() }} ป้าย (แนะนำกระดาษสติกเกอร์ A4 และปิดหัวกระดาษ-ท้ายกระดาษของเบราว์เซอร์)
</div>
<div class="sheet">
  @foreach($labels as $l)
    <div class="label">
      {!! $l['svg'] !!}
      <div>
        <div class="code">{{ $l['e']->asset_code }}</div>
        <div class="name">{{ \Illuminate\Support\Str::limit($l['e']->name, 55) }}</div>
        <div class="lab">{{ $lab->code }} | สแกนเพื่อดูข้อมูล / ยืม</div>
      </div>
    </div>
  @endforeach
</div>
</body>
</html>