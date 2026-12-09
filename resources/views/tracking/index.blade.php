<x-app-layout>

    <x-sidebar />

    <div id="mainWrapper" class="main-wrapper">

        {{-- TOPBAR --}}
        <header class="topbar">
            <div class="d-flex align-items-center gap-3">
                <button id="sidebarToggle" class="sidebar-toggle" type="button">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="page-title">
                    Tracking &amp; Expiration Alerts
                </h1>
            </div>

            <div class="d-flex align-items-center gap-3">
                <span class="text-muted small d-none d-md-block">
                    {{ now()->format('d M Y') }}
                </span>
                <span class="badge bg-primary">
                    {{ $isAdmin ? 'Administrator' : 'Staff' }}
                </span>
                <x-user-menu />
            </div>
        </header>

        {{-- MAIN CONTENT --}}
        <main class="content">
            <div class="container-fluid">

                {{-- FLASH MESSAGES --}}
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert" style="border-left: 4px solid #10b981; border-radius: 12px;">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert" style="border-left: 4px solid #ef4444; border-radius: 12px;">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                {{-- 1. HEADER BANNER --}}
                <div class="dash-welcome-banner mb-4">
                    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                        <div>
                            <h2 class="dash-welcome-title">
                                <i class="bi bi-bell-fill text-warning me-2"></i>Tracking &amp; Compliance Alerts
                            </h2>
                            <p class="dash-welcome-sub">
                                @if($isAdmin)
                                    Monitor expired &amp; expiring franchises, driver licenses, vehicle registrations, insurance, MTOP permits, and overdue tasks.
                                @else
                                    Track expired &amp; expiring records for follow-up outreach, franchise renewals, and your upcoming task deadlines.
                                @endif
                            </p>
                        </div>

                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <a href="{{ route('renewals.index') }}" class="dash-btn-primary">
                                <i class="bi bi-arrow-repeat"></i>
                                <span>Renewal Hub</span>
                            </a>
                            <a href="{{ route('reports.index', ['status' => 'expiring']) }}" class="btn btn-outline-secondary btn-sm" style="border-radius: 8px; font-weight: 600; padding: 8px 14px;">
                                <i class="bi bi-file-earmark-bar-graph me-1"></i> Expiring Report
                            </a>
                            @if($isAdmin)
                                <a href="{{ route('mtop.index', ['status' => 'pending']) }}" class="btn btn-outline-primary btn-sm" style="border-radius: 8px; font-weight: 600; padding: 8px 14px;">
                                    <i class="bi bi-card-checklist me-1"></i> Pending MTOP ({{ $pendingMtopCount }})
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- 2. URGENCY SUMMARY KPI CARDS --}}
                <div class="dash-kpi-grid mb-4">
                    <a href="{{ route('tracking.index', array_merge(request()->except('page'), ['urgency' => 'expired'])) }}" class="dash-kpi-card tracking-kpi-card {{ $filters['urgency'] === 'expired' ? 'tracking-kpi-active-danger' : '' }}">
                        <div class="dash-kpi-icon-box tracking-icon-danger">
                            <i class="bi bi-exclamation-octagon-fill"></i>
                        </div>
                        <div class="dash-kpi-info">
                            <div class="dash-kpi-label">Expired / Overdue</div>
                            <div class="dash-kpi-val">{{ number_format($summary['expired']) }}</div>
                            <div class="dash-kpi-meta">
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Immediate Action</span>
                            </div>
                        </div>
                    </a>

                    <a href="{{ route('tracking.index', array_merge(request()->except('page'), ['urgency' => 'urgent'])) }}" class="dash-kpi-card tracking-kpi-card {{ $filters['urgency'] === 'urgent' ? 'tracking-kpi-active-urgent' : '' }}">
                        <div class="dash-kpi-icon-box tracking-icon-urgent">
                            <i class="bi bi-alarm-fill"></i>
                        </div>
                        <div class="dash-kpi-info">
                            <div class="dash-kpi-label">Urgent (0–7 Days)</div>
                            <div class="dash-kpi-val">{{ number_format($summary['urgent']) }}</div>
                            <div class="dash-kpi-meta">
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Expiring This Week</span>
                            </div>
                        </div>
                    </a>

                    <a href="{{ route('tracking.index', array_merge(request()->except('page'), ['urgency' => 'warning'])) }}" class="dash-kpi-card tracking-kpi-card {{ $filters['urgency'] === 'warning' ? 'tracking-kpi-active-warning' : '' }}">
                        <div class="dash-kpi-icon-box tracking-icon-warning">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                        </div>
                        <div class="dash-kpi-info">
                            <div class="dash-kpi-label">Warning (8–30 Days)</div>
                            <div class="dash-kpi-val">{{ number_format($summary['warning']) }}</div>
                            <div class="dash-kpi-meta">
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Renewal Window</span>
                            </div>
                        </div>
                    </a>

                    <a href="{{ route('tracking.index', array_merge(request()->except('page'), ['urgency' => 'upcoming'])) }}" class="dash-kpi-card tracking-kpi-card {{ $filters['urgency'] === 'upcoming' ? 'tracking-kpi-active-info' : '' }}">
                        <div class="dash-kpi-icon-box dash-kpi-icon-blue">
                            <i class="bi bi-calendar-range"></i>
                        </div>
                        <div class="dash-kpi-info">
                            <div class="dash-kpi-label">Early Notice (31–60d)</div>
                            <div class="dash-kpi-val">{{ number_format($summary['upcoming']) }}</div>
                            <div class="dash-kpi-meta">
                                <span class="badge bg-info-subtle text-info border border-info-subtle">Advance Outreach</span>
                            </div>
                        </div>
                    </a>
                </div>

                {{-- 3. ROLE-SPECIFIC OPERATIONAL QUEUES --}}
                @if($isAdmin)
                    <div class="row g-4 mb-4">
                        {{-- Admin: Pending MTOP Applications & Document Verification --}}
                        <div class="col-lg-6">
                            <div class="dash-card h-100 mb-0">
                                <div class="dash-card-header">
                                    <div>
                                        <h3 class="dash-card-title">
                                            <i class="bi bi-card-checklist text-primary"></i> MTOP Approval Queue
                                        </h3>
                                        <div class="dash-card-sub">
                                            {{ $pendingMtopCount }} pending application(s) &bull; {{ $unverifiedDocsCount }} unverified document(s)
                                        </div>
                                    </div>
                                    <a href="{{ route('mtop.index', ['status' => 'pending']) }}" class="btn btn-sm btn-link text-decoration-none p-0" style="font-size: 12px; font-weight: 600;">
                                        Open MTOP →
                                    </a>
                                </div>
                                <div class="dash-card-body">
                                    @if($pendingMtopApps->isEmpty())
                                        <div class="text-center py-4">
                                            <i class="bi bi-check-circle-fill text-success" style="font-size: 28px;"></i>
                                            <p class="text-muted small mt-2 mb-0">No pending MTOP applications awaiting review.</p>
                                        </div>
                                    @else
                                        <div class="d-flex flex-column gap-2">
                                            @foreach($pendingMtopApps as $app)
                                                @php
                                                    $unverified = $app->documents->where('is_verified', false)->count();
                                                @endphp
                                                <div class="dash-todo-item">
                                                    <div class="flex-grow-1 min-w-0">
                                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                                            <strong style="font-size: 13px;">{{ $app->application_number }}</strong>
                                                            <span class="badge bg-primary-subtle text-primary" style="font-size: 10.5px;">{{ ucfirst($app->application_type) }}</span>
                                                            @if($unverified > 0)
                                                                <span class="badge bg-warning-subtle text-warning" style="font-size: 10.5px;">{{ $unverified }} unverified doc(s)</span>
                                                            @endif
                                                        </div>
                                                        <div class="small text-muted mt-1">
                                                            {{ $app->operator_name }}
                                                            @if($app->plate_number) &bull; Plate: {{ $app->plate_number }} @endif
                                                            @if($app->toda_association) &bull; {{ $app->toda_association }} @endif
                                                        </div>
                                                    </div>
                                                    <a href="{{ route('mtop.show', $app->id) }}" class="btn btn-sm btn-outline-primary flex-shrink-0" style="border-radius: 8px; font-size: 11.5px; font-weight: 600;">
                                                        Review
                                                    </a>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Admin: Overdue Staff Tasks --}}
                        <div class="col-lg-6">
                            <div class="dash-card h-100 mb-0">
                                <div class="dash-card-header">
                                    <div>
                                        <h3 class="dash-card-title">
                                            <i class="bi bi-clock-history text-danger"></i> Overdue Staff Tasks
                                        </h3>
                                        <div class="dash-card-sub">Pending To-Do assignments past their deadline</div>
                                    </div>
                                    <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-link text-decoration-none p-0" style="font-size: 12px; font-weight: 600;">
                                        Manage Tasks →
                                    </a>
                                </div>
                                <div class="dash-card-body">
                                    @if($overdueTodos->isEmpty())
                                        <div class="text-center py-4">
                                            <i class="bi bi-check-all text-success" style="font-size: 28px;"></i>
                                            <p class="text-muted small mt-2 mb-0">No overdue staff tasks right now.</p>
                                        </div>
                                    @else
                                        <div class="d-flex flex-column gap-2">
                                            @foreach($overdueTodos as $todo)
                                                @php
                                                    $overdueDays = (int) \Carbon\Carbon::parse($todo->deadline)->startOfDay()->diffInDays(now()->startOfDay());
                                                @endphp
                                                <div class="dash-todo-item">
                                                    <div class="flex-grow-1 min-w-0">
                                                        <div class="dash-todo-title">{{ $todo->title }}</div>
                                                        <div class="dash-todo-meta-row mt-1">
                                                            <span class="dash-todo-chip dash-todo-chip-staff">
                                                                <i class="bi bi-person-fill"></i>
                                                                {{ $todo->assignedUser?->name ?? 'Unassigned' }}
                                                            </span>
                                                            <span class="badge bg-danger-subtle text-danger" style="font-size: 11px;">
                                                                <i class="bi bi-exclamation-circle me-1"></i>{{ $overdueDays }}d overdue (Due {{ $todo->deadline->format('M d, Y') }})
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @elseif($myDueTodos->isNotEmpty())
                    {{-- Staff: Overdue & Due-Soon Tasks Alert Banner --}}
                    <div class="dash-card mb-4">
                        <div class="dash-card-header">
                            <div>
                                <h3 class="dash-card-title">
                                    <i class="bi bi-clipboard2-pulse text-danger"></i> My Overdue &amp; Due-Soon Tasks
                                </h3>
                                <div class="dash-card-sub">Assigned tasks overdue or due within the next 3 days</div>
                            </div>
                            <a href="{{ route('staff.dashboard') }}" class="btn btn-sm btn-link text-decoration-none p-0" style="font-size: 12px; font-weight: 600;">
                                View All Tasks →
                            </a>
                        </div>
                        <div class="dash-card-body">
                            <div class="d-flex flex-column gap-2">
                                @foreach($myDueTodos as $todo)
                                    @php
                                        $daysDiff = (int) now()->startOfDay()->diffInDays($todo->deadline->startOfDay(), false);
                                    @endphp
                                    <div class="dash-todo-item">
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="dash-todo-title">{{ $todo->title }}</div>
                                            @if($todo->description)
                                                <div class="dash-todo-desc">{{ $todo->description }}</div>
                                            @endif
                                            <div class="dash-todo-meta-row">
                                                @if($daysDiff < 0)
                                                    <span class="badge bg-danger-subtle text-danger" style="font-size: 11px;">
                                                        {{ abs($daysDiff) }}d overdue (Due {{ $todo->deadline->format('M d, Y') }})
                                                    </span>
                                                @elseif($daysDiff === 0)
                                                    <span class="badge bg-warning-subtle text-warning" style="font-size: 11px;">
                                                        Due Today ({{ $todo->deadline->format('M d, Y') }})
                                                    </span>
                                                @else
                                                    <span class="dash-todo-chip dash-todo-chip-pending">
                                                        Due in {{ $daysDiff }}d ({{ $todo->deadline->format('M d, Y') }})
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                        <form method="POST" action="{{ route('todos.toggle', $todo->id) }}" class="m-0 flex-shrink-0">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="dash-btn-complete">
                                                <i class="bi bi-check-lg"></i> Mark Completed
                                            </button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                {{-- 4. UNIFIED EXPIRATION & COMPLIANCE ALERTS TABLE --}}
                <div class="dash-card mb-0">
                    <div class="dash-card-header flex-column align-items-stretch gap-3">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                            <div>
                                <h3 class="dash-card-title">
                                    <i class="bi bi-list-check text-primary"></i> Expiration &amp; Alert Queue
                                </h3>
                                <div class="dash-card-sub">
                                    Showing {{ $alerts->total() }} alert(s) sorted by urgency (expired first, up to 60 days ahead)
                                </div>
                            </div>

                            @if($filters['category'] !== 'all' || $filters['urgency'] !== 'all' || $filters['toda'] !== 'all' || $filters['search'] !== '')
                                <a href="{{ route('tracking.index') }}" class="btn btn-sm btn-outline-secondary align-self-start align-self-md-center" style="border-radius: 8px; font-size: 12px; font-weight: 600;">
                                    <i class="bi bi-x-circle me-1"></i> Reset Filters
                                </a>
                            @endif
                        </div>

                        {{-- Category Quick Pills --}}
                        <div class="d-flex flex-wrap gap-2">
                            @php
                                $categoryTabs = [
                                    'all' => ['label' => 'All Alerts', 'count' => $summary['total']],
                                    'franchise' => ['label' => 'Franchises', 'count' => $summary['categories']['franchise']],
                                    'driver_license' => ['label' => 'Driver Licenses', 'count' => $summary['categories']['driver_license']],
                                    'vehicle_registration' => ['label' => 'Vehicle Reg.', 'count' => $summary['categories']['vehicle_registration']],
                                    'vehicle_insurance' => ['label' => 'Insurance', 'count' => $summary['categories']['vehicle_insurance']],
                                ];
                                if ($isAdmin) {
                                    $categoryTabs['mtop_permit'] = ['label' => 'MTOP Permits', 'count' => $summary['categories']['mtop_permit']];
                                }
                            @endphp

                            @foreach($categoryTabs as $catKey => $catMeta)
                                <a
                                    href="{{ route('tracking.index', array_merge(request()->except('page'), ['category' => $catKey])) }}"
                                    class="tracking-pill {{ $filters['category'] === $catKey ? 'active' : '' }}"
                                >
                                    <span>{{ $catMeta['label'] }}</span>
                                    <span class="tracking-pill-count">{{ $catMeta['count'] }}</span>
                                </a>
                            @endforeach
                        </div>

                        {{-- Filter & Search Form --}}
                        <form method="GET" action="{{ route('tracking.index') }}" class="row g-2 align-items-end">
                            <input type="hidden" name="category" value="{{ $filters['category'] }}">

                            <div class="col-12 col-md-3">
                                <label class="form-label small text-muted mb-1" style="font-size: 11px; font-weight: 700;">URGENCY WINDOW</label>
                                <select name="urgency" class="form-select form-select-sm" style="border-radius: 8px;">
                                    <option value="all" {{ $filters['urgency'] === 'all' ? 'selected' : '' }}>All Alerts (Expired + 60d)</option>
                                    <option value="expired" {{ $filters['urgency'] === 'expired' ? 'selected' : '' }}>Expired / Overdue Only</option>
                                    <option value="urgent" {{ $filters['urgency'] === 'urgent' ? 'selected' : '' }}>Urgent (0–7 Days)</option>
                                    <option value="warning" {{ $filters['urgency'] === 'warning' ? 'selected' : '' }}>Warning (8–30 Days)</option>
                                    <option value="within_30" {{ $filters['urgency'] === 'within_30' ? 'selected' : '' }}>Expired + Within 30 Days</option>
                                    <option value="upcoming" {{ $filters['urgency'] === 'upcoming' ? 'selected' : '' }}>Early Notice (31–60 Days)</option>
                                </select>
                            </div>

                            <div class="col-12 col-md-3">
                                <label class="form-label small text-muted mb-1" style="font-size: 11px; font-weight: 700;">TODA ASSOCIATION</label>
                                <select name="toda" class="form-select form-select-sm" style="border-radius: 8px;">
                                    <option value="all" {{ $filters['toda'] === 'all' ? 'selected' : '' }}>All TODA Associations</option>
                                    @foreach($todaAssociations as $toda)
                                        <option value="{{ $toda }}" {{ $filters['toda'] === $toda ? 'selected' : '' }}>{{ $toda }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 col-md-4">
                                <label class="form-label small text-muted mb-1" style="font-size: 11px; font-weight: 700;">SEARCH RECORD</label>
                                <input
                                    type="text"
                                    name="search"
                                    class="form-control form-control-sm"
                                    value="{{ $filters['search'] }}"
                                    placeholder="Franchise #, Plate #, License #, or Name..."
                                    style="border-radius: 8px;"
                                >
                            </div>

                            <div class="col-12 col-md-2 d-flex gap-2">
                                <button type="submit" class="dash-btn-primary w-100 justify-content-center" style="padding: 6px 12px; font-size: 12.5px;">
                                    <i class="bi bi-funnel"></i> Apply
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="dash-card-body p-0">
                        @if($alerts->isEmpty())
                            <div class="text-center py-5 px-3">
                                <div class="mb-2" style="font-size: 40px; color: #10b981;">
                                    <i class="bi bi-shield-check"></i>
                                </div>
                                <h5 style="font-size: 16px; font-weight: 700;">No Matching Alerts Found</h5>
                                <p class="text-muted small mb-0">
                                    There are no expired or expiring records matching your current filters.
                                </p>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="dash-table">
                                    <thead>
                                        <tr>
                                            <th>Urgency</th>
                                            <th>Category</th>
                                            <th>ID / Plate / License</th>
                                            <th>Owner / Driver &amp; TODA</th>
                                            <th>Contact</th>
                                            <th>Expiration Date</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($alerts as $alert)
                                            <tr>
                                                <td>
                                                    <span class="tracking-alert-badge {{ $alert['badge_class'] }}">
                                                        {{ $alert['urgency_label'] }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="d-inline-flex align-items-center gap-1 fw-semibold" style="font-size: 12.5px;">
                                                        <i class="bi {{ $alert['category_icon'] }} text-primary"></i>
                                                        {{ $alert['category_label'] }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="fw-bold">{{ $alert['identifier'] }}</div>
                                                    @if($alert['subtext'])
                                                        <small class="text-muted">{{ $alert['subtext'] }}</small>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="fw-semibold">{{ $alert['person_name'] }}</div>
                                                    @if($alert['toda'])
                                                        <small class="text-muted">{{ $alert['toda'] }}</small>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($alert['contact_number'])
                                                        <a href="tel:{{ $alert['contact_number'] }}" class="text-decoration-none fw-semibold" style="font-size: 12.5px;">
                                                            <i class="bi bi-telephone me-1"></i>{{ $alert['contact_number'] }}
                                                        </a>
                                                    @else
                                                        <span class="text-muted small">Not recorded</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="fw-semibold">{{ $alert['expiration_date'] }}</span>
                                                </td>
                                                <td class="text-end">
                                                    <div class="d-inline-flex align-items-center gap-1 flex-wrap justify-content-end">
                                                        <a href="{{ $alert['action_url'] }}" class="btn btn-sm btn-primary" style="border-radius: 7px; font-size: 11.5px; font-weight: 600;">
                                                            <i class="bi {{ $alert['action_icon'] }} me-1"></i>{{ $alert['action_label'] }}
                                                        </a>
                                                        <a href="{{ $alert['view_url'] }}" class="btn btn-sm btn-outline-secondary" style="border-radius: 7px; font-size: 11.5px; font-weight: 600;" title="View Record">
                                                            View
                                                        </a>
                                                        @if($isAdmin)
                                                            <button
                                                                type="button"
                                                                class="btn btn-sm btn-outline-primary assign-task-btn"
                                                                style="border-radius: 7px; font-size: 11.5px; font-weight: 600;"
                                                                title="Assign Follow-Up Task to Staff"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#assignFollowupModal"
                                                                data-title="Follow up {{ $alert['category_label'] }}: {{ $alert['identifier'] }} ({{ $alert['person_name'] }})"
                                                                data-description="Expiration Date: {{ $alert['expiration_date'] }} ({{ $alert['urgency_label'] }}).{{ $alert['toda'] ? ' TODA: ' . $alert['toda'] . '.' : '' }}{{ $alert['contact_number'] ? ' Contact: ' . $alert['contact_number'] . '.' : '' }}"
                                                            >
                                                                <i class="bi bi-person-plus"></i>
                                                            </button>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            @if($alerts->hasPages())
                                <div class="p-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <small class="text-muted">
                                        Showing {{ $alerts->firstItem() }}–{{ $alerts->lastItem() }} of {{ $alerts->total() }} alerts
                                    </small>
                                    <div>
                                        {{ $alerts->links() }}
                                    </div>
                                </div>
                            @endif
                        @endif
                    </div>
                </div>

            </div>
        </main>
    </div>

    {{-- ADMIN ONLY: ASSIGN FOLLOW-UP TASK MODAL --}}
    @if($isAdmin)
        <div class="modal fade" id="assignFollowupModal" tabindex="-1" aria-labelledby="assignFollowupModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="border-radius: 16px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
                    <form method="POST" action="{{ route('todos.store') }}">
                        @csrf
                        <div class="modal-header" style="border-bottom: 1px solid #f1f5f9; padding: 20px 24px;">
                            <h5 class="modal-title" id="assignFollowupModalLabel" style="font-size: 16px; font-weight: 700;">
                                <i class="bi bi-person-plus text-primary me-2"></i> Assign Follow-Up Task
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body" style="padding: 24px;">
                            <div class="mb-3">
                                <label class="form-label small text-muted text-uppercase fw-bold">Task Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" id="followupTaskTitle" class="form-control" required style="border-radius: 8px;">
                            </div>

                            <div class="mb-3">
                                <label class="form-label small text-muted text-uppercase fw-bold">Details</label>
                                <textarea name="description" id="followupTaskDesc" class="form-control" rows="3" style="border-radius: 8px;"></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small text-muted text-uppercase fw-bold">Assign To Staff</label>
                                <select name="assigned_to" class="form-select" style="border-radius: 8px;">
                                    <option value="">-- Select Staff --</option>
                                    @foreach($staffMembers as $staff)
                                        <option value="{{ $staff->id }}">{{ $staff->name }} ({{ $staff->email }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-1">
                                <label class="form-label small text-muted text-uppercase fw-bold">Deadline</label>
                                <input type="date" name="deadline" class="form-control" value="{{ now()->addDays(2)->toDateString() }}" style="border-radius: 8px;">
                            </div>
                        </div>
                        <div class="modal-footer" style="border-top: 1px solid #f1f5f9; padding: 16px 24px;">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                            <button type="submit" class="dash-btn-primary">Assign Task</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <style>
        .tracking-kpi-card {
            text-decoration: none;
            color: inherit;
        }
        .tracking-kpi-active-danger { border-color: #dc2626 !important; box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.15) !important; }
        .tracking-kpi-active-urgent { border-color: #ea580c !important; box-shadow: 0 0 0 2px rgba(234, 88, 12, 0.15) !important; }
        .tracking-kpi-active-warning { border-color: #d97706 !important; box-shadow: 0 0 0 2px rgba(217, 119, 6, 0.15) !important; }
        .tracking-kpi-active-info { border-color: #0284c7 !important; box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.15) !important; }

        .tracking-icon-danger { background: #fee2e2; color: #dc2626; }
        .tracking-icon-urgent { background: #ffedd5; color: #ea580c; }
        .tracking-icon-warning { background: #fef3c7; color: #b45309; }

        .tracking-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #e2e8f0;
            transition: all 0.15s ease;
        }
        .tracking-pill:hover {
            background: #e2e8f0;
            color: #0b2342;
            text-decoration: none;
        }
        .tracking-pill.active {
            background: #0b2342;
            color: #ffffff;
            border-color: #0b2342;
        }
        .tracking-pill-count {
            background: rgba(15, 23, 42, 0.1);
            padding: 1px 7px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
        }
        .tracking-pill.active .tracking-pill-count {
            background: rgba(255, 255, 255, 0.22);
            color: #ffffff;
        }

        .tracking-alert-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            white-space: nowrap;
        }
        .alert-badge-expired { background: #fee2e2; color: #991b1b; }
        .alert-badge-urgent { background: #ffedd5; color: #9a3412; }
        .alert-badge-warning { background: #fef3c7; color: #92400e; }
        .alert-badge-upcoming { background: #e0f2fe; color: #075985; }

        /* Dark Mode Support */
        [data-theme="dark"] .tracking-icon-danger,
        html.dark .tracking-icon-danger { background: #450a0a; color: #fca5a5; }
        [data-theme="dark"] .tracking-icon-urgent,
        html.dark .tracking-icon-urgent { background: #431407; color: #fdba74; }
        [data-theme="dark"] .tracking-icon-warning,
        html.dark .tracking-icon-warning { background: #451a03; color: #fcd34d; }

        [data-theme="dark"] .tracking-pill,
        html.dark .tracking-pill {
            background: #0f172a;
            color: #cbd5e1;
            border-color: #334155;
        }
        [data-theme="dark"] .tracking-pill:hover,
        html.dark .tracking-pill:hover {
            background: #1e293b;
            color: #f8fafc;
        }
        [data-theme="dark"] .tracking-pill.active,
        html.dark .tracking-pill.active {
            background: #2563eb;
            color: #ffffff;
            border-color: #2563eb;
        }
        [data-theme="dark"] .tracking-pill-count,
        html.dark .tracking-pill-count {
            background: rgba(255, 255, 255, 0.12);
        }

        [data-theme="dark"] .alert-badge-expired,
        html.dark .alert-badge-expired { background: #7f1d1d; color: #fecaca; }
        [data-theme="dark"] .alert-badge-urgent,
        html.dark .alert-badge-urgent { background: #7c2d12; color: #fed7aa; }
        [data-theme="dark"] .alert-badge-warning,
        html.dark .alert-badge-warning { background: #78350f; color: #fde68a; }
        [data-theme="dark"] .alert-badge-upcoming,
        html.dark .alert-badge-upcoming { background: #0c4a6e; color: #bae6fd; }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const titleInput = document.getElementById('followupTaskTitle');
            const descInput = document.getElementById('followupTaskDesc');

            document.querySelectorAll('.assign-task-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (titleInput) {
                        titleInput.value = this.getAttribute('data-title') || '';
                    }
                    if (descInput) {
                        descInput.value = this.getAttribute('data-description') || '';
                    }
                });
            });

            const sidebar = document.getElementById('sidebar');
            const mainWrapper = document.getElementById('mainWrapper');
            const toggle = document.getElementById('sidebarToggle');

            if (toggle) {
                toggle.addEventListener('click', function () {
                    if (window.innerWidth <= 768) {
                        sidebar.classList.toggle('mobile-show');
                    } else {
                        sidebar.classList.toggle('collapsed');
                        mainWrapper.classList.toggle('expanded');
                    }
                });
            }
        });
    </script>

</x-app-layout>
