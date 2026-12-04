<x-app-layout>
    <x-sidebar />

    <div id="mainWrapper" class="main-wrapper">
        {{-- TOPBAR --}}
        <header class="topbar no-print">
            <div class="d-flex align-items-center gap-3">
                <button id="sidebarToggle" class="sidebar-toggle" type="button" aria-label="Toggle Sidebar">
                    <i class="bi bi-list"></i>
                </button>
                <div>
                    <h1 class="page-title mb-0">TODA Franchise Registration Report</h1>
                    <p class="text-muted small mb-0 d-none d-md-block">Official franchise registration and validity records</p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted small d-none d-md-block">
                    <i class="bi bi-calendar3 me-1"></i> {{ now()->format('d M Y') }}
                </span>
                <span class="badge bg-primary px-2.5 py-1.5" style="background-color: #0b2342 !important;">
                    {{ auth()->user()->role?->name === 'admin' ? 'Administrator' : 'Staff' }}
                </span>
                <x-user-menu />
            </div>
        </header>

        {{-- MAIN CONTENT --}}
        <main class="content">
            <div class="container-fluid">

                {{-- FLASH NOTIFICATIONS --}}
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show mb-4 no-print shadow-sm" role="alert" style="border-left: 4px solid #198754;">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-check-circle-fill fs-5 me-2 text-success"></i>
                            <div>
                                <strong>Success!</strong> {{ session('success') }}
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show mb-4 no-print shadow-sm" role="alert" style="border-left: 4px solid #dc3545;">
                        <div class="d-flex align-items-start">
                            <i class="bi bi-exclamation-triangle-fill fs-5 me-2 text-danger flex-shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Notice:</strong> {{ session('error') }}
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show mb-4 no-print shadow-sm" role="alert" style="border-left: 4px solid #dc3545;">
                        <div class="d-flex align-items-start">
                            <i class="bi bi-exclamation-triangle-fill fs-5 me-2 text-danger flex-shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Validation Error:</strong>
                                <ul class="mb-0 ps-3 mt-1">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                {{-- SUMMARY STATS CARDS --}}
                <div class="no-print">
                    <div class="section-group-title mt-0 mb-3">
                        <i class="bi bi-graph-up text-primary"></i> Franchise Report Overview
                    </div>
                    <div class="stats-grid mb-4">
                        <div class="stat-card stat-card-total">
                            <div class="stat-card-label">
                                Filtered Total
                                <span class="stat-badge stat-badge-total">All Records</span>
                            </div>
                            <div class="stat-card-value">{{ number_format($stats['total']) }}</div>
                        </div>
                        <div class="stat-card stat-card-active">
                            <div class="stat-card-label">
                                Active Franchises
                                <span class="stat-badge stat-badge-active">Active</span>
                            </div>
                            <div class="stat-card-value">{{ number_format($stats['active']) }}</div>
                        </div>
                        <div class="stat-card stat-card-expiring">
                            <div class="stat-card-label">
                                Expiring Franchises
                                <span class="stat-badge stat-badge-expiring">30 Days</span>
                            </div>
                            <div class="stat-card-value">{{ number_format($stats['expiring']) }}</div>
                        </div>
                        <div class="stat-card stat-card-inactive">
                            <div class="stat-card-label">
                                Inactive / Expired
                                <span class="stat-badge stat-badge-inactive">Expired</span>
                            </div>
                            <div class="stat-card-value">{{ number_format($stats['inactive']) }}</div>
                        </div>
                    </div>
                </div>

                {{-- REPORT FILTERS PANEL --}}
                <div class="card border-0 shadow-sm mb-4 filter-panel no-print">
                    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-funnel-fill text-primary" style="color: #0b2342 !important;"></i>
                            <h2 class="h6 mb-0 fw-bold" style="color: #0b2342;">Report Filters &amp; Query Parameters</h2>
                        </div>
                        @if(request()->hasAny(['search_franchise', 'search_operator', 'toda_association', 'status', 'validity', 'processed_by', 'date_from', 'date_to']))
                            <span class="badge bg-light text-primary border" style="font-size: 11px;">
                                <i class="bi bi-filter"></i> Filters Active
                            </span>
                        @endif
                    </div>
                    <div class="card-body p-4">
                        <form method="GET" action="{{ route('reports.index') }}" id="reportFilterForm">
                            <div class="row g-3">
                                {{-- 1. Search Franchise Number --}}
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label small fw-bold text-muted mb-1">
                                        <i class="bi bi-hash"></i> Franchise Number
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0 text-muted">
                                            <i class="bi bi-search"></i>
                                        </span>
                                        <input 
                                            type="text" 
                                            name="search_franchise" 
                                            class="form-control border-start-0 ps-0" 
                                            placeholder="e.g. TR-2026-0001" 
                                            value="{{ request('search_franchise') }}"
                                        >
                                    </div>
                                </div>

                                {{-- 2. Search Operator Name --}}
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label small fw-bold text-muted mb-1">
                                        <i class="bi bi-person"></i> Operator Name
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0 text-muted">
                                            <i class="bi bi-search"></i>
                                        </span>
                                        <input 
                                            type="text" 
                                            name="search_operator" 
                                            class="form-control border-start-0 ps-0" 
                                            placeholder="Operator first/last name..." 
                                            value="{{ request('search_operator') }}"
                                        >
                                    </div>
                                </div>

                                {{-- 3. Filter by TODA Association --}}
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label small fw-bold text-muted mb-1">
                                        <i class="bi bi-people"></i> TODA Association
                                    </label>
                                    <select name="toda_association" class="form-select">
                                        <option value="">All TODA Associations</option>
                                        @foreach($todaAssociations as $toda)
                                            <option value="{{ $toda }}" {{ request('toda_association') === $toda ? 'selected' : '' }}>
                                                {{ $toda }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- 4. Filter by Franchise Status --}}
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label small fw-bold text-muted mb-1">
                                        <i class="bi bi-flag"></i> Franchise Status
                                    </label>
                                    <select name="status" class="form-select">
                                        <option value="all" {{ request('status') === 'all' || !request('status') ? 'selected' : '' }}>All Status</option>
                                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                                        <option value="expiring" {{ request('status') === 'expiring' ? 'selected' : '' }}>Expiring (within 30 Days)</option>
                                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive / Expired</option>
                                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                    </select>
                                </div>

                                {{-- 5. Filter by Franchise Validity --}}
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label small fw-bold text-muted mb-1">
                                        <i class="bi bi-check2-circle"></i> Franchise Validity
                                    </label>
                                    <select name="validity" class="form-select">
                                        <option value="all" {{ request('validity') === 'all' || !request('validity') ? 'selected' : '' }}>All Validity</option>
                                        <option value="valid" {{ request('validity') === 'valid' ? 'selected' : '' }}>Currently Valid</option>
                                        <option value="expired" {{ request('validity') === 'expired' ? 'selected' : '' }}>Already Expired</option>
                                    </select>
                                </div>

                                {{-- 6. Filter by Staff/Admin (Processed By) --}}
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label small fw-bold text-muted mb-1">
                                        <i class="bi bi-person-badge"></i> Processed By (Staff / Admin)
                                    </label>
                                    <select name="processed_by" class="form-select">
                                        <option value="">All Processors</option>
                                        @foreach($processors as $proc)
                                            <option value="{{ $proc->id }}" {{ (string)request('processed_by') === (string)$proc->id ? 'selected' : '' }}>
                                                {{ $proc->name }} ({{ ucfirst($proc->role?->name ?? 'User') }})
                                            </option>
                                        @endforeach
                                        <option value="not_recorded" {{ request('processed_by') === 'not_recorded' ? 'selected' : '' }}>
                                            Not Recorded (Legacy Records)
                                        </option>
                                    </select>
                                </div>

                                {{-- 7. Filter by Date Range --}}
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label small fw-bold text-muted mb-1">
                                        <i class="bi bi-calendar-event"></i> Franchise Date (From)
                                    </label>
                                    <input 
                                        type="date" 
                                        name="date_from" 
                                        class="form-control" 
                                        value="{{ request('date_from') }}"
                                    >
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label small fw-bold text-muted mb-1">
                                        <i class="bi bi-calendar-event"></i> Franchise Date (To)
                                    </label>
                                    <input 
                                        type="date" 
                                        name="date_to" 
                                        class="form-control" 
                                        value="{{ request('date_to') }}"
                                    >
                                </div>

                                {{-- Action Buttons --}}
                                <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top">
                                    <div class="text-muted small">
                                        Showing <strong>{{ $franchises->count() }}</strong> matching franchise record(s)
                                        @if(!empty($activeFiltersSummary))
                                            &mdash; <span class="text-primary">{{ $activeFiltersSummary }}</span>
                                        @endif
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <button type="submit" class="btn btn-primary px-3 d-flex align-items-center gap-1" style="background-color: #0b2342; border-color: #0b2342;">
                                            <i class="bi bi-funnel"></i> Apply Filters
                                        </button>
                                        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary px-3 d-flex align-items-center gap-1">
                                            <i class="bi bi-arrow-counterclockwise"></i> Reset
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- REPORT ACTION TOOLBAR --}}
                <div class="card border-0 shadow-sm mb-4 action-bar no-print" style="background-color: #f8fafc; border-left: 4px solid #0b2342 !important;">
                    <div class="card-body p-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-secondary p-2" style="background-color: #0b2342 !important;">
                                <i class="bi bi-file-earmark-text-fill fs-6"></i>
                            </span>
                            <div>
                                <h3 class="h6 mb-0 fw-bold" style="color: #0b2342;">Report Generation &amp; Distribution</h3>
                                <p class="text-muted small mb-0">Official Philippine Long Bond paper format (8.5 &times; 13 in, Landscape)</p>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            {{-- Action 1: Print Report --}}
                            <button type="button" class="btn btn-outline-dark d-flex align-items-center gap-1.5 px-3" onclick="window.print()" title="Print hard copy on 8.5 x 13 in bond paper">
                                <i class="bi bi-printer-fill"></i>
                                <span>Print Report</span>
                            </button>

                            {{-- Action 2: Download PDF --}}
                            <a href="{{ route('reports.pdf', request()->query()) }}" class="btn btn-danger d-flex align-items-center gap-1.5 px-3" title="Download official PDF soft copy">
                                <i class="bi bi-file-earmark-pdf-fill"></i>
                                <span>Download PDF</span>
                            </a>

                            {{-- Action 3: Send through Gmail --}}
                            <button type="button" class="btn btn-success d-flex align-items-center gap-1.5 px-3" data-bs-toggle="modal" data-bs-target="#emailModal" title="Send PDF copy via Gmail">
                                <i class="bi bi-envelope-fill"></i>
                                <span>Send through Gmail</span>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- ==============================================================
                     OFFICIAL GOVERNMENT REPORT DOCUMENT (PRINTABLE & SCREEN PREVIEW)
                     ============================================================== --}}
                <div id="reportDocument" class="report-document-card card border-0 shadow-sm mb-5">
                    <div class="card-body p-4 p-md-5">

                        {{-- OFFICIAL GOVERNMENT HEADER --}}
                        <div class="gov-report-header mb-4 pb-3 border-bottom border-2" style="border-color: #0b2342 !important;">
                            <div class="d-flex align-items-center justify-content-between gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <img 
                                        src="{{ asset('images/Sorsogon_City_Seal.png') }}" 
                                        alt="City Government of Sorsogon Seal" 
                                        class="gov-seal"
                                        style="width: 75px; height: 75px; object-fit: contain;"
                                    >
                                    <div>
                                        <div class="gov-country text-uppercase small fw-bold tracking-wide" style="color: #4b5563; letter-spacing: 1px;">Republic of the Philippines</div>
                                        <div class="gov-city text-uppercase fw-bold" style="color: #0b2342; font-size: 15px; letter-spacing: 0.5px;">City Government of Sorsogon</div>
                                        <div class="gov-system text-uppercase small fw-semibold text-muted" style="font-size: 11px;">TODA Registration and Franchise Management System</div>
                                        <h2 class="gov-title text-uppercase fw-bolder mt-1 mb-0" style="color: #0b2342; font-size: 17px; letter-spacing: 1px;">
                                            TODA Franchise Registration Report
                                        </h2>
                                        <p class="gov-subtitle small text-muted mb-0 fst-italic">Official franchise registration and validity records</p>
                                    </div>
                                </div>
                                <div class="text-end gov-meta small" style="font-size: 11.5px; line-height: 1.5;">
                                    <div><strong class="text-dark">Date Generated:</strong> {{ now()->format('F d, Y h:i A') }}</div>
                                    <div><strong class="text-dark">Generated By:</strong> {{ auth()->user()->name }} ({{ ucfirst(auth()->user()->role?->name ?? 'User') }})</div>
                                    <div><strong class="text-dark">Paper Standard:</strong> PH Long Bond (8.5 &times; 13 in)</div>
                                    <div><strong class="text-dark">Total Records:</strong> {{ $franchises->count() }}</div>
                                </div>
                            </div>
                        </div>

                        {{-- ACTIVE FILTER STRIP (if any) --}}
                        @if(!empty($activeFiltersSummary))
                            <div class="filter-strip p-2 mb-3 bg-light border rounded small d-flex justify-content-between align-items-center">
                                <div><strong>Applied Filters:</strong> {{ $activeFiltersSummary }}</div>
                                <div class="text-muted">Status as of: {{ now()->format('F d, Y') }}</div>
                            </div>
                        @endif

                        {{-- 12-COLUMN OFFICIAL DATA TABLE --}}
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm align-middle gov-table mb-0" style="font-size: 11.5px;">
                                <thead style="background-color: #0b2342; color: #ffffff;">
                                    <tr class="align-middle text-uppercase" style="font-size: 10.5px; letter-spacing: 0.3px;">
                                        <th class="py-2 px-2 text-center" style="width: 7%;">Franchise No.</th>
                                        <th class="py-2 px-2" style="width: 10%;">Operator Name</th>
                                        <th class="py-2 px-2" style="width: 12%;">Address</th>
                                        <th class="py-2 px-2" style="width: 8%;">Contact No.</th>
                                        <th class="py-2 px-2" style="width: 9%;">TODA Association</th>
                                        <th class="py-2 px-2" style="width: 8%;">Make</th>
                                        <th class="py-2 px-2" style="width: 8%;">Engine No.</th>
                                        <th class="py-2 px-2" style="width: 8%;">Chassis No.</th>
                                        <th class="py-2 px-2" style="width: 8%;">LTO Plate No.</th>
                                        <th class="py-2 px-2" style="width: 11%;">Franchise Validity</th>
                                        <th class="py-2 px-2 text-center" style="width: 7%;">Status</th>
                                        <th class="py-2 px-2" style="width: 12%;">Processed By</th>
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

                                            $validFrom = $franchise->franchise_date ? $franchise->franchise_date->format('m/d/Y') : 'N/A';
                                            $validTo = $franchise->expiration_date ? $franchise->expiration_date->format('m/d/Y') : 'N/A';
                                            $validityText = "{$validFrom} – {$validTo}";

                                            $calcStatus = $franchise->calculated_status;
                                            $badgeClass = match($calcStatus) {
                                                'Active' => 'bg-success',
                                                'Expiring' => 'bg-warning text-dark',
                                                'Inactive', 'Expired' => 'bg-danger',
                                                'Cancelled' => 'bg-secondary',
                                                default => 'bg-secondary',
                                            };

                                            $processor = $franchise->processor_name;
                                        @endphp
                                        <tr>
                                            <td class="text-center font-monospace fw-bold" style="color: #0b2342;">
                                                {{ $franchise->franchise_number }}
                                            </td>
                                            <td class="fw-semibold">
                                                {{ $opName }}
                                            </td>
                                            <td>
                                                {{ $operator?->address ?? 'N/A' }}
                                            </td>
                                            <td class="font-monospace">
                                                {{ $operator?->contact_number ?? 'N/A' }}
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border">{{ $todaAssoc }}</span>
                                            </td>
                                            <td>
                                                {{ $makeModel }}
                                            </td>
                                            <td class="font-monospace">
                                                {{ $vehicle?->motor_number ?? 'N/A' }}
                                            </td>
                                            <td class="font-monospace">
                                                {{ $vehicle?->chassis_number ?? 'N/A' }}
                                            </td>
                                            <td class="font-monospace fw-bold">
                                                {{ $vehicle?->plate_number ?? 'N/A' }}
                                                @if($vehicle && $vehicle->lto_number)
                                                    <div class="small text-muted fw-normal" style="font-size: 10px;">LTO: {{ $vehicle->lto_number }}</div>
                                                @endif
                                            </td>
                                            <td class="font-monospace" style="font-size: 11px;">
                                                {{ $validityText }}
                                            </td>
                                            <td class="text-center">
                                                <span class="badge {{ $badgeClass }} px-2 py-1" style="font-size: 10px;">
                                                    {{ $calcStatus }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center gap-1.5">
                                                    <i class="bi bi-person-circle text-muted"></i>
                                                    <span class="fw-medium">{{ $processor }}</span>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="12" class="text-center py-5 text-muted">
                                                <div class="py-3">
                                                    <i class="bi bi-inbox fs-1 text-muted d-block mb-2"></i>
                                                    <p class="mb-1 fw-semibold">No franchise registration records found.</p>
                                                    <small>Try adjusting your search terms or filter criteria above.</small>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{-- OFFICIAL SIGNATURE / ATTESTATION BLOCK --}}
                        <div class="gov-signature-block mt-5 pt-4">
                            <div class="row text-center gy-4">
                                <div class="col-4">
                                    <div class="sig-title text-muted small mb-4">Prepared By:</div>
                                    <div class="sig-line border-bottom border-dark mx-auto" style="width: 75%; height: 25px;"></div>
                                    <div class="sig-name fw-bold mt-2" style="font-size: 12px; color: #0b2342;">{{ auth()->user()->name }}</div>
                                    <div class="sig-role text-muted small" style="font-size: 11px;">{{ auth()->user()->role?->name === 'admin' ? 'System Administrator' : 'Franchising Staff' }}</div>
                                </div>
                                <div class="col-4">
                                    <div class="sig-title text-muted small mb-4">Verified &amp; Certified By:</div>
                                    <div class="sig-line border-bottom border-dark mx-auto" style="width: 75%; height: 25px;"></div>
                                    <div class="sig-name fw-bold mt-2 text-uppercase" style="font-size: 12px; color: #0b2342;">City Franchising &amp; Licensing Officer</div>
                                    <div class="sig-role text-muted small" style="font-size: 11px;">City Government of Sorsogon</div>
                                </div>
                                <div class="col-4">
                                    <div class="sig-title text-muted small mb-4">Approved By:</div>
                                    <div class="sig-line border-bottom border-dark mx-auto" style="width: 75%; height: 25px;"></div>
                                    <div class="sig-name fw-bold mt-2 text-uppercase" style="font-size: 12px; color: #0b2342;">Hon. City Mayor</div>
                                    <div class="sig-role text-muted small" style="font-size: 11px;">City of Sorsogon, Sorsogon Province</div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </main>
    </div>

    {{-- ==============================================================
         SEND REPORT THROUGH GMAIL MODAL
         ============================================================== --}}
    <div class="modal fade no-print" id="emailModal" tabindex="-1" aria-labelledby="emailModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form method="POST" action="{{ route('reports.email') }}" id="sendEmailForm">
                    @csrf

                    {{-- Forward Current Filters to keep the email report matching screen --}}
                    @foreach(request()->query() as $key => $val)
                        @if($val !== null && $val !== '')
                            <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                        @endif
                    @endforeach

                    <div class="modal-header text-white" style="background-color: #0b2342;">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-envelope-paper-fill fs-5"></i>
                            <h5 class="modal-title h6 mb-0 fw-bold" id="emailModalLabel">Send Franchise Report via Gmail</h5>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body p-4">
                        <div class="alert alert-info py-2 px-3 small mb-3 border-0" style="background-color: #e0f2fe; color: #0369a1;">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            The generated PDF report (<strong>{{ $franchises->count() }} records</strong> on Philippine Long Bond Paper) will be automatically compiled and attached to this email.
                        </div>

                        {{-- Recipient Gmail --}}
                        <div class="mb-3">
                            <label for="recipient_email" class="form-label small fw-bold text-dark">
                                Recipient Gmail Address <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">
                                    <i class="bi bi-at"></i>
                                </span>
                                <input 
                                    type="email" 
                                    class="form-control" 
                                    id="recipient_email" 
                                    name="recipient_email" 
                                    placeholder="e.g. recipient@gmail.com" 
                                    value="{{ old('recipient_email') }}" 
                                    required
                                >
                            </div>
                            <div class="form-text small">Enter the recipient's valid email address.</div>
                        </div>

                        {{-- Subject --}}
                        <div class="mb-3">
                            <label for="email_subject" class="form-label small fw-bold text-dark">
                                Email Subject <span class="text-danger">*</span>
                            </label>
                            <input 
                                type="text" 
                                class="form-control" 
                                id="email_subject" 
                                name="subject" 
                                value="{{ old('subject', 'TODA Franchise Registration Report - ' . now()->format('M d, Y')) }}" 
                                required
                            >
                        </div>

                        {{-- Message --}}
                        <div class="mb-3">
                            <label for="email_message" class="form-label small fw-bold text-dark">
                                Custom Message (Optional)
                            </label>
                            <textarea 
                                class="form-control" 
                                id="email_message" 
                                name="message" 
                                rows="3" 
                                placeholder="Add any instructions or remarks for the recipient..."
                            >{{ old('message', 'Please find attached the official TODA Franchise Registration Report generated from the Sorsogon City Government Portal.') }}</textarea>
                        </div>
                    </div>

                    <div class="modal-footer bg-light py-2 px-4">
                        <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success btn-sm px-4 d-flex align-items-center gap-1.5" id="btnSubmitEmail">
                            <i class="bi bi-send-fill"></i>
                            <span>Send Email</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ==============================================================
         PRINT & SCREEN STYLES (PHILIPPINE LONG BOND PAPER)
         ============================================================== --}}
    <style>
        /* Screen enhancements */
        .report-document-card {
            background-color: #ffffff;
            border-radius: 8px;
        }

        .gov-table th {
            background-color: #0b2342 !important;
            color: #ffffff !important;
            vertical-align: middle;
            border: 1px solid #0b2342;
        }

        .gov-table td {
            vertical-align: middle;
            border: 1px solid #dee2e6;
        }

        /* -------------------------------------------------------------
           PRINT STYLES: PHILIPPINE LONG BOND PAPER (8.5 x 13 INCHES)
           LANDSCAPE ORIENTATION
           ------------------------------------------------------------- */
        @media print {
            @page {
                size: 13in 8.5in; /* Philippine Long Bond Landscape */
                margin: 0.35in;
            }

            /* Hide everything that is not the document */
            body {
                background: #ffffff !important;
                color: #000000 !important;
                font-size: 8.5pt !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .no-print,
            #sidebar,
            .sidebar,
            .topbar,
            .filter-panel,
            .action-bar,
            .stats-grid,
            .btn,
            .modal,
            .alert,
            nav,
            header,
            footer {
                display: none !important;
            }

            .main-wrapper {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }

            .content {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }

            .container-fluid {
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
                width: 100% !important;
            }

            #reportDocument {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                background: #ffffff !important;
            }

            #reportDocument .card-body {
                padding: 0 !important;
            }

            .gov-report-header {
                margin-bottom: 10pt !important;
                padding-bottom: 6pt !important;
                border-bottom: 2pt solid #000000 !important;
            }

            .gov-seal {
                width: 60px !important;
                height: 60px !important;
            }

            .gov-country {
                color: #333333 !important;
                font-size: 7.5pt !important;
            }

            .gov-city {
                color: #000000 !important;
                font-size: 11pt !important;
            }

            .gov-system {
                color: #555555 !important;
                font-size: 8pt !important;
            }

            .gov-title {
                color: #000000 !important;
                font-size: 12pt !important;
            }

            .gov-subtitle {
                color: #555555 !important;
                font-size: 7.5pt !important;
            }

            .gov-meta {
                font-size: 7.5pt !important;
                color: #222222 !important;
            }

            .gov-table {
                width: 100% !important;
                border-collapse: collapse !important;
                font-size: 7.5pt !important;
            }

            .gov-table thead {
                display: table-header-group !important; /* Repeats table header on next pages */
            }

            .gov-table tr {
                page-break-inside: avoid !important;
            }

            .gov-table th {
                background-color: #f1f5f9 !important;
                color: #000000 !important;
                border: 0.5pt solid #000000 !important;
                font-weight: 700 !important;
                padding: 3pt !important;
            }

            .gov-table td {
                border: 0.5pt solid #666666 !important;
                padding: 3pt !important;
                color: #000000 !important;
            }

            .gov-table .badge {
                border: 0.5pt solid #333 !important;
                color: #000000 !important;
                background: transparent !important;
                padding: 1pt 3pt !important;
            }

            .gov-signature-block {
                margin-top: 20pt !important;
                padding-top: 10pt !important;
                page-break-inside: avoid !important;
            }

            .sig-line {
                border-bottom: 1pt solid #000000 !important;
            }

            .sig-name {
                color: #000000 !important;
            }
        }
    </style>

    {{-- Modal Submit Loading State --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sendEmailForm = document.getElementById('sendEmailForm');
            const btnSubmitEmail = document.getElementById('btnSubmitEmail');

            if (sendEmailForm && btnSubmitEmail) {
                sendEmailForm.addEventListener('submit', function () {
                    btnSubmitEmail.disabled = true;
                    btnSubmitEmail.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Sending...';
                });
            }
        });
    </script>
</x-app-layout>
