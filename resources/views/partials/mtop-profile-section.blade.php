@php
    $summary = $entity->mtop_summary;
    $status = $summary['status'];
    $badgeStyle = $summary['badge_style'];
    $remainingDays = $summary['remaining_days'];
    $pendingRenewal = $summary['pending_renewal'];
    $history = $summary['history'];
    $isAdmin = auth()->user()->role?->name === 'admin';
@endphp

<div class="col-12 mt-4">
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom p-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="card-title text-primary mb-0" style="font-weight: 600; color: #0b2342 !important;">
                    <i class="bi bi-card-checklist me-2"></i>MTOP Information
                </h5>
                <p class="text-muted small mb-0 mt-1">Synchronized Motorized Tricycle Operator's Permit validity and historical records.</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge px-3 py-2 text-uppercase" style="font-size: 12px; font-weight: 600; border-radius: 20px; {{ $badgeStyle }}">
                    {{ $status }}
                </span>
                @if($isAdmin && $summary['application'])
                    <a href="{{ route('mtop.show', $summary['application']->id) }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-box-arrow-up-right me-1"></i> Open in MTOP Module
                    </a>
                @elseif($isAdmin)
                    <a href="{{ route('mtop.create') }}" class="btn btn-sm btn-success">
                        <i class="bi bi-plus-lg me-1"></i> New MTOP Application
                    </a>
                @endif
            </div>
        </div>

        <div class="card-body p-4">
            @if($pendingRenewal)
                <div class="alert alert-info mb-4 py-2.5 px-3" style="border-left: 4px solid #0b2342;">
                    <i class="bi bi-info-circle-fill me-2"></i>
                    A renewal application (<strong>{{ $pendingRenewal->application_number }}</strong>) is currently <strong>Pending</strong> review. The existing valid MTOP remains displayed until the renewal is approved or the current permit expires.
                </div>
            @endif

            <div class="row g-3 mb-4">
                <div class="col-md-3 col-sm-6">
                    <div class="p-3 rounded border bg-light h-100">
                        <div class="text-muted small text-uppercase fw-bold" style="font-size: 11px;">MTOP Number</div>
                        <div class="mt-1 fw-bold fs-6 text-dark">
                            @if($summary['mtop_number'])
                                <code>{{ $summary['mtop_number'] }}</code>
                            @else
                                <span class="text-muted">None</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-md-3 col-sm-6">
                    <div class="p-3 rounded border bg-light h-100">
                        <div class="text-muted small text-uppercase fw-bold" style="font-size: 11px;">Validity Status</div>
                        <div class="mt-1">
                            <span class="badge px-2.5 py-1.5 text-uppercase" style="font-size: 11px; font-weight: 600; border-radius: 6px; {{ $badgeStyle }}">
                                {{ $status }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="col-md-3 col-sm-6">
                    <div class="p-3 rounded border bg-light h-100">
                        <div class="text-muted small text-uppercase fw-bold" style="font-size: 11px;">Date Issued</div>
                        <div class="mt-1 fw-semibold text-dark">
                            {{ $summary['date_issued'] ? $summary['date_issued']->format('F d, Y') : 'N/A' }}
                        </div>
                    </div>
                </div>

                <div class="col-md-3 col-sm-6">
                    <div class="p-3 rounded border bg-light h-100">
                        <div class="text-muted small text-uppercase fw-bold" style="font-size: 11px;">Expiration Date</div>
                        <div class="mt-1 fw-semibold text-dark">
                            {{ $summary['expiration_date'] ? $summary['expiration_date']->format('F d, Y') : 'N/A' }}
                        </div>
                    </div>
                </div>

                <div class="col-md-4 col-sm-6">
                    <div class="p-3 rounded border bg-light h-100">
                        <div class="text-muted small text-uppercase fw-bold" style="font-size: 11px;">Remaining Days</div>
                        <div class="mt-1 fw-bold">
                            @if($status === 'No MTOP' || $status === 'Rejected' || $remainingDays === null)
                                <span class="text-muted">N/A</span>
                            @elseif($status === 'Pending')
                                <span class="text-primary">Awaiting Approval</span>
                            @elseif($remainingDays < 0)
                                <span class="text-danger">Expired ({{ abs($remainingDays) }} {{ abs($remainingDays) === 1 ? 'day' : 'days' }} ago)</span>
                            @elseif($remainingDays === 0)
                                <span class="text-warning">Expires Today (0 days)</span>
                            @else
                                <span class="{{ $remainingDays <= 30 ? 'text-warning' : 'text-success' }}">
                                    {{ $remainingDays }} {{ $remainingDays === 1 ? 'day' : 'days' }} remaining
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-md-4 col-sm-6">
                    <div class="p-3 rounded border bg-light h-100">
                        <div class="text-muted small text-uppercase fw-bold" style="font-size: 11px;">Franchise Number</div>
                        <div class="mt-1 fw-semibold text-dark">
                            @if($summary['franchise_number'])
                                <code>{{ $summary['franchise_number'] }}</code>
                            @else
                                <span class="text-muted">N/A</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-md-4 col-sm-12">
                    <div class="p-3 rounded border bg-light h-100">
                        <div class="text-muted small text-uppercase fw-bold" style="font-size: 11px;">Operating Zone</div>
                        <div class="mt-1 fw-semibold text-dark">
                            {{ $summary['operating_zone'] ?? 'N/A' }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- HISTORICAL MTOP RECORDS --}}
            <h6 class="text-uppercase text-muted mb-3" style="font-size: 11px; font-weight: 700; letter-spacing: 0.5px;">
                Historical MTOP Records
            </h6>

            @if($history->isEmpty())
                <div class="text-center py-4 text-muted bg-light rounded border">
                    No MTOP application or permit history recorded yet.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 13.5px;">
                        <thead class="table-light">
                            <tr>
                                <th class="py-2.5 text-uppercase text-muted" style="font-size: 11px;">Application Ref</th>
                                <th class="py-2.5 text-uppercase text-muted" style="font-size: 11px;">MTOP No.</th>
                                <th class="py-2.5 text-uppercase text-muted" style="font-size: 11px;">Type</th>
                                <th class="py-2.5 text-uppercase text-muted" style="font-size: 11px;">Franchise No.</th>
                                <th class="py-2.5 text-uppercase text-muted" style="font-size: 11px;">Operating Zone</th>
                                <th class="py-2.5 text-uppercase text-muted" style="font-size: 11px;">Date Issued</th>
                                <th class="py-2.5 text-uppercase text-muted" style="font-size: 11px;">Expiration Date</th>
                                <th class="py-2.5 text-uppercase text-muted" style="font-size: 11px;">Status</th>
                                @if($isAdmin)
                                    <th class="py-2.5 text-uppercase text-muted text-end" style="font-size: 11px;">Action</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($history as $record)
                                @php
                                    $recStatus = $record->validity_status;
                                    $recBadge = \App\Models\MtopApplication::badgeStyleForStatus($recStatus);
                                @endphp
                                <tr>
                                    <td><code>{{ $record->application_number }}</code></td>
                                    <td><strong><code>{{ $record->mtop_number }}</code></strong></td>
                                    <td>{{ ucfirst($record->application_type) }}</td>
                                    <td><code>{{ $record->franchise?->franchise_number ?? $record->franchise_number }}</code></td>
                                    <td>{{ $record->operating_zone }}</td>
                                    <td>{{ $record->date_issued?->format('M d, Y') ?? 'N/A' }}</td>
                                    <td>{{ $record->expiration_date?->format('M d, Y') ?? 'N/A' }}</td>
                                    <td>
                                        <span class="badge px-2 py-1 text-uppercase" style="font-size: 10px; font-weight: 600; {{ $recBadge }}">
                                            {{ $recStatus }}
                                        </span>
                                    </td>
                                    @if($isAdmin)
                                        <td class="text-end">
                                            <a href="{{ route('mtop.show', $record->id) }}" class="btn btn-sm btn-outline-primary py-0 px-2">View</a>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

