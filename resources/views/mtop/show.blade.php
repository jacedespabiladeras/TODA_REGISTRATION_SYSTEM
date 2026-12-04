<x-app-layout>
    <x-sidebar />

    <div id="mainWrapper" class="main-wrapper">
        {{-- TOPBAR --}}
        <header class="topbar">
            <div class="d-flex align-items-center gap-3">
                <button id="sidebarToggle" class="sidebar-toggle" type="button">
                    <i class="bi bi-list"></i>
                </button>
                <div>
                    <h1 class="page-title mb-0">MTOP Application Details</h1>
                    <p class="text-muted small mb-0">{{ $application->application_number }} &bull; MTOP No: {{ $application->mtop_number }}</p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('mtop.print', $application->id) }}" target="_blank" class="btn btn-outline-dark btn-sm d-flex align-items-center gap-1.5">
                    <i class="bi bi-printer"></i> Print A4 Form
                </a>
                <a href="{{ route('mtop.index') }}" class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-1.5">
                    <i class="bi bi-arrow-left"></i> Back to List
                </a>
            </div>
        </header>

        {{-- MAIN CONTENT --}}
        <main class="content">
            <div class="container-fluid">

                {{-- FLASH MESSAGES --}}
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert" style="border-left: 4px solid #198754;">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert" style="border-left: 4px solid #dc3545;">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert" style="border-left: 4px solid #dc3545;">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @php
                    $validityStatus = $application->validity_status;
                    $badgeStyle = \App\Models\MtopApplication::badgeStyleForStatus($validityStatus);
                    $remainingDays = $application->remaining_days;
                    $docsByType = $application->documents->keyBy('document_type');
                @endphp

                <div class="row g-4">
                    {{-- LEFT COLUMN: SUMMARY & REVIEW ACTIONS --}}
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm p-4 mb-4">
                            <div class="card-body text-center p-0">
                                <div class="rounded-circle d-inline-flex align-items-center justify-content-center bg-light mb-3" style="width: 76px; height: 76px; font-size: 30px; border: 3px solid #0b2342;">
                                    <i class="bi bi-card-checklist" style="color: #0b2342;"></i>
                                </div>
                                <h4 class="fw-bold text-dark mb-1">{{ $application->mtop_number }}</h4>
                                <p class="text-muted small mb-2">Application Ref: <code>{{ $application->application_number }}</code></p>

                                <div class="d-flex justify-content-center gap-2 mb-3">
                                    <span class="badge px-3 py-1.5 text-uppercase" style="font-size: 11px; border-radius: 20px; {{ $badgeStyle }}">
                                        {{ $validityStatus }}
                                    </span>
                                    <span class="badge px-3 py-1.5 text-uppercase bg-light text-dark border" style="font-size: 11px; border-radius: 20px;">
                                        {{ ucfirst($application->application_type) }}
                                    </span>
                                </div>

                                <div class="p-3 bg-light rounded text-start mb-4 small">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted">Application Status:</span>
                                        <strong class="text-uppercase">{{ $application->status }}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted">Operating Zone:</span>
                                        <strong>{{ $application->operating_zone }}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted">Date Issued:</span>
                                        <strong>{{ $application->date_issued?->format('M d, Y') ?? 'N/A' }}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted">Expiration Date:</span>
                                        <strong>{{ $application->expiration_date?->format('M d, Y') ?? 'N/A' }}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted">Remaining Days:</span>
                                        <strong class="{{ $remainingDays !== null && $remainingDays < 0 ? 'text-danger' : ($remainingDays !== null && $remainingDays <= 30 ? 'text-warning' : 'text-success') }}">
                                            @if($application->status !== 'approved' || $remainingDays === null)
                                                N/A ({{ ucfirst($application->status) }})
                                            @elseif($remainingDays < 0)
                                                Expired ({{ abs($remainingDays) }}d ago)
                                            @elseif($remainingDays === 0)
                                                Expires Today
                                            @else
                                                {{ $remainingDays }} days left
                                            @endif
                                        </strong>
                                    </div>
                                </div>

                                {{-- WORKFLOW ACTIONS --}}
                                <div class="d-grid gap-2">
                                    @if($application->status === 'pending')
                                        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#approveModal">
                                            <i class="bi bi-check-circle me-1.5"></i> Approve &amp; Register MTOP
                                        </button>
                                        <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal">
                                            <i class="bi bi-x-circle me-1.5"></i> Reject Application
                                        </button>
                                    @elseif($application->status === 'approved')
                                        <a href="{{ route('mtop.create', ['renewal_from' => $application->id]) }}" class="btn btn-success">
                                            <i class="bi bi-arrow-repeat me-1.5"></i> Create Renewal Application
                                        </a>
                                    @endif

                                    <a href="{{ route('mtop.edit', $application->id) }}" class="btn btn-outline-primary" style="border-color: #0b2342; color: #0b2342;">
                                        <i class="bi bi-pencil-square me-1.5"></i> Edit Application
                                    </a>

                                    <a href="{{ route('mtop.print', $application->id) }}" target="_blank" class="btn btn-outline-dark">
                                        <i class="bi bi-printer me-1.5"></i> Print A4 Form
                                    </a>

                                    @if($application->status !== 'approved')
                                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteAppModal">
                                            <i class="bi bi-trash me-1.5"></i> Delete Application
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- AUDIT & PERMIT REGISTRATION CARD --}}
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-bottom p-3">
                                <h6 class="mb-0 fw-bold" style="color: #0b2342;">
                                    <i class="bi bi-clock-history me-1.5"></i> Review &amp; Registration Audit
                                </h6>
                            </div>
                            <div class="card-body p-3 small">
                                <div class="mb-2">
                                    <span class="text-muted d-block">Submitted By:</span>
                                    <strong>{{ $application->submittedBy?->name ?? 'System Admin' }}</strong>
                                    <span class="text-muted">on {{ $application->created_at->format('M d, Y h:i A') }}</span>
                                </div>
                                @if($application->reviewed_at)
                                    <div class="mb-2 pt-2 border-top">
                                        <span class="text-muted d-block">Reviewed By:</span>
                                        <strong>{{ $application->reviewedBy?->name ?? 'System Admin' }}</strong>
                                        <span class="text-muted">on {{ $application->reviewed_at->format('M d, Y h:i A') }}</span>
                                    </div>
                                @endif
                                @if($application->review_remarks)
                                    <div class="mb-2 pt-2 border-top">
                                        <span class="text-muted d-block">Review Remarks:</span>
                                        <p class="mb-0 text-dark">{{ $application->review_remarks }}</p>
                                    </div>
                                @endif
                                @if($application->permit)
                                    <div class="pt-2 border-top">
                                        <span class="badge bg-success-subtle text-success border border-success-subtle w-100 py-2 text-start">
                                            <i class="bi bi-patch-check-fill me-1"></i>
                                            Permit Registered: {{ $application->permit->mtop_number }}
                                            ({{ ucfirst($application->permit->status) }})
                                        </span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- RIGHT COLUMN: SECTIONS A-E --}}
                    <div class="col-lg-8">
                        {{-- SECTION A: OPERATOR INFORMATION --}}
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white border-bottom p-3 d-flex justify-content-between align-items-center">
                                <h6 class="mb-0 fw-bold" style="color: #0b2342;">A. Operator Information</h6>
                                @if($application->operator)
                                    <a href="{{ route('operators.show', $application->operator->id) }}" class="btn btn-sm btn-outline-primary">
                                        View Operator Profile <i class="bi bi-box-arrow-up-right ms-1"></i>
                                    </a>
                                @endif
                            </div>
                            <div class="card-body p-3">
                                <table class="table table-sm table-borderless mb-0" style="font-size: 14px;">
                                    <tbody>
                                        <tr>
                                            <th class="text-muted" style="width: 32%;">Full Name</th>
                                            <td class="fw-semibold">{{ $application->operator_name }}</td>
                                        </tr>
                                        <tr>
                                            <th class="text-muted">Birthdate / Gender</th>
                                            <td>{{ $application->operator_birthdate?->format('F d, Y') ?? 'N/A' }} &bull; {{ $application->operator_gender ?? 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <th class="text-muted">Complete Address</th>
                                            <td>{{ $application->operator_address }}</td>
                                        </tr>
                                        <tr>
                                            <th class="text-muted">Barangay</th>
                                            <td>{{ $application->operator_barangay ?? 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <th class="text-muted">Contact Number</th>
                                            <td>{{ $application->operator_contact_number }}</td>
                                        </tr>
                                        <tr>
                                            <th class="text-muted">TODA Association</th>
                                            <td><span class="badge bg-light text-dark border">{{ $application->toda_association ?? 'N/A' }}</span></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- SECTION B: DRIVER INFORMATION --}}
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white border-bottom p-3 d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center gap-2">
                                    <h6 class="mb-0 fw-bold" style="color: #0b2342;">B. Driver Information</h6>
                                    @if($application->is_operator_driver)
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">Operator is also the Driver</span>
                                    @endif
                                </div>
                                @if($application->driver)
                                    <a href="{{ route('drivers.show', $application->driver->id) }}" class="btn btn-sm btn-outline-primary">
                                        View Driver Profile <i class="bi bi-box-arrow-up-right ms-1"></i>
                                    </a>
                                @endif
                            </div>
                            <div class="card-body p-3">
                                <table class="table table-sm table-borderless mb-0" style="font-size: 14px;">
                                    <tbody>
                                        <tr>
                                            <th class="text-muted" style="width: 32%;">Full Name</th>
                                            <td class="fw-semibold">{{ $application->driver_name }}</td>
                                        </tr>
                                        <tr>
                                            <th class="text-muted">Driver's License Number</th>
                                            <td><code>{{ $application->driver_license_number ?? 'N/A' }}</code></td>
                                        </tr>
                                        <tr>
                                            <th class="text-muted">Contact Number</th>
                                            <td>{{ $application->driver_contact_number ?? 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <th class="text-muted">Address</th>
                                            <td>{{ $application->driver_address ?? 'N/A' }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- SECTION C: VEHICLE & SECTION D: FRANCHISE --}}
                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <div class="card border-0 shadow-sm h-100">
                                    <div class="card-header bg-white border-bottom p-3 d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0 fw-bold" style="color: #0b2342;">C. Vehicle Information</h6>
                                        @if($application->vehicle)
                                            <a href="{{ route('vehicles.show', $application->vehicle->id) }}" class="btn btn-sm btn-outline-primary py-0 px-2">View</a>
                                        @endif
                                    </div>
                                    <div class="card-body p-3">
                                        <table class="table table-sm table-borderless mb-0" style="font-size: 13.5px;">
                                            <tbody>
                                                <tr><th class="text-muted" style="width: 45%;">Plate Number</th><td><code>{{ $application->plate_number }}</code></td></tr>
                                                <tr><th class="text-muted">Body Number</th><td>{{ $application->body_number ?? 'N/A' }}</td></tr>
                                                <tr><th class="text-muted">Make &amp; Model</th><td>{{ $application->make_model ?? 'N/A' }}</td></tr>
                                                <tr><th class="text-muted">Year Model</th><td>{{ $application->year_model ?? 'N/A' }}</td></tr>
                                                <tr><th class="text-muted">Engine Number</th><td><code>{{ $application->engine_number ?? 'N/A' }}</code></td></tr>
                                                <tr><th class="text-muted">Chassis Number</th><td><code>{{ $application->chassis_number ?? 'N/A' }}</code></td></tr>
                                                <tr><th class="text-muted">OR / CR Number</th><td>{{ $application->or_number ?? 'N/A' }} / {{ $application->cr_number ?? 'N/A' }}</td></tr>
                                                <tr><th class="text-muted">Insurance Exp.</th><td>{{ $application->insurance_expiration?->format('M d, Y') ?? 'N/A' }}</td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="card border-0 shadow-sm h-100">
                                    <div class="card-header bg-white border-bottom p-3 d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0 fw-bold" style="color: #0b2342;">D. Franchise &amp; MTOP Info</h6>
                                        @if($application->franchise)
                                            <a href="{{ route('franchises.show', $application->franchise->id) }}" class="btn btn-sm btn-outline-primary py-0 px-2">View</a>
                                        @endif
                                    </div>
                                    <div class="card-body p-3">
                                        <table class="table table-sm table-borderless mb-0" style="font-size: 13.5px;">
                                            <tbody>
                                                <tr><th class="text-muted" style="width: 45%;">Franchise Number</th><td><code>{{ $application->franchise_number }}</code></td></tr>
                                                <tr><th class="text-muted">MTOP Number</th><td><code>{{ $application->mtop_number }}</code></td></tr>
                                                <tr><th class="text-muted">Operating Zone</th><td>{{ $application->operating_zone }}</td></tr>
                                                <tr><th class="text-muted">Date Issued</th><td>{{ $application->date_issued?->format('M d, Y') ?? 'N/A' }}</td></tr>
                                                <tr><th class="text-muted">Expiration Date</th><td>{{ $application->expiration_date?->format('M d, Y') ?? 'N/A' }}</td></tr>
                                                <tr><th class="text-muted">Application Type</th><td>{{ ucfirst($application->application_type) }}</td></tr>
                                                <tr><th class="text-muted">Application Status</th><td>{{ ucfirst($application->status) }}</td></tr>
                                                @if($application->previousApplication)
                                                    <tr>
                                                        <th class="text-muted">Previous MTOP</th>
                                                        <td>
                                                            <a href="{{ route('mtop.show', $application->previousApplication->id) }}">
                                                                {{ $application->previousApplication->mtop_number }}
                                                            </a>
                                                        </td>
                                                    </tr>
                                                @endif
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- SECTION E: REQUIRED DOCUMENTS & VERIFICATION --}}
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-bottom p-3">
                                <h6 class="mb-0 fw-bold" style="color: #0b2342;">
                                    <i class="bi bi-folder-check me-1.5"></i> E. Required Documents &amp; Verification
                                </h6>
                            </div>
                            <div class="card-body p-3">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Document Requirement</th>
                                                <th>Uploaded File</th>
                                                <th>Verification Status</th>
                                                <th class="text-end">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach(\App\Models\MtopDocument::TYPES as $docType => $docLabel)
                                                @php $doc = $docsByType->get($docType); @endphp
                                                <tr>
                                                    <td class="fw-semibold">{{ $docLabel }}</td>
                                                    <td>
                                                        @if($doc)
                                                            <div>{{ $doc->original_name }}</div>
                                                            <small class="text-muted">{{ $doc->formatted_size }} &bull; Uploaded {{ $doc->created_at->format('M d, Y') }}</small>
                                                        @else
                                                            <span class="text-muted fst-italic">Not uploaded</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if($doc && $doc->is_verified)
                                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                                <i class="bi bi-check-circle-fill me-1"></i> Verified
                                                            </span>
                                                            <div class="text-muted small" style="font-size: 11px;">
                                                                by {{ $doc->verifiedBy?->name ?? 'Admin' }} ({{ $doc->verified_at?->format('M d, Y') }})
                                                            </div>
                                                        @elseif($doc)
                                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                                                Pending Verification
                                                            </span>
                                                        @else
                                                            <span class="badge bg-light text-muted border">Missing</span>
                                                        @endif
                                                    </td>
                                                    <td class="text-end">
                                                        @if($doc)
                                                            <div class="d-flex justify-content-end gap-1 flex-wrap">
                                                                <button
                                                                    type="button"
                                                                    class="btn btn-sm btn-outline-primary btn-preview-doc"
                                                                    data-url="{{ route('mtop.documents.preview', $doc->id) }}"
                                                                    data-title="{{ $docLabel }} ({{ $doc->original_name }})"
                                                                    data-mime="{{ $doc->mime_type }}"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#docPreviewModal"
                                                                >
                                                                    <i class="bi bi-eye"></i> Preview
                                                                </button>
                                                                <a href="{{ route('mtop.documents.download', $doc->id) }}" class="btn btn-sm btn-outline-secondary">
                                                                    <i class="bi bi-download"></i>
                                                                </a>
                                                                <form method="POST" action="{{ route('mtop.documents.verify', $doc->id) }}" class="d-inline">
                                                                    @csrf
                                                                    @method('PATCH')
                                                                    <input type="hidden" name="is_verified" value="{{ $doc->is_verified ? '0' : '1' }}">
                                                                    <button type="submit" class="btn btn-sm {{ $doc->is_verified ? 'btn-outline-warning' : 'btn-outline-success' }}">
                                                                        <i class="bi {{ $doc->is_verified ? 'bi-x-lg' : 'bi-check-lg' }}"></i>
                                                                        {{ $doc->is_verified ? 'Unverify' : 'Verify' }}
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

    {{-- APPROVE MODAL --}}
    @if($application->status === 'pending')
        <div class="modal fade" id="approveModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('mtop.approve', $application->id) }}" class="modal-content border-0 shadow">
                    @csrf
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title h6 fw-bold mb-0"><i class="bi bi-check-circle-fill me-2"></i>Approve &amp; Register MTOP Permit</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <p class="mb-2">Approve application <strong>{{ $application->application_number }}</strong> and register MTOP Permit <code>{{ $application->mtop_number }}</code> for <strong>{{ $application->operator_name }}</strong>?</p>
                        <div class="mb-0 mt-3">
                            <label for="approve_remarks" class="form-label small fw-bold">Approval Remarks (Optional)</label>
                            <textarea name="review_remarks" id="approve_remarks" rows="2" class="form-control" placeholder="All documents verified and roadworthiness confirmed."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success btn-sm px-4">Confirm Approval</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- REJECT MODAL --}}
        <div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('mtop.reject', $application->id) }}" class="modal-content border-0 shadow">
                    @csrf
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title h6 fw-bold mb-0"><i class="bi bi-x-circle-fill me-2"></i>Reject MTOP Application</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <p class="mb-2">Please provide the reason for rejecting application <strong>{{ $application->application_number }}</strong>:</p>
                        <div class="mb-0 mt-3">
                            <label for="reject_remarks" class="form-label small fw-bold">Rejection Reason <span class="text-danger">*</span></label>
                            <textarea name="review_remarks" id="reject_remarks" rows="3" class="form-control" placeholder="Specify missing or invalid requirements..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger btn-sm px-4">Confirm Rejection</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- DELETE MODAL --}}
    @if($application->status !== 'approved')
        <div class="modal fade" id="deleteAppModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('mtop.destroy', $application->id) }}" class="modal-content border-0 shadow">
                    @csrf
                    @method('DELETE')
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title h6 fw-bold mb-0">Confirm Delete Application</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <p class="mb-0">Are you sure you want to delete application <strong>{{ $application->application_number }}</strong> and its uploaded documents?</p>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger btn-sm px-3">Delete</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- DOCUMENT PREVIEW MODAL --}}
    <div class="modal fade" id="docPreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header text-white" style="background-color: #0b2342;">
                    <h5 class="modal-title h6 fw-bold mb-0" id="docPreviewTitle">Document Preview</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0 bg-light" style="min-height: 70vh;">
                    <iframe id="docPreviewFrame" src="" class="w-100 border-0 d-none" style="height: 75vh;"></iframe>
                    <div id="docPreviewImageWrap" class="text-center p-4 d-none">
                        <img id="docPreviewImage" src="" alt="Document Preview" class="img-fluid rounded shadow-sm" style="max-height: 70vh;">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <a id="docPreviewNewTab" href="#" target="_blank" class="btn btn-outline-primary btn-sm">Open in New Tab</a>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        const sidebar = document.getElementById('sidebar');
        const mainWrapper = document.getElementById('mainWrapper');
        const toggle = document.getElementById('sidebarToggle');

        toggle.addEventListener('click', function () {
            if (window.innerWidth <= 768) {
                sidebar.classList.toggle('mobile-show');
            } else {
                sidebar.classList.toggle('collapsed');
                mainWrapper.classList.toggle('expanded');
            }
        });

        document.querySelectorAll('.btn-preview-doc').forEach(btn => {
            btn.addEventListener('click', function () {
                const url = this.dataset.url;
                const title = this.dataset.title;
                const mime = this.dataset.mime || '';

                document.getElementById('docPreviewTitle').textContent = title;
                document.getElementById('docPreviewNewTab').href = url;

                const frame = document.getElementById('docPreviewFrame');
                const imgWrap = document.getElementById('docPreviewImageWrap');
                const img = document.getElementById('docPreviewImage');

                if (mime.startsWith('image/')) {
                    frame.classList.add('d-none');
                    frame.src = '';
                    imgWrap.classList.remove('d-none');
                    img.src = url;
                } else {
                    imgWrap.classList.add('d-none');
                    img.src = '';
                    frame.classList.remove('d-none');
                    frame.src = url;
                }
            });
        });
    </script>
</x-app-layout>

