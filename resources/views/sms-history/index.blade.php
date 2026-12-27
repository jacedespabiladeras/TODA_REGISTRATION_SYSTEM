<x-app-layout>

    <x-sidebar />

    <div id="mainWrapper" class="main-wrapper">

        {{-- TOPBAR --}}
        <header class="topbar">
            <div class="d-flex align-items-center gap-3">
                <button id="sidebarToggle" class="sidebar-toggle" type="button">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="page-title">SMS Notification History</h1>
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

                {{-- HEADER BANNER --}}
                <div class="dash-welcome-banner mb-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                        <div>
                            <h2 class="dash-welcome-title">
                                <i class="bi bi-chat-left-text-fill text-primary me-2"></i>Franchise Expiration SMS History
                            </h2>
                            <p class="dash-welcome-sub mb-0">
                                Automatic Semaphore SMS reminders scheduled daily at 1:00 AM (Asia/Manila) for franchises expiring in 30 days, 7 days, and 1 day.
                            </p>
                        </div>

                        <div>
                            @if($smsEnabled)
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2" style="font-size: 12px;">
                                    <i class="bi bi-broadcast me-1"></i> Automatic SMS Enabled
                                </span>
                            @else
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-3 py-2" style="font-size: 12px;">
                                    <i class="bi bi-shield-lock me-1"></i> Safe Testing Mode (SMS Disabled)
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- KPI CARDS --}}
                <div class="dash-kpi-grid mb-4">
                    <div class="dash-kpi-card">
                        <div class="dash-kpi-icon-box dash-kpi-icon-navy">
                            <i class="bi bi-envelope-paper"></i>
                        </div>
                        <div class="dash-kpi-info">
                            <div class="dash-kpi-label">Total Logged</div>
                            <div class="dash-kpi-val">{{ number_format($stats['total']) }}</div>
                            <div class="dash-kpi-meta">
                                <span class="badge bg-secondary-subtle text-secondary">All Attempts</span>
                            </div>
                        </div>
                    </div>

                    <div class="dash-kpi-card">
                        <div class="dash-kpi-icon-box dash-kpi-icon-teal">
                            <i class="bi bi-check2-circle"></i>
                        </div>
                        <div class="dash-kpi-info">
                            <div class="dash-kpi-label">Sent (Delivered)</div>
                            <div class="dash-kpi-val">{{ number_format($stats['sent']) }}</div>
                            <div class="dash-kpi-meta">
                                <span class="badge bg-success-subtle text-success">Confirmed Sent</span>
                            </div>
                        </div>
                    </div>

                    <div class="dash-kpi-card">
                        <div class="dash-kpi-icon-box dash-kpi-icon-blue">
                            <i class="bi bi-hourglass-split"></i>
                        </div>
                        <div class="dash-kpi-info">
                            <div class="dash-kpi-label">Queued / Pending</div>
                            <div class="dash-kpi-val">{{ number_format($stats['queued_pending']) }}</div>
                            <div class="dash-kpi-meta">
                                <span class="badge bg-info-subtle text-info">Awaiting Delivery</span>
                            </div>
                        </div>
                    </div>

                    <div class="dash-kpi-card">
                        <div class="dash-kpi-icon-box" style="background: #fee2e2; color: #dc2626;">
                            <i class="bi bi-exclamation-triangle"></i>
                        </div>
                        <div class="dash-kpi-info">
                            <div class="dash-kpi-label">Skipped / Failed</div>
                            <div class="dash-kpi-val">{{ number_format($stats['skipped'] + $stats['failed_refunded']) }}</div>
                            <div class="dash-kpi-meta">
                                <span class="badge bg-warning-subtle text-warning">{{ $stats['skipped'] }} Skipped</span>
                                <span class="badge bg-danger-subtle text-danger">{{ $stats['failed_refunded'] }} Failed</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- HISTORY TABLE CARD --}}
                <div class="dash-card mb-0">
                    <div class="dash-card-header flex-column align-items-stretch gap-3">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <h3 class="dash-card-title">
                                    <i class="bi bi-clock-history text-primary"></i> Reminder Logs ({{ $notifications->total() }})
                                </h3>
                                <div class="dash-card-sub">Read-only audit trail of automated franchise expiration SMS reminders</div>
                            </div>
                            @if(request()->hasAny(['search', 'reminder_type', 'status']))
                                <a href="{{ route('sms.history') }}" class="btn btn-sm btn-outline-secondary" style="border-radius: 8px; font-weight: 600;">
                                    <i class="bi bi-x-circle me-1"></i> Reset Filters
                                </a>
                            @endif
                        </div>

                        <form method="GET" action="{{ route('sms.history') }}" class="row g-2 align-items-end">
                            <div class="col-12 col-md-5">
                                <label class="form-label small text-muted mb-1 fw-bold" style="font-size: 11px;">SEARCH</label>
                                <input
                                    type="text"
                                    name="search"
                                    class="form-control form-control-sm"
                                    value="{{ request('search') }}"
                                    placeholder="Franchise #, recipient name, mobile number, or message ID..."
                                    style="border-radius: 8px;"
                                >
                            </div>

                            <div class="col-6 col-md-3">
                                <label class="form-label small text-muted mb-1 fw-bold" style="font-size: 11px;">REMINDER PERIOD</label>
                                <select name="reminder_type" class="form-select form-select-sm" style="border-radius: 8px;">
                                    <option value="all">All Periods</option>
                                    @foreach(\App\Models\FranchiseSmsNotification::REMINDER_TYPES as $key => $label)
                                        <option value="{{ $key }}" {{ request('reminder_type') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-6 col-md-3">
                                <label class="form-label small text-muted mb-1 fw-bold" style="font-size: 11px;">STATUS</label>
                                <select name="status" class="form-select form-select-sm" style="border-radius: 8px;">
                                    <option value="all">All Statuses</option>
                                    @foreach(\App\Models\FranchiseSmsNotification::STATUSES as $key => $label)
                                        <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 col-md-1">
                                <button type="submit" class="dash-btn-primary w-100 justify-content-center" style="padding: 6px 12px; font-size: 12px;">
                                    <i class="bi bi-funnel"></i>
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="dash-card-body p-0">
                        @if($notifications->isEmpty())
                            <div class="text-center py-5">
                                <i class="bi bi-chat-square-text text-muted" style="font-size: 36px;"></i>
                                <h5 class="mt-2" style="font-size: 15px; font-weight: 700;">No SMS Notification Records Found</h5>
                                <p class="text-muted small mb-0">
                                    Automated reminders sent or queued by the daily scheduler will appear here.
                                </p>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="dash-table">
                                    <thead>
                                        <tr>
                                            <th>Franchise</th>
                                            <th>Recipient</th>
                                            <th>Reminder</th>
                                            <th>Message</th>
                                            <th>Status</th>
                                            <th>Timestamp</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($notifications as $item)
                                            <tr>
                                                <td>
                                                    <div class="fw-bold">{{ $item->franchise?->franchise_number ?? ('#' . $item->franchise_id) }}</div>
                                                    <small class="text-muted">Exp: {{ $item->target_expiration_date?->format('M d, Y') }}</small>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold">
                                                        {{ $item->recipient_name }}
                                                        <span class="badge bg-light text-secondary border ms-1" style="font-size: 10px;">
                                                            {{ ucfirst($item->recipient_type) }}
                                                        </span>
                                                    </div>
                                                    <code>{{ $item->recipient_number }}</code>
                                                </td>
                                                <td>
                                                    <span class="small fw-semibold">{{ $item->reminder_type_label }}</span>
                                                    @if($item->semaphore_message_id)
                                                        <small class="d-block text-muted">ID: {{ $item->semaphore_message_id }}</small>
                                                    @endif
                                                </td>
                                                <td style="max-width: 320px;">
                                                    <div class="small">{{ $item->message }}</div>
                                                    @if($item->error_message)
                                                        <small class="text-danger d-block mt-1">{{ $item->error_message }}</small>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="sms-status-badge sms-badge-{{ $item->status }}">
                                                        {{ $item->status_label }}
                                                    </span>
                                                    @if($item->retry_count > 0)
                                                        <small class="d-block text-muted mt-1">Retries: {{ $item->retry_count }}</small>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="small">{{ ($item->sent_at ?? $item->created_at)->format('M d, Y') }}</div>
                                                    <small class="text-muted">{{ ($item->sent_at ?? $item->created_at)->format('h:i A') }}</small>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            @if($notifications->hasPages())
                                <div class="p-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <small class="text-muted">
                                        Showing {{ $notifications->firstItem() }}–{{ $notifications->lastItem() }} of {{ $notifications->total() }} notification(s)
                                    </small>
                                    <div>{{ $notifications->links() }}</div>
                                </div>
                            @endif
                        @endif
                    </div>
                </div>

            </div>
        </main>
    </div>

    <style>
        .sms-status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }
        .sms-badge-sent { background: #d1fae5; color: #065f46; }
        .sms-badge-queued { background: #dbeafe; color: #1e40af; }
        .sms-badge-pending { background: #fef3c7; color: #92400e; }
        .sms-badge-skipped { background: #e2e8f0; color: #334155; }
        .sms-badge-failed, .sms-badge-refunded { background: #fee2e2; color: #991b1b; }

        [data-theme="dark"] .sms-badge-sent,
        html.dark .sms-badge-sent { background: #064e3b; color: #a7f3d0; }
        [data-theme="dark"] .sms-badge-queued,
        html.dark .sms-badge-queued { background: #1e3a8a; color: #bfdbfe; }
        [data-theme="dark"] .sms-badge-pending,
        html.dark .sms-badge-pending { background: #78350f; color: #fde68a; }
        [data-theme="dark"] .sms-badge-skipped,
        html.dark .sms-badge-skipped { background: #334155; color: #cbd5e1; }
        [data-theme="dark"] .sms-badge-failed,
        [data-theme="dark"] .sms-badge-refunded,
        html.dark .sms-badge-failed,
        html.dark .sms-badge-refunded { background: #7f1d1d; color: #fecaca; }
    </style>

    <script>
        document.getElementById('sidebarToggle')?.addEventListener('click', function () {
            const sidebar = document.getElementById('sidebar');
            const mainWrapper = document.getElementById('mainWrapper');
            if (window.innerWidth <= 768) {
                sidebar.classList.toggle('mobile-show');
            } else {
                sidebar.classList.toggle('collapsed');
                mainWrapper.classList.toggle('expanded');
            }
        });
    </script>

</x-app-layout>
