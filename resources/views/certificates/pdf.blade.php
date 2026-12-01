<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  @page { margin: 0; }
  body { margin: 0; font-family: 'DejaVu Serif', serif; color: #1e293b; }
  .frame { margin: 28px; padding: 6px; border: 4px solid #5754dc; }
  .inner { border: 1px solid #d4d1fb; padding: 40px 50px; text-align: center; height: 420px; }
  .brand { font-family: 'DejaVu Sans', sans-serif; font-size: 20px; font-weight: bold; color: #5754dc; letter-spacing: 1px; }
  .title { font-size: 36px; margin: 22px 0 6px; color: #1e293b; letter-spacing: 2px; }
  .small { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; color: #64748b; }
  .name { font-size: 34px; margin: 14px 0; color: #4643c4; border-bottom: 1px solid #d4d1fb; display: inline-block; padding: 0 30px 6px; }
  .course { font-size: 22px; font-weight: bold; margin: 10px 0 4px; }
  .foot { width: 100%; margin-top: 36px; font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #475569; }
  .foot td { width: 33%; vertical-align: top; }
  .label { color: #94a3b8; font-size: 10px; text-transform: uppercase; letter-spacing: 1px; }
</style>
</head>
<body>
  <div class="frame">
    <div class="inner">
      <div class="brand">DTC EDUCATION</div>
      <div class="title">CERTIFICATE OF COMPLETION</div>
      <div class="small">This is to certify that</div>
      <div class="name">{{ $studentName }}</div>
      <div class="small">has successfully completed the course</div>
      <div class="course">{{ $courseTitle }}</div>

      <table class="foot">
        <tr>
          <td><div class="label">Issued on</div>{{ $issuedOn }}</td>
          <td><div class="label">Instructor</div>{{ $instructor }}</td>
          <td><div class="label">Certificate ID</div>{{ $code }}</td>
        </tr>
      </table>

      <div class="small" style="margin-top: 22px;">
        Verify this certificate: {{ $verifyUrl }}
      </div>
    </div>
  </div>
</body>
</html>