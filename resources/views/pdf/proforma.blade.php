<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>UEDBMS Duty Proforma - {{ $application->application_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; line-height: 1.5; }
        .header { text-align: center; border-bottom: 2px solid #1e3a8a; padding-bottom: 10px; margin-bottom: 18px; }
        .header h2 { margin: 0; color: #1e3a8a; font-size: 17px; text-transform: uppercase; }
        .header p { margin: 3px 0 0; font-size: 11px; color: #4b5563; }
        .meta-bar { width: 100%; margin-bottom: 16px; }
        .meta-bar td { vertical-align: top; }
        .badge { display: inline-block; padding: 3px 8px; background: #e0e7ff; color: #1e3a8a; font-weight: bold; font-size: 11px; border-radius: 4px; }
        table.details { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        table.details th, table.details td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        table.details th { background: #f1f5f9; width: 34%; font-weight: bold; color: #0f172a; }
        .noc-box { border: 1px dashed #64748b; padding: 12px; background: #f8fafc; margin-top: 14px; }
        .noc-box h4 { margin: 0 0 6px; font-size: 13px; color: #0f172a; }
        .signatures { width: 100%; margin-top: 48px; }
        .signatures td { width: 50%; text-align: center; vertical-align: bottom; }
        .sig-line { border-top: 1px solid #334155; width: 75%; margin: 0 auto; padding-top: 5px; font-size: 11px; }
        .footer { margin-top: 25px; font-size: 10px; color: #64748b; text-align: center; border-top: 1px solid #e2e8f0; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>University Examination Duty &amp; Billing Management System</h2>
        <p>Official Examination Duty Application &amp; Institutional NOC Proforma</p>
    </div>

    <table class="meta-bar">
        <tr>
            <td>
                <strong>Application No:</strong> {{ $application->application_no }}<br>
                <strong>Status:</strong> <span class="badge">{{ strtoupper($application->status) }}</span><br>
                <strong>Generated At:</strong> {{ $generatedAt }}
            </td>
            <td style="text-align: right;">
                <img src="data:image/svg+xml;base64,{{ $qrBase64 }}" width="95" height="95" alt="Verification QR">
                <div style="font-size: 9px; color: #475569;">Token: {{ $qrToken }}</div>
            </td>
        </tr>
    </table>

    <table class="details">
        <tr>
            <th>Applicant Name</th>
            <td>{{ $snapshot['name'] ?? 'N/A' }}</td>
        </tr>
        <tr>
            <th>Designation &amp; Pay Scale</th>
            <td>{{ $snapshot['designation'] ?? 'N/A' }} ({{ $snapshot['bps_scale'] ?? 'N/A' }})</td>
        </tr>
        <tr>
            <th>Parent Institution / College</th>
            <td>{{ $snapshot['college_name'] ?? 'N/A' }}</td>
        </tr>
        <tr>
            <th>Contact Email / Phone</th>
            <td>{{ $snapshot['email'] ?? 'N/A' }} | {{ $snapshot['phone'] ?? 'N/A' }}</td>
        </tr>
        <tr>
            <th>Exam Session</th>
            <td>{{ $snapshot['session_title'] ?? 'N/A' }} ({{ $snapshot['session_code'] ?? '' }})</td>
        </tr>
        <tr>
            <th>Applied Exam Center</th>
            <td>{{ $snapshot['center_name'] ?? 'N/A' }} [{{ $snapshot['center_code'] ?? '' }}]</td>
        </tr>
        <tr>
            <th>Applied Duty Role &amp; Rate</th>
            <td>{{ $snapshot['role_title'] ?? 'N/A' }} — PKR {{ number_format((float) ($snapshot['daily_rate'] ?? 0), 2) }} / day</td>
        </tr>
    </table>

    <div class="noc-box">
        <h4>No Objection Certificate (NOC) Endorsement by Head of Institution</h4>
        <p style="margin: 0; font-size: 11px;">
            Certified that the particulars stated above have been verified from official service records. This institution has
            <strong>no objection</strong> to relieving the above-named faculty member for performing university examination duties
            during the specified examination session.
        </p>

        <table class="signatures">
            <tr>
                <td><div class="sig-line">Signature of Applicant</div></td>
                <td><div class="sig-line">Principal / Head of Department (Seal &amp; Sign)</div></td>
            </tr>
        </table>
    </div>

    <div class="footer">
        Immutable Snapshot Reference (FR-024) &bull; Verify authenticity via QR Token {{ $qrToken }}
    </div>
</body>
</html>