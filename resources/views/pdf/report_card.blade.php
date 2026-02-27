<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #333; }
    .header { background: #1a3c5e; color: white; padding: 20px; text-align: center; }
    .header h1 { font-size: 22px; margin-bottom: 4px; }
    .header p  { font-size: 11px; opacity: 0.85; }
    .badge { background: rgba(255,255,255,0.2); display: inline-block;
             padding: 3px 14px; border-radius: 12px; font-size: 11px; margin-top: 6px; }
    .body { padding: 20px; }
    .section-title { font-size: 13px; font-weight: bold; color: #1a3c5e;
                     border-bottom: 2px solid #1a3c5e; padding-bottom: 4px; margin: 16px 0 10px; }
    .info-table { width: 100%; border-collapse: collapse; }
    .info-table td { padding: 5px 8px; width: 25%; vertical-align: top; }
    .lbl { color: #888; font-size: 10px; }
    .val { font-weight: bold; font-size: 12px; }
    table { width: 100%; border-collapse: collapse; margin-top: 6px; }
    th { background: #1a3c5e; color: white; padding: 8px; text-align: left; font-size: 11px; }
    td { padding: 7px 8px; border-bottom: 1px solid #eee; font-size: 11px; }
    tr:nth-child(even) td { background: #f8f9fa; }
    .total-row td { font-weight: bold; background: #e8f0fe !important; border-top: 2px solid #1a3c5e; }
    .pass  { color: #1a7a1a; font-weight: bold; }
    .fail  { color: #c0392b; font-weight: bold; }
    .grade-A { color: #1a7a1a; font-weight: bold; }
    .grade-B { color: #1a5c9e; font-weight: bold; }
    .grade-C { color: #e87c00; font-weight: bold; }
    .grade-F { color: #c0392b; font-weight: bold; }
    .summary-box { border: 1px solid #ddd; border-radius: 6px; padding: 14px;
                   margin-top: 16px; background: #f8f9fa; text-align: center; }
    .summary-table { width: 100%; border-collapse: collapse; }
    .summary-table td { text-align: center; padding: 8px; }
    .big-num { font-size: 24px; font-weight: bold; color: #1a3c5e; }
    .small-lbl { font-size: 10px; color: #888; margin-top: 2px; }
    .sig-table { width: 100%; border-collapse: collapse; margin-top: 40px; }
    .sig-table td { text-align: center; padding: 0 20px; }
    .sig-line { border-top: 1px solid #333; margin-bottom: 4px; }
    .sig-lbl { font-size: 10px; color: #666; }
    .footer { text-align: center; font-size: 10px; color: #aaa;
              border-top: 1px solid #eee; padding: 12px; margin-top: 20px; }
</style>
</head>
<body>

<div class="header">
    <h1>{{ $school->name }}</h1>
    <p>{{ $school->address ?? '' }}</p>
    <div class="badge">STUDENT REPORT CARD &mdash; {{ $academicYear->name }}</div>
</div>

<div class="body">

    <div class="section-title">Student Information</div>
    <table class="info-table">
        <tr>
            <td><div class="lbl">Student Name</div><div class="val">{{ $student->full_name }}</div></td>
            <td><div class="lbl">Student ID</div><div class="val">{{ $student->student_id }}</div></td>
            <td><div class="lbl">Class / Section</div><div class="val">{{ $student->classroom->name ?? '-' }} / {{ $student->section->name ?? '-' }}</div></td>
            <td><div class="lbl">Generated On</div><div class="val">{{ now()->format('d M Y') }}</div></td>
        </tr>
        <tr>
            <td><div class="lbl">Date of Birth</div><div class="val">{{ $student->date_of_birth?->format('d M Y') ?? '-' }}</div></td>
            <td><div class="lbl">Gender</div><div class="val">{{ ucfirst($student->gender) }}</div></td>
            <td><div class="lbl">Academic Year</div><div class="val">{{ $academicYear->name }}</div></td>
            <td><div class="lbl">Admission No.</div><div class="val">{{ $student->student_id }}</div></td>
        </tr>
    </table>

    @foreach($exams as $examData)
    @if(count($examData['marks']) > 0)
    <div class="section-title">{{ $examData['exam']['name'] }} &mdash; {{ ucfirst($examData['exam']['type']) }}</div>
    <table>
        <thead>
            <tr>
                <th>Subject</th>
                <th>Full Marks</th>
                <th>Pass Marks</th>
                <th>Marks Obtained</th>
                <th>Grade</th>
                <th>Grade Point</th>
                <th>Result</th>
            </tr>
        </thead>
        <tbody>
            @php $examTotal = 0; $examFull = 0; @endphp
            @foreach($examData['marks'] as $mark)
            @php
                $examTotal += $mark['marks_obtained'];
                $examFull  += $mark['full_marks'];
                $g = $mark['grade'];
                $gc = str_starts_with($g,'A') ? 'grade-A' : (str_starts_with($g,'B') ? 'grade-B' : (str_starts_with($g,'C') ? 'grade-C' : 'grade-F'));
                $passed = !$mark['is_absent'] && $mark['marks_obtained'] >= $mark['pass_marks'];
            @endphp
            <tr>
                <td>{{ $mark['subject']['name'] }}</td>
                <td>{{ $mark['full_marks'] }}</td>
                <td>{{ $mark['pass_marks'] }}</td>
                <td>{{ $mark['is_absent'] ? 'Absent' : $mark['marks_obtained'] }}</td>
                <td class="{{ $gc }}">{{ $mark['grade'] }}</td>
                <td>{{ $mark['grade_point'] }}</td>
                <td class="{{ $passed ? 'pass' : 'fail' }}">{{ $mark['is_absent'] ? 'Absent' : ($passed ? 'Pass' : 'Fail') }}</td>
            </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="3">Total</td>
                <td>{{ $examTotal }} / {{ $examFull }}</td>
                <td colspan="2">{{ $examFull > 0 ? round(($examTotal/$examFull)*100, 1) : 0 }}%</td>
                <td class="{{ $examTotal >= $examFull*0.4 ? 'pass' : 'fail' }}">
                    {{ $examTotal >= $examFull*0.4 ? 'PASS' : 'FAIL' }}
                </td>
            </tr>
        </tbody>
    </table>
    @endif
    @endforeach

    <!-- Summary -->
    <div class="summary-box">
        <div class="section-title" style="margin-top:0; text-align:left">Overall Summary</div>
        <table class="summary-table">
            <tr>
                <td><div class="big-num">{{ $attendance['percentage'] ?? 0 }}%</div><div class="small-lbl">Attendance</div></td>
                <td><div class="big-num">{{ $attendance['present'] ?? 0 }}</div><div class="small-lbl">Days Present</div></td>
                <td><div class="big-num">{{ $attendance['absent'] ?? 0 }}</div><div class="small-lbl">Days Absent</div></td>
                <td><div class="big-num">{{ count($exams) }}</div><div class="small-lbl">Exams Taken</div></td>
            </tr>
        </table>
    </div>

    <!-- Signatures -->
    <table class="sig-table">
        <tr>
            <td><div class="sig-line"></div><div class="sig-lbl">Class Teacher</div></td>
            <td><div class="sig-line"></div><div class="sig-lbl">Principal</div></td>
            <td><div class="sig-line"></div><div class="sig-lbl">Parent / Guardian</div></td>
        </tr>
    </table>

</div>

<div class="footer">
    Computer-generated document &mdash; {{ $school->name }} &mdash; {{ now()->format('d M Y H:i') }}
</div>
</body>
</html>
