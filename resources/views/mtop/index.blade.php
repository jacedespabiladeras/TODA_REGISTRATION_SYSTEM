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
                    <h1 class="page-title mb-0">MTOP Application and Registration</h1>
                    <p class="text-muted small mb-0 d-none d-md-block">Motorized Tricycle Operator's Permit applications, verification, and permit registration</p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted small d-none d-md-block">
                    {{ now()->format('d M Y') }}
                </span>
                <span class="badge bg-primary">
                    Administrator
                </span>
                <x-user-menu />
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

                {{-- SUMMARY STATS CARDS --}}
                <div class="section-group-title mt-0">
                    <i class="bi bi-card-checklist"></i> MTOP Application Overview
                </div>
                <div class="stats-grid mb-4">
                    <div class="stat-card stat-card-total">
                        <div class="stat-card-label">
                            Total Applications
                            <span class="stat-badge stat-badge-total">All</span>
                        </div>
                        <div class="stat-card-value">{{ $stats['total'] }}</div>
                    </div>
                    <div class="stat-card stat-card-expiring">
                        <div class="stat-card-label">
                            Pending Review
                            <span class="stat-badge" style="background-color: #cfe2ff; color: #084298;">Pending</span>
                        </div>
                        <div class="stat-card-value">{{ $stats['pending'] }}</div>
                    </div>
                    <div class="stat-card stat-card-active">
                        <div class="stat-card-label">
                            Approved Permits
                            <span class="stat-badge stat-badge-active">Registered</span>
                        </div>
                        <div class="stat-card-value">{{ $stats['approved'] }}</div>
                    </div>
                    <div class="stat-card stat-card-inactive">
                        <div class="stat-card-label">
                            Expiring (30 Days) / Rejected
                            <span class="stat-badge stat-badge-expiring">{{ $stats['expiring_soon'] }} Exp</span>
                        </div>
                        <div class="stat-card-value">{{ $stats['rejected'] }} <span class="fs-6 fw-normal text-muted">Rejected</span></div>
                    </div>
                </div>

                {{-- SEARCH & FILTER PANEL --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <form method="GET" action="{{ route('mtop.index') }}" class="row g-3">
                            <div class="col-lg-4 col-md-6">
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0 text-muted">
                                        <i class="bi bi-search"></i>
                                    </span>
                                    <input
                                        type="text"
                                        name="search"
                                        class="form-control border-start-0 ps-0"
                                        placeholder="Search operator, driver, plate, franchise #, MTOP #..."
                                        value="{{ request('search') }}"
                                    >
                                </div>
                            </div>
                            <div class="col-lg-2 col-md-3">
                                <select name="status" class="form-select">
                                    <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>All Status</option>
                                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                                </select>
                            </div>
                            <div class="col-lg-2 col-md-3">
                                <select name="application_type" class="form-select">
                                    <option value="all" {{ request('application_type', 'all') === 'all' ? 'selected' : '' }}>All Types</option>
                                    <option value="new" {{ request('application_type') === 'new' ? 'selected' : '' }}>New Application</option>
                                    <option value="renewal" {{ request('application_type') === 'renewal' ? 'selected' : '' }}>Renewal</option>
                                </select>
                            </div>
                            <div class="col-lg-2 col-md-4">
                                <select name="validity" class="form-select">
                                    <option value="all" {{ request('validity', 'all') === 'all' ? 'selected' : '' }}>All Validity</option>
                                    <option value="active" {{ request('validity') === 'active' ? 'selected' : '' }}>Active (&gt; 30d)</option>
                                    <option value="expiring_soon" {{ request('validity') === 'expiring_soon' ? 'selected' : '' }}>Expiring Soon</option>
                                    <option value="expired" {{ request('validity') === 'expired' ? 'selected' : '' }}>Expired</option>
                                </select>
                            </div>
                            <div class="col-lg-2 col-md-8 d-flex gap-2">
                                <button type="submit" class="btn btn-primary px-3" style="background-color: #0b2342; border-color: #0b2342;">
                                    <i class="bi bi-funnel"></i> Filter
                                </button>
                                <a href="{{ route('mtop.index') }}" class="btn btn-outline-secondary px-3">
                                    Reset
                                </a>
                            </div>
                            <div class="col-12 d-flex justify-content-end border-top pt-3">
                                <a href="{{ route('mtop.create') }}" class="btn btn-success px-3 d-flex align-items-center gap-2">
                                    <i class="bi bi-plus-lg"></i> New MTOP Application
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- MTOP APPLICATIONS TABLE --}}
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" style="font-size: 14px;">
                                <thead class="table-light">
                                    <tr style="border-bottom: 2px solid #dee2e6;">
                                        <th class="ps-4 py-3 text-uppercase text-muted" style="font-size: 11px; font-weight: 700; letter-spacing: 0.5px;">MTOP Number</th>
                                        <th class="py-3 text-uppercase text-muted" style="font-size: 11px; font-weight: 700; letter-spacing: 0.5px;">Operator Name</th>
                                        <th class="py-3 text-uppercase text-muted" style="font-size: 11px; font-weight: 700; letter-spacing: 0.5px;">Driver Name</th>
                                        <th class="py-3 text-uppercase text-muted" style="font-size: 11px; font-weight: 700; letter-spacing: 0.5px;">Plate No.</th>
                                        <th class="py-3 text-uppercase text-muted" style="font-size: 11px; font-weight: 700; letter-spacing: 0.5px;">Franchise No.</th>
                                        <th class="py-3 text-uppercase text-muted" style="font-size: 11px; font-weight: 700; letter-spacing: 0.5px;">Expiration Date</th>
                                        <th class="py-3 text-uppercase text-muted" style="font-size: 11px; font-weight: 700; letter-spacing: 0.5px;">Type</th>
                                        <th class="py-3 text-uppercase text-muted" style="font-size: 11px; font-weight: 700; letter-spacing: 0.5px;">Status</th>
                                        <th class="py-3 text-uppercase text-muted text-end pe-4" style="font-size: 11px; font-weight: 700; letter-spacing: 0.5px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($applications as $app)
                                        @php
                                            $validityStatus = $app->validity_status;
                                            $badgeStyle = \App\Models\MtopApplication::badgeStyleForStatus($validityStatus);
                                            $remainingDays = $app->remaining_days;
                                        @endphp
                                        <tr style="border-bottom: 1px solid #e9ecef;">
                                            <td class="ps-4">
                                                <div class="fw-bold text-dark"><code>{{ $app->mtop_number }}</code></div>
                                                <small class="text-muted">{{ $app->application_number }}</small>
                                            </td>
                                            <td>
                                                <div class="fw-semibold text-dark">{{ $app->operator_name }}</div>
                                                <small class="text-muted">{{ $app->toda_association ?? 'No TODA' }}</small>
                                            </td>
                                            <td>
                                                <div>{{ $app->driver_name }}</div>
                                                @if($app->is_operator_driver)
                                                    <span class="badge bg-light text-secondary border" style="font-size: 10px;">Operator-Driver</span>
                                                @endif
                                            </td>
                                            <td><code>{{ $app->plate_number }}</code></td>
                                            <td><code>{{ $app->franchise_number }}</code></td>
                                            <td>
                                                <div class="fw-semibold">{{ $app->expiration_date ? $app->expiration_date->format('M d, Y') : 'N/A' }}</div>
                                                @if($app->status === 'approved' && $remainingDays !== null)
                                                    <small class="{{ $remainingDays < 0 ? 'text-danger fw-bold' : ($remainingDays <= 30 ? 'text-warning fw-bold' : 'text-muted') }}">
                                                        @if($remainingDays < 0)
                                                            Expired {{ abs($remainingDays) }}d ago
                                                        @elseif($remainingDays === 0)
                                                            Expires today
                                                        @else
                                                            {{ $remainingDays }}d remaining
                                                        @endif
                                                    </small>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge px-2 py-1 text-uppercase {{ $app->application_type === 'renewal' ? 'bg-info-subtle text-info-emphasis border border-info-subtle' : 'bg-light text-dark border' }}" style="font-size: 11px;">
                                                    {{ ucfirst($app->application_type) }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge px-2.5 py-1.5 text-uppercase" style="font-size: 11px; font-weight: 600; border-radius: 6px; {{ $badgeStyle }}">
                                                    {{ $validityStatus }}
                                                </span>
                                                @if($app->status === 'approved' && $validityStatus !== 'Active')
                                                    <div class="text-muted mt-1" style="font-size: 10px;">Application: Approved</div>
                                                @endif
                                            </td>
                                            <td class="text-end pe-4">
                                                <div class="d-flex justify-content-end gap-1.5 flex-wrap">
                                                    <a href="{{ route('mtop.show', $app->id) }}" class="btn btn-sm btn-outline-primary" title="View & Review">
                                                        <i class="bi bi-eye"></i> View
                                                    </a>
                                                    <a href="{{ route('mtop.edit', $app->id) }}" class="btn btn-sm btn-outline-secondary" title="Edit Application">
                                                        <i class="bi bi-pencil"></i> Edit
                                                    </a>
                                                    <a href="{{ route('mtop.print', $app->id) }}" target="_blank" class="btn btn-sm btn-outline-dark" title="Print A4 Form">
                                                        <i class="bi bi-printer"></i> Print
                                                    </a>
                                                    @if($app->status === 'approved')
                                                        <a href="{{ route('mtop.create', ['renewal_from' => $app->id]) }}" class="btn btn-sm btn-outline-success" title="Create Renewal">
                                                            <i class="bi bi-arrow-repeat"></i> Renew
                                                        </a>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="9" class="text-center py-5 text-muted">
                                                <i class="bi bi-card-checklist display-6 d-block mb-3 text-muted" style="opacity: 0.3;"></i>
                                                No MTOP applications found matching your criteria.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- PAGINATION --}}
                <div class="mt-4">
                    {{ $applications->links() }}
                </div>

            </div>
        </main>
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
    </script>
</x-app-layout>

