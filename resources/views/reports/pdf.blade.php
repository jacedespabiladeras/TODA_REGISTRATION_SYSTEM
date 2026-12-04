<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TODA Franchise Registration Report</title>
    <style>
        @page {
            size: 936pt 612pt; /* Philippine Long Bond Paper (8.5 x 13 in) in Landscape */
            margin: 24pt 24pt 32pt 24pt;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
            color: #1a1a1a;
            font-size: 8pt;
            line-height: 1.3;
            margin: 0;
            padding: 0;
        }

        /* HEADER SECTION */
        .report-header {
            width: 100%;
            margin-bottom: 12pt;
            border-bottom: 2pt solid #0b2342;
            padding-bottom: 8pt;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table td {
            vertical-align: middle;
            padding: 0;
        }

        .seal-cell {
            width: 65pt;
            text-align: left;
        }

        .seal-img {
            width: 55pt;
            height: 55pt;
        }

        .header-titles {
            text-align: center;
        }

        .country-title {
            font-size: 8.5pt;
            font-weight: 600;
            letter-spacing: 0.5pt;
            text-transform: uppercase;
            color: #4b5563;
            margin: 0;
        }

        .city-title {
            font-size: 11pt;
            font-weight: 700;
            letter-spacing: 0.5pt;
            text-transform: uppercase;
            color: #0b2342;
            margin: 1pt 0;
        }

        .office-title {
            font-size: 8pt;
            font-weight: 600;
            letter-spacing: 0.5pt;
            color: #374151;
            margin: 0;
        }

        .doc-title {
            font-size: 13pt;
            font-weight: 800;
            letter-spacing: 1pt;
            text-transform: uppercase;
            color: #0b2342;
            margin: 4pt 0 1pt 0;
        }

        .doc-subtitle {
            font-size: 8pt;
            color: #6b7280;
            margin: 0;
            font-style: italic;
        }

        .meta-cell {
            width: 180pt;
            text-align: right;
            font-size: 7.5pt;
            color: #4b5563;
            line-height: 1.4;
        }

        .meta-cell strong {
            color: #0b2342;
        }

        /* SUMMARY STRIP */
        .summary-bar {
            background-color: #f3f4f6;
            border: 1pt solid #e5e7eb;
            padding: 4pt 8pt;
            margin-bottom: 8pt;
            font-size: 7.5pt;
            color: #374151;
        }

        .summary-bar table {
            width: 100%;
            border-collapse: collapse;
        }

        .summary-bar td {
            padding: 0;
        }

        /* DATA TABLE */
        .report-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 7.5pt;
        }

        .report-table thead {
            display: table-header-group;
        }

        .report-table tr {
            page-break-inside: avoid;
        }

        .report-table th {
            background-color: #0b2342;
            color: #ffffff;
            font-weight: 700;
            font-size: 7pt;
            text-transform: uppercase;
            letter-spacing: 0.3pt;
            padding: 5pt 3pt;
            border: 0.5pt solid #0b2342;
            text-align: left;
            vertical-align: middle;
        }

        .report-table td {
            padding: 4pt 3pt;
            border: 0.5pt solid #cbd5e1;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .report-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        /* COLUMN WIDTHS (Total = 888pt) */
        .col-franchise { width: 70pt; }
        .col-operator  { width: 85pt; }
        .col-address   { width: 100pt; }
        .col-contact   { width: 65pt; }
        .col-toda      { width: 80pt; }
        .col-make      { width: 65pt; }
        .col-engine    { width: 70pt; }
        .col-chassis   { width: 70pt; }
        .col-plate     { width: 65pt; }
        .col-validity  { width: 95pt; }
        .col-status    { width: 55pt; text-align: center; }
        .col-processor { width: 68pt; }

        /* BADGES */
        .status-badge {
            display: inline-block;
            padding: 1.5pt 4pt;
            border-radius: 2pt;
            font-size: 6.5pt;
            font-weight: 700;
            text-transform: uppercase;
        }

        .status-active   { background-color: #d1e7dd; color: #0f5132; }
        .status-expiring { background-color: #fff3cd; color: #664d03; }
        .status-inactive { background-color: #f8d7da; color: #842029; }
        .status-cancelled{ background-color: #e2e3e5; color: #383d41; }

        .mono {
            font-family: 'Courier New', Courier, monospace;
            font-size: 7.5pt;
        }

        /* EMPTY STATE */
        .empty-row td {
            text-align: center;
            padding: 20pt;
            color: #6b7280;
            font-style: italic;
        }

        /* SIGNATURE SECTION (printed/PDF bottom) */
        .signature-section {
            margin-top: 20pt;
            page-break-inside: avoid;
            width: 100%;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
        }

        .signature-table td {
            width: 33.33%;
            padding: 0 15pt;
            text-align: center;
            font-size: 8pt;
            vertical-align: top;
        }

        .sig-line {
            border-bottom: 1pt solid #1f2937;
            margin-top: 35pt;
            margin-bottom: 4pt;
        }

        .sig-name {
            font-weight: 700;
            text-transform: uppercase;
            font-size: 8.5pt;
            color: #0b2342;
        }

        .sig-title {
            font-size: 7.5pt;
            color: #6b7280;
        }
    </style>
</head>
<body>

    {{-- REPORT HEADER --}}
    <div class="report-header">
        <table class="header-table">
            <tr>
                <td class="seal-cell">
                    @if(file_exists(public_path('images/Sorsogon_City_Seal.png')))
                        <img 
                            src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('images/Sorsogon_City_Seal.png'))) }}" 
                            alt="City Seal" 
                            class="seal-img"
                        >
                    @endif
                </td>
                <td class="header-titles">
                    <div class="country-title">Republic of the Philippines</div>
                    <div class="city-title">City Government of Sorsogon</div>
                    <div class="office-title">TODA REGISTRATION AND FRANCHISE MANAGEMENT SYSTEM</div>
                    <div class="doc-title">TODA Franchise Registration Report</div>
                    <div class="doc-subtitle">Official franchise registration and validity records</div>
                </td>
                <td class="meta-cell">
                    <div><strong>Date Generated:</strong> {{ $generatedAt }}</div>
                    <div><strong>Generated By:</strong> {{ $generatedBy }}</div>
                    <div><strong>Paper Standard:</strong> PH Long Bond (8.5 &times; 13 in)</div>
                    <div><strong>Total Records:</strong> {{ $franchises->count() }}</div>
                </td>
            </tr>
        </table>
    </div>

    {{-- FILTER SUMMARY STRIP (if any filters active) --}}
    @if(!empty($activeFiltersSummary))
        <div class="summary-bar">
            <table>
                <tr>
                    <td><strong>Applied Filters:</strong> {{ $activeFiltersSummary }}</td>
                    <td style="text-align: right;"><strong>Status as of:</strong> {{ now()->format('F d, Y') }}</td>
                </tr>
            </table>
        </div>
    @endif

    {{-- MAIN REPORT DATA TABLE --}}
    <table class="report-table">
        <thead>
            <tr>
                <th class="col-franchise">Franchise No.</th>
                <th class="col-operator">Operator Name</th>
                <th class="col-address">Address</th>
                <th class="col-contact">Contact No.</th>
                <th class="col-toda">TODA Association</th>
                <th class="col-make">Make</th>
                <th class="col-engine">Engine No.</th>
                <th class="col-chassis">Chassis No.</th>
                <th class="col-plate">LTO Plate No.</th>
                <th class="col-validity">Franchise Validity</th>
                <th class="col-status">Status</th>
                <th class="col-processor">Processed By</th>
            </tr>
        </thead>
        <tbody>
            @forelse($franchises as $franchise)
                @php
                    $operator = $franchise->operator;
                    $vehicle = $franchise->vehicle;
                    $driver = $vehicle?->driver;

                    $opName = $operator
                        ? trim($operator->first_name . ' ' . ($operator->middle_name ? $operator->middle_name . ' ' : '') . $operator->last_name)
                        : 'Unassigned';

                    $todaAssoc = $operator?->toda_association 
                        ?: ($driver?->toda_association ?: 'N/A');

                    $makeModel = $vehicle?->make ?: 'N/A';
                    if ($vehicle && $vehicle->model) {
                        $makeModel .= ' ' . $vehicle->model;
                    }

                    $validFrom = $franchise->franchise_date ? $franchise->franchise_date->format('M d, Y') : 'N/A';
                    $validTo = $franchise->expiration_date ? $franchise->expiration_date->format('M d, Y') : 'N/A';
                    $validityText = "{$validFrom} – {$validTo}";

                    $calcStatus = $franchise->calculated_status;
                    $statusClass = match($calcStatus) {
                        'Active' => 'status-active',
                        'Expiring' => 'status-expiring',
                        'Inactive', 'Expired' => 'status-inactive',
                        'Cancelled' => 'status-cancelled',
                        default => 'status-inactive',
                    };

                    $processor = $franchise->processor_name;
                @endphp
                <tr>
                    <td class="col-franchise"><strong class="mono">{{ $franchise->franchise_number }}</strong></td>
                    <td class="col-operator"><strong>{{ $opName }}</strong></td>
                    <td class="col-address">{{ $operator?->address ?? 'N/A' }}</td>
                    <td class="col-contact">{{ $operator?->contact_number ?? 'N/A' }}</td>
                    <td class="col-toda">{{ $todaAssoc }}</td>
                    <td class="col-make">{{ $makeModel }}</td>
                    <td class="col-engine mono">{{ $vehicle?->motor_number ?? 'N/A' }}</td>
                    <td class="col-chassis mono">{{ $vehicle?->chassis_number ?? 'N/A' }}</td>
                    <td class="col-plate mono">
                        <strong>{{ $vehicle?->plate_number ?? 'N/A' }}</strong>
                        @if($vehicle && $vehicle->lto_number)
                            <br><small style="color: #6b7280; font-size: 6.5pt;">LTO: {{ $vehicle->lto_number }}</small>
                        @endif
                    </td>
                    <td class="col-validity">{{ $validityText }}</td>
                    <td class="col-status">
                        <span class="status-badge {{ $statusClass }}">{{ $calcStatus }}</span>
                    </td>
                    <td class="col-processor">{{ $processor }}</td>
                </tr>
            @empty
                <tr class="empty-row">
                    <td colspan="12">No franchise registration records found matching the specified criteria.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- FORMAL SIGNATURE / ATTESTATION FOOTER --}}
    <div class="signature-section">
        <table class="signature-table">
            <tr>
                <td>
                    <div>Prepared &amp; Generated by:</div>
                    <div class="sig-line"></div>
                    <div class="sig-name">{{ $generatedBy }}</div>
                    <div class="sig-title">{{ auth()->user()->role?->name === 'admin' ? 'System Administrator' : 'Authorized Staff' }}</div>
                </td>
                <td>
                    <div>Verified by:</div>
                    <div class="sig-line"></div>
                    <div class="sig-name">Supervising Transportation Officer</div>
                    <div class="sig-title">Franchise &amp; Regulatory Division</div>
                </td>
                <td>
                    <div>Noted by:</div>
                    <div class="sig-line"></div>
                    <div class="sig-name">City Mayor / Licensing Head</div>
                    <div class="sig-title">City Government of Sorsogon</div>
                </td>
            </tr>
        </table>
    </div>

    {{-- PAGE NUMBER SCRIPT (DOMPDF) --}}
    <script type="text/php">
        if (isset($pdf)) {
            $text = "Page {PAGE_NUM} of {PAGE_COUNT}  |  Official Sorsogon City TODA Administrative Record";
            $size = 7.5;
            $font = $fontMetrics->getFont("DejaVu Sans", "normal");
            $width = $fontMetrics->getTextWidth($text, $font, $size);
            // 936pt width, 612pt height (Landscape Long Bond Paper)
            $pdf->page_text((936 - $width) / 2, 590, $text, $font, $size, array(0.4, 0.4, 0.4));
        }
    </script>
</body>
</html>

