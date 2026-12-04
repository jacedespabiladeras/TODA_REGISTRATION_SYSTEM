<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MTOP Application Form - {{ $application->application_number }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #111827;
            margin: 0;
            padding: 20px;
            background: #f3f4f6;
        }

        .print-toolbar {
            max-width: 210mm;
            margin: 0 auto 14px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #ffffff;
            padding: 10px 16px;
            border-radius: 6px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .btn {
            display: inline-block;
            padding: 7px 14px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 4px;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #111827;
        }

        .btn-primary {
            background: #0b2342;
            border-color: #0b2342;
            color: #ffffff;
        }

        .sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            background: #ffffff;
            padding: 12mm;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
        }

        .form-header {
            text-align: center;
            border-bottom: 2px solid #0b2342;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .form-header h1 {
            margin: 0;
            font-size: 15px;
            letter-spacing: 0.6px;
            color: #0b2342;
            text-transform: uppercase;
        }

        .form-header p {
            margin: 3px 0 0 0;
            font-size: 11px;
            color: #374151;
            text-transform: uppercase;
            font-weight: 600;
        }

        .meta-bar {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .meta-bar td {
            border: 1px solid #9ca3af;
            padding: 5px 8px;
            font-size: 10.5px;
        }

        .section-heading {
            background: #0b2342;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 4px 8px;
            margin: 10px 0 0 0;
            letter-spacing: 0.4px;
        }

        .form-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        .form-table th,
        .form-table td {
            border: 1px solid #9ca3af;
            padding: 5px 7px;
            vertical-align: top;
            text-align: left;
            font-size: 10.5px;
        }

        .form-table th {
            background: #f3f4f6;
            color: #1f2937;
            font-weight: 700;
            width: 22%;
        }

        .checkbox-box {
            display: inline-block;
            width: 12px;
            height: 12px;
            border: 1px solid #111827;
            text-align: center;
            line-height: 11px;
            font-size: 10px;
            font-weight: 700;
            margin-right: 5px;
        }

        .signatures-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 18px;
            page-break-inside: avoid;
        }

        .signatures-table td {
            width: 33.33%;
            text-align: center;
            padding: 0 12px;
            vertical-align: bottom;
            font-size: 10px;
        }

        .sig-line {
            border-bottom: 1px solid #111827;
            height: 34px;
            margin-bottom: 4px;
        }

        .sig-label {
            font-weight: 700;
            color: #111827;
        }

        .sig-sub {
            color: #4b5563;
            font-size: 9.5px;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
                margin: 0;
            }

            .print-toolbar {
                display: none !important;
            }

            .sheet {
                width: 100%;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }

            .section-heading {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .form-table th {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

    <div class="print-toolbar">
        <div>
            <strong>A4 Printable MTOP Application Form</strong> &mdash; {{ $application->application_number }}
        </div>
        <div>
            <a href="{{ route('mtop.show', $application->id) }}" class="btn">Back to Details</a>
            <button type="button" class="btn btn-primary" onclick="window.print()">Print Form (A4)</button>
        </div>
    </div>

    @php
        $docsByType = $application->documents->keyBy('document_type');
    @endphp

    <div class="sheet">
        <div class="form-header">
            <h1>Motorized Tricycle Operator's Permit (MTOP)</h1>
            <p>Application and Registration Form</p>
        </div>

        <table class="meta-bar">
            <tr>
                <td><strong>Application No.:</strong> {{ $application->application_number }}</td>
                <td><strong>MTOP No.:</strong> {{ $application->mtop_number }}</td>
                <td><strong>Application Type:</strong> {{ strtoupper($application->application_type) }}</td>
                <td><strong>Status:</strong> {{ strtoupper($application->status) }}</td>
            </tr>
            <tr>
                <td colspan="2"><strong>Applicant / Submitted By:</strong> {{ $application->submittedBy?->name ?? $application->operator_name }}</td>
                <td colspan="2"><strong>Date Filed:</strong> {{ $application->created_at->format('F d, Y') }}</td>
            </tr>
        </table>

        {{-- SECTION A: OPERATOR INFORMATION --}}
        <div class="section-heading">A. Operator Information</div>
        <table class="form-table">
            <tr>
                <th>Full Name</th>
                <td colspan="3"><strong>{{ $application->operator_name }}</strong></td>
            </tr>
            <tr>
                <th>Birthdate</th>
                <td>{{ $application->operator_birthdate?->format('F d, Y') ?? 'N/A' }}</td>
                <th>Gender</th>
                <td>{{ $application->operator_gender ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Complete Address</th>
                <td colspan="3">{{ $application->operator_address }}</td>
            </tr>
            <tr>
                <th>Barangay</th>
                <td>{{ $application->operator_barangay ?? 'N/A' }}</td>
                <th>Contact Number</th>
                <td>{{ $application->operator_contact_number }}</td>
            </tr>
            <tr>
                <th>TODA Association</th>
                <td colspan="3">{{ $application->toda_association ?? 'N/A' }}</td>
            </tr>
        </table>

        {{-- SECTION B: DRIVER INFORMATION --}}
        <div class="section-heading">B. Driver Information</div>
        <table class="form-table">
            <tr>
                <th>Full Name</th>
                <td>{{ $application->driver_name }}</td>
                <th>Operator is Driver</th>
                <td>{{ $application->is_operator_driver ? 'Yes (Same as Operator)' : 'No (Separate Driver)' }}</td>
            </tr>
            <tr>
                <th>Driver's License No.</th>
                <td>{{ $application->driver_license_number ?? 'N/A' }}</td>
                <th>Contact Number</th>
                <td>{{ $application->driver_contact_number ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Address</th>
                <td colspan="3">{{ $application->driver_address ?? 'N/A' }}</td>
            </tr>
        </table>

        {{-- SECTION C: VEHICLE INFORMATION --}}
        <div class="section-heading">C. Vehicle Information</div>
        <table class="form-table">
            <tr>
                <th>Plate Number</th>
                <td>{{ $application->plate_number }}</td>
                <th>Body Number</th>
                <td>{{ $application->body_number ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Make and Model</th>
                <td>{{ $application->make_model ?? 'N/A' }}</td>
                <th>Year Model</th>
                <td>{{ $application->year_model ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Engine Number</th>
                <td>{{ $application->engine_number ?? 'N/A' }}</td>
                <th>Chassis Number</th>
                <td>{{ $application->chassis_number ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>OR Number</th>
                <td>{{ $application->or_number ?? 'N/A' }}</td>
                <th>CR Number</th>
                <td>{{ $application->cr_number ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Insurance Expiration</th>
                <td colspan="3">{{ $application->insurance_expiration?->format('F d, Y') ?? 'N/A' }}</td>
            </tr>
        </table>

        {{-- SECTION D: FRANCHISE AND MTOP INFORMATION --}}
        <div class="section-heading">D. Franchise and MTOP Information</div>
        <table class="form-table">
            <tr>
                <th>Franchise Number</th>
                <td>{{ $application->franchise_number }}</td>
                <th>MTOP Number</th>
                <td>{{ $application->mtop_number }}</td>
            </tr>
            <tr>
                <th>Operating Zone</th>
                <td>{{ $application->operating_zone }}</td>
                <th>Application Type</th>
                <td>{{ ucfirst($application->application_type) }}</td>
            </tr>
            <tr>
                <th>Date Issued</th>
                <td>{{ $application->date_issued?->format('F d, Y') ?? 'N/A' }}</td>
                <th>Expiration Date</th>
                <td>{{ $application->expiration_date?->format('F d, Y') ?? 'N/A' }}</td>
            </tr>
            <tr>
                <th>Application Status</th>
                <td colspan="3">{{ ucfirst($application->status) }}</td>
            </tr>
        </table>

        {{-- SECTION E: REQUIRED DOCUMENTS CHECKLIST --}}
        <div class="section-heading">E. Required Documents Checklist</div>
        <table class="form-table">
            @foreach(\App\Models\MtopDocument::TYPES as $docKey => $docLabel)
                @php $doc = $docsByType->get($docKey); @endphp
                <tr>
                    <td style="width: 45%;">
                        <span class="checkbox-box">{{ $doc ? '✓' : ' ' }}</span>
                        <strong>{{ $docLabel }}</strong>
                    </td>
                    <td style="width: 35%;">
                        {{ $doc ? $doc->original_name : 'Not submitted' }}
                    </td>
                    <td style="width: 20%;">
                        @if($doc)
                            {{ $doc->is_verified ? 'Verified' : 'Uploaded (Pending Check)' }}
                        @else
                            {{ $docKey === 'previous_mtop' && $application->application_type === 'new' ? 'N/A (New)' : 'Missing' }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>

        {{-- ATTESTATION & SIGNATURES --}}
        <p style="font-size: 9.5px; color: #374151; margin-top: 10px; line-height: 1.4;">
            I hereby certify that the information provided above and the attached supporting documents are true, accurate, and complete to the best of my knowledge.
        </p>

        <table class="signatures-table">
            <tr>
                <td>
                    <div class="sig-line"></div>
                    <div class="sig-label">{{ strtoupper($application->operator_name) }}</div>
                    <div class="sig-sub">Applicant Signature Over Printed Name</div>
                    <div class="sig-sub">Date: ____________________</div>
                </td>
                <td>
                    <div class="sig-line"></div>
                    <div class="sig-label">{{ strtoupper($application->reviewedBy?->name ?? '________________________') }}</div>
                    <div class="sig-sub">Reviewed / Verified By</div>
                    <div class="sig-sub">Date: {{ $application->reviewed_at?->format('M d, Y') ?? '____________________' }}</div>
                </td>
                <td>
                    <div class="sig-line"></div>
                    <div class="sig-label">________________________</div>
                    <div class="sig-sub">Approving Authority</div>
                    <div class="sig-sub">Date: {{ $application->approved_at?->format('M d, Y') ?? '____________________' }}</div>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>

