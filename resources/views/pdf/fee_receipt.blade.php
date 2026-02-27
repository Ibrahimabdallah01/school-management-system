<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #333; }
    .header { background: #1a5c3a; color: white; padding: 20px; }
    .header-table { width: 100%; border-collapse: collapse; }
    .header-table td { vertical-align: middle; }
    .header h1 { font-size: 20px; margin-bottom: 4px; }
    .header p  { font-size: 11px; opacity: 0.85; }
    .receipt-title { font-size: 20px; font-weight: bold; text-align: right; }
    .receipt-num   { font-size: 12px; text-align: right; opacity: 0.9; }
    .body { padding: 20px; }
    .section-title { font-size: 13px; font-weight: bold; color: #1a5c3a;
                     border-bottom: 2px solid #1a5c3a; padding-bottom: 4px; margin: 16px 0 10px; }
    .info-table { width: 100%; border-collapse: collapse; }
    .info-table td { padding: 5px 8px; width: 50%; vertical-align: top; }
    .lbl { color: #888; font-size: 10px; }
    .val { font-weight: bold; font-size: 12px; }
    table { width: 100%; border-collapse: collapse; margin-top: 6px; }
    th { background: #1a5c3a; color: white; padding: 8px; text-align: left; font-size: 11px; }
    td { padding: 8px; border-bottom: 1px solid #eee; font-size: 11px; }
    tr:nth-child(even) td { background: #f8f9fa; }
    .text-right { text-align: right; }
    .total-box { background: #e8f5e9; border: 2px solid #1a5c3a; border-radius: 6px;
                 padding: 14px 16px; margin-top: 16px; }
    .total-inner { width: 100%; border-collapse: collapse; }
    .total-inner td { vertical-align: middle; }
    .total-lbl { font-size: 14px; font-weight: bold; color: #1a5c3a; }
    .total-amt { text-align: right; font-size: 22px; font-weight: bold; color: #1a5c3a; }
    .balance-info { margin-top: 6px; font-size: 11px; color: #555; }
    .paid-stamp { color: #1a7a1a; border: 3px solid #1a7a1a; border-radius: 6px;
                  padding: 5px 14px; font-size: 16px; font-weight: bold; display: inline-block; }
    .method-pill { background: #e8f5e9; color: #1a5c3a; padding: 3px 10px;
                   border-radius: 12px; font-size: 11px; }
    .thankyou { text-align: center; font-size: 14px; color: #1a5c3a;
                font-weight: bold; margin: 16px 0 8px; }
    .sig-table { width: 100%; border-collapse: collapse; margin-top: 36px; }
    .sig-table td { text-align: center; padding: 0 20px; }
    .sig-line { border-top: 1px solid #333; margin-bottom: 4px; }
    .sig-lbl { font-size: 10px; color: #666; }
    .footer { text-align: center; font-size: 10px; color: #aaa;
              border-top: 1px solid #eee; padding: 12px; margin-top: 20px; }
</style>
</head>
<body>

<div class="header">
    <table class="header-table">
        <tr>
            <td>
                <h1>{{ $school->name }}</h1>
                <p>{{ $school->address ?? '' }}</p>
                <p>{{ $school->email ?? '' }}{{ $school->phone ? ' | '.$school->phone : '' }}</p>
            </td>
            <td>
                <div class="receipt-title">FEE RECEIPT</div>
                <div class="receipt-num">{{ $payment->receipt_number }}</div>
            </td>
        </tr>
    </table>
</div>

<div class="body">

    <div class="section-title">Student Information</div>
    <table class="info-table">
        <tr>
            <td><div class="lbl">Student Name</div><div class="val">{{ $student->full_name }}</div></td>
            <td><div class="lbl">Student ID</div><div class="val">{{ $student->student_id }}</div></td>
        </tr>
        <tr>
            <td><div class="lbl">Class / Section</div><div class="val">{{ $student->classroom->name ?? '-' }} / {{ $student->section->name ?? '-' }}</div></td>
            <td><div class="lbl">Payment Date</div><div class="val">{{ $payment->payment_date->format('d M Y') }}</div></td>
        </tr>
    </table>

    <div class="section-title">Payment Details</div>
    <table class="info-table">
        <tr>
            <td><div class="lbl">Fee Type</div><div class="val">{{ ucwords(str_replace('_',' ', $invoice->feeStructure->fee_type)) }}</div></td>
            <td><div class="lbl">Payment Method</div><div class="val"><span class="method-pill">{{ strtoupper(str_replace('_',' ', $payment->payment_method)) }}</span></div></td>
        </tr>
        @if($payment->transaction_id)
        <tr>
            <td><div class="lbl">Transaction ID</div><div class="val">{{ $payment->transaction_id }}</div></td>
            <td></td>
        </tr>
        @endif
    </table>

    <div class="section-title">Fee Breakdown</div>
    <table>
        <thead>
            <tr>
                <th>Description</th>
                <th class="text-right">Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $invoice->feeStructure->name }}</td>
                <td class="text-right">{{ number_format($invoice->amount, 2) }}</td>
            </tr>
            @if($invoice->discount > 0)
            <tr>
                <td>Discount{{ $invoice->discount_reason ? ' ('.$invoice->discount_reason.')' : '' }}</td>
                <td class="text-right" style="color:#c0392b">- {{ number_format($invoice->discount, 2) }}</td>
            </tr>
            @endif
            @if($invoice->fine > 0)
            <tr>
                <td>Late Fine</td>
                <td class="text-right" style="color:#c0392b">+ {{ number_format($invoice->fine, 2) }}</td>
            </tr>
            @endif
            <tr style="font-weight:bold">
                <td>Net Invoice Amount</td>
                <td class="text-right">{{ number_format($invoice->net_amount, 2) }}</td>
            </tr>
            <tr>
                <td>Previously Paid</td>
                <td class="text-right">{{ number_format(max(0, $invoice->paid_amount - $payment->amount), 2) }}</td>
            </tr>
        </tbody>
    </table>

    <!-- Total Paid Box -->
    <div class="total-box">
        <table class="total-inner">
            <tr>
                <td class="total-lbl">Amount Paid Now</td>
                <td class="total-amt">{{ $school->currency ?? 'USD' }} {{ number_format($payment->amount, 2) }}</td>
            </tr>
        </table>
        <div class="balance-info">
            Remaining Balance: <strong>{{ $school->currency ?? 'USD' }} {{ number_format($invoice->balance, 2) }}</strong>
            &nbsp;|&nbsp;
            Status: <strong style="color:{{ $invoice->status === 'paid' ? '#1a7a1a' : '#e87c00' }}">
                {{ strtoupper($invoice->status) }}
            </strong>
        </div>
    </div>

    @if($invoice->status === 'paid')
    <div style="text-align:center; margin-top:12px">
        <span class="paid-stamp">PAID IN FULL</span>
    </div>
    @endif

    <div class="thankyou">Thank you for your payment!</div>

    <table class="sig-table">
        <tr>
            <td><div class="sig-line"></div><div class="sig-lbl">Received By</div></td>
            <td><div class="sig-line"></div><div class="sig-lbl">Accountant</div></td>
            <td><div class="sig-line"></div><div class="sig-lbl">Parent / Guardian</div></td>
        </tr>
    </table>

</div>

<div class="footer">
    Computer-generated receipt &mdash; {{ $school->name }} &mdash; {{ now()->format('d M Y H:i') }}
</div>
</body>
</html>
