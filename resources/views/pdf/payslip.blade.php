<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Slip Gaji - {{ $payroll->employee->name }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #1f2937;
            margin: 24px;
        }
        .header {
            border-bottom: 3px solid #183526;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .company-name {
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 0.5px;
            color: #183526;
            margin: 0;
        }
        .company-sub {
            font-size: 12px;
            color: #8c5308;
            font-weight: bold;
            margin: 2px 0 0 0;
        }
        .doc-title {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            color: #183526;
            margin: 14px 0 18px 0;
            text-transform: uppercase;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-table td {
            padding: 4px 6px;
            vertical-align: top;
        }
        .info-label {
            width: 18%;
            color: #4b5563;
        }
        .info-value {
            width: 32%;
            font-weight: bold;
        }
        .section-title {
            font-weight: bold;
            background-color: #f3efe4;
            color: #183526;
            border: 1px solid #d7ceb8;
            padding: 7px 10px;
            margin-top: 16px;
            font-size: 12px;
        }
        .detail-table td {
            border: 1px solid #d7ceb8;
            padding: 7px 10px;
        }
        .amount {
            text-align: right;
            white-space: nowrap;
        }
        .subtotal td {
            font-weight: bold;
            background-color: #faf8f3;
        }
        .take-home {
            margin-top: 18px;
            border: 2px solid #183526;
            background-color: #f3efe4;
            color: #183526;
        }
        .take-home td {
            padding: 10px 12px;
            font-size: 14px;
            font-weight: bold;
        }
        .signatures {
            margin-top: 36px;
        }
        .signatures td {
            width: 50%;
            text-align: center;
            vertical-align: top;
        }
        .sign-space {
            height: 60px;
        }
    </style>
</head>
<body>
    @php
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $periodLabel = ($months[$payroll->month] ?? $payroll->month) . ' ' . $payroll->year;
        $basicSalary = round((float) $payroll->basic_salary, 2);
        $fixedAllowance = round((float) $payroll->fixed_allowance, 2);
        $overtimePay = round((float) $payroll->overtime_pay, 2);
        $lateDeduction = round((float) $payroll->late_deduction, 2);
        $absentDeduction = round((float) $payroll->absent_deduction, 2);
        $totalEarnings = round($basicSalary + $fixedAllowance + $overtimePay, 2);
        $totalDeductions = round($lateDeduction + $absentDeduction, 2);
        $takeHomePay = round($totalEarnings - $totalDeductions, 2);
        $formatIdr = static fn (float $amount): string => 'Rp ' . number_format($amount, 2, ',', '.');
    @endphp

    <div class="header">
        <p class="company-name">PT SINAR TANI</p>
        <p class="company-sub">Peternakan Ayam Petelur &mdash; Divisi HRD &amp; Penggajian</p>
    </div>

    <div class="doc-title">Slip Gaji Karyawan &mdash; Periode {{ $periodLabel }}</div>

    <table class="info-table">
        <tr>
            <td class="info-label">Nama</td>
            <td class="info-value">: {{ $payroll->employee->name }}</td>
            <td class="info-label">Periode</td>
            <td class="info-value">: {{ $periodLabel }}</td>
        </tr>
        <tr>
            <td class="info-label">NIP</td>
            <td class="info-value">: {{ $payroll->employee->nip }}</td>
            <td class="info-label">Hari Kerja</td>
            <td class="info-value">: {{ $payroll->work_days }} hari (Lembur: {{ $payroll->overtime_days }})</td>
        </tr>
        <tr>
            <td class="info-label">Divisi</td>
            <td class="info-value">: {{ $payroll->employee->division }}</td>
            <td class="info-label">Cuti / Alpa</td>
            <td class="info-value">: {{ $payroll->leave_days }} cuti / {{ $payroll->absent_days }} alpa</td>
        </tr>
        <tr>
            <td class="info-label">Daily Rate</td>
            <td class="info-value">: {{ $formatIdr((float) $payroll->daily_rate) }}</td>
            <td class="info-label">Status Slip</td>
            <td class="info-value">: {{ strtoupper($payroll->status) }}</td>
        </tr>
    </table>

    <div class="section-title">Rincian Penerimaan</div>
    <table class="detail-table">
        <tr>
            <td>Gaji Pokok</td>
            <td class="amount">{{ $formatIdr($basicSalary) }}</td>
        </tr>
        <tr>
            <td>Tunjangan Tetap</td>
            <td class="amount">{{ $formatIdr($fixedAllowance) }}</td>
        </tr>
        <tr>
            <td>Upah Lembur ({{ $payroll->overtime_days }} hari)</td>
            <td class="amount">{{ $formatIdr($overtimePay) }}</td>
        </tr>
        <tr class="subtotal">
            <td>Total Penerimaan</td>
            <td class="amount">{{ $formatIdr($totalEarnings) }}</td>
        </tr>
    </table>

    <div class="section-title">Rincian Potongan</div>
    <table class="detail-table">
        <tr>
            <td>Denda Terlambat ({{ $payroll->late_days }} hari)</td>
            <td class="amount">{{ $formatIdr($lateDeduction) }}</td>
        </tr>
        <tr>
            <td>Potongan Alpa ({{ $payroll->absent_days }} hari)</td>
            <td class="amount">{{ $formatIdr($absentDeduction) }}</td>
        </tr>
        <tr class="subtotal">
            <td>Total Potongan</td>
            <td class="amount">{{ $formatIdr($totalDeductions) }}</td>
        </tr>
    </table>

    <table class="take-home">
        <tr>
            <td>TOTAL TAKE HOME PAY</td>
            <td class="amount">{{ $formatIdr($takeHomePay) }}</td>
        </tr>
    </table>

    <table class="signatures">
        <tr>
            <td>
                Disetujui oleh,<br>
                <strong>Divisi HRD PT Sinar Tani</strong>
                <div class="sign-space"></div>
                ( _______________________ )
            </td>
            <td>
                Diterima oleh,<br>
                <strong>{{ $payroll->employee->name }}</strong>
                <div class="sign-space"></div>
                ( _______________________ )
            </td>
        </tr>
    </table>
</body>
</html>
