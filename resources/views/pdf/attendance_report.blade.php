<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #333; }
    .header { background: #4a235a; color: white; padding: 16px 20px; text-align: center; }
    .header h1 { font-size: 18px; margin-bottom: 3px; }
    .header p  { font-size: 10px; opacity: 0.85; }
    .badge { background: rgba(255,255,255,0.2); display: inline-block;
             padding: 3px 12px; border-radius: 10px; font-size: 10px; margin-top: 5px; }
    .body { padding: 16px; }
    .section-title { font-size: 12px; font-weight: bold; color: #4a235a;
                     border-bottom: 2px solid #4a235a; padding-bottom: 3px; margin: 12px 0 8px; }
    table { width: 100%; border-collapse: collapse; font-size: 9px; }
    th { background: #4a235a; color: white; padding: 6px 5px; text-align: center; }
    td { padding: 5px; border-bottom: 1px solid #eee; text-align: center; }
    td.name { text-align: left; font-weight: bold; }
    tr:nth-child(even) td { background: #f8f9fa; }
    .present { color: #1a7a1a; font-weight: bold; }
    .absent  { color: #c0392b; font-weight: bold; }
    .good    { color: #1a7a1a; }
    .bad     { color: #c0392b; }
    .footer  { text-align: center; font-size: 9px; color: #aaa;
               border-top: 1px solid #eee; padding: 10px; margin-top: 16px; }
</style>
</head>
<body>

<div class="header">
    <h1>{{ $school->name }}</h1>
    <p>Attendance Report &mdash; {{ $class_name }} {{ $section ? '('.$section.')' : '' }}</p>
    <div class="badge">{{ $month }}</div>
</div>

<div class="body">
    <div class="section-title">Monthly Attendance Summary</div>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th style="text-align:left">Student Name</th>
                <th>Student ID</th>
                <th>Present</th>
                <th>Absent</th>
                <th>Late</th>
                <th>Excused</th>
                <th>Total Days</th>
                <th>Attendance %</th>
            </tr>
        </thead>
        <tbody>
            @foreach($students as $i => $row)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td class="name">{{ $row['student']->full_name }}</td>
                <td>{{ $row['student']->student_id }}</td>
                <td class="present">{{ $row['summary']['present'] }}</td>
                <td class="absent">{{ $row['summary']['absent'] }}</td>
                <td>{{ $row['summary']['late'] }}</td>
                <td>{{ $row['summary']['excused'] }}</td>
                <td>{{ $row['summary']['total_days'] }}</td>
                <td class="{{ $row['summary']['percentage'] >= 75 ? 'good' : 'bad' }}">
                    {{ $row['summary']['percentage'] }}%
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="footer">
    Computer-generated report &mdash; {{ $school->name }} &mdash; {{ now()->format('d M Y H:i') }}
</div>
</body>
</html>
