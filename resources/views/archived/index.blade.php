<x-app-layout>

    <x-sidebar />

    <div id="mainWrapper" class="main-wrapper">

        {{-- TOPBAR --}}
        <header class="topbar">
            <div class="d-flex align-items-center gap-3">
                <button id="sidebarToggle" class="sidebar-toggle" type="button">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="page-title">Archived Data</h1>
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

        {{-- CONTENT --}}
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

                {{-- HEADER CARD --}}
                <div class="dash-welcome-banner mb-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                        <div>
                            <h2 class="dash-welcome-title">
                                <i class="bi bi-archive-fill text-warning me-2"></i>Archived Records Repository
                            </h2>
                            <p class="dash-welcome-sub mb-0">
                                @if($isAdmin)
                                    View archived Drivers, Operators, Vehicles, and Franchises. Restore records to active lists or permanently delete them.
                                @else
                                    View archived Drivers, Operators, Vehicles, and Franchises and restore them to their active lists.
                                @endif
                            </p>
                        </div>
                        <span class="badge bg-light text-dark border px-3 py-2" style="font-size: 12px; font-weight: 600;">
                            {{ number_format($counts['all']) }} Archived Total
                        </span>
                    </div>
                </div>

                {{-- ARCHIVED DATA CARD --}}
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom p-4">
                        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">

                            {{-- TABS --}}
                            @php
                                $tabs = [
                                    'all' => ['label' => 'All Archived', 'count' => $counts['all'], 'icon' => 'bi-collection'],
                                    'drivers' => ['label' => 'Drivers', 'count' => $counts['drivers'], 'icon' => 'bi-person-vcard'],
                                    'operators' => ['label' => 'Operators', 'count' => $counts['operators'], 'icon' => 'bi-person-badge'],
                                    'vehicles' => ['label' => 'Vehicles', 'count' => $counts['vehicles'], 'icon' => 'bi-car-front'],
                                    'franchises' => ['label' => 'Franchises', 'count' => $counts['franchises'], 'icon' => 'bi-file-earmark-text'],
                                ];
                            @endphp

                            <ul class="nav nav-pills gap-2 flex-wrap">
                                @foreach($tabs as $key => $meta)
                                    <li class="nav-item">
                                        <a
                                            href="{{ route('archived.index', array_filter(['tab' => $key, 'search' => $search !== '' ? $search : null])) }}"
                                            class="nav-link d-inline-flex align-items-center gap-2 {{ $tab === $key ? 'active' : 'bg-light text-dark border' }}"
                                            style="font-size: 13px; font-weight: 600; border-radius: 8px;"
                                        >
                                            <i class="bi {{ $meta['icon'] }}"></i>
                                            <span>{{ $meta['label'] }}</span>
                                            <span class="badge {{ $tab === $key ? 'bg-white text-primary' : 'bg-secondary-subtle text-secondary' }}">
                                                {{ $meta['count'] }}
                                            </span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>

                            {{-- SEARCH --}}
                            <form method="GET" action="{{ route('archived.index') }}" class="d-flex gap-2">
                                <input type="hidden" name="tab" value="{{ $tab }}">
                                <input
                                    type="text"
                                    name="search"
                                    class="form-control form-control-sm"
                                    placeholder="Search archived records..."
                                    value="{{ $search }}"
                                    style="min-width: 220px;"
                                >
                                <button type="submit" class="btn btn-sm btn-primary px-3">
                                    <i class="bi bi-search"></i>
                                </button>
                                @if($search !== '')
                                    <a href="{{ route('archived.index', ['tab' => $tab]) }}" class="btn btn-sm btn-outline-secondary" title="Clear Search">
                                        <i class="bi bi-x-lg"></i>
                                    </a>
                                @endif
                            </form>
                        </div>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Record Type</th>
                                        <th>ID / No.</th>
                                        <th>Record Information</th>
                                        <th>Additional Details</th>
                                        <th>Archived Date</th>
                                        <th class="text-end pe-4">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($records as $item)
                                        @php
                                            $modalSuffix = $item['type'] . '_' . $item['id'];
                                        @endphp
                                        <tr>
                                            <td class="ps-4">
                                                <span class="badge {{ $item['badge_class'] }} d-inline-flex align-items-center gap-1 px-2 py-1" style="font-size: 11.5px;">
                                                    <i class="bi {{ $item['icon'] }}"></i>
                                                    {{ $item['type_label'] }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="fw-bold">{{ $item['identifier'] }}</span>
                                            </td>
                                            <td>
                                                <div class="fw-semibold">{{ $item['title'] }}</div>
                                                <small class="text-muted">{{ $item['subtitle'] }}</small>
                                            </td>
                                            <td>
                                                <small class="text-muted">{{ $item['details'] ?: '—' }}</small>
                                            </td>
                                            <td>
                                                <small class="text-muted">{{ $item['deleted_at'] }}</small>
                                            </td>
                                            <td class="text-end pe-4">
                                                <div class="d-inline-flex justify-content-end gap-1.5 flex-wrap">
                                                    {{-- RESTORE BUTTON (Admin & Staff) --}}
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-outline-success"
                                                        title="Restore Record"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#restoreModal{{ $modalSuffix }}"
                                                    >
                                                        <i class="bi bi-arrow-counterclockwise"></i> Restore
                                                    </button>

                                                    {{-- PERMANENT DELETE BUTTON (Admin ONLY) --}}
                                                    @if($isAdmin)
                                                        <button
                                                            type="button"
                                                            class="btn btn-sm btn-outline-danger"
                                                            title="Permanently Delete Record"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#forceDeleteModal{{ $modalSuffix }}"
                                                        >
                                                            <i class="bi bi-trash"></i> Delete
                                                        </button>
                                                    @endif
                                                </div>

                                                {{-- RESTORE CONFIRMATION MODAL --}}
                                                <div class="modal fade" id="restoreModal{{ $modalSuffix }}" tabindex="-1" aria-hidden="true" style="text-align: left;">
                                                    <div class="modal-dialog modal-dialog-centered">
                                                        <div class="modal-content border-0 shadow-lg">
                                                            <div class="modal-header bg-success text-white">
                                                                <h5 class="modal-title d-flex align-items-center gap-2">
                                                                    <i class="bi bi-arrow-counterclockwise"></i>
                                                                    Confirm Restore {{ $item['type_label'] }}
                                                                </h5>
                                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <div class="modal-body p-4">
                                                                <p class="mb-1">Are you sure you want to restore this {{ strtolower($item['type_label']) }} record?</p>
                                                                <h6 class="text-dark fw-bold">{{ $item['title'] }} ({{ $item['identifier'] }})</h6>
                                                                <p class="text-muted small mt-2 mb-0">It will immediately return to the active {{ $item['type_label'] }}s list with all original details preserved.</p>
                                                            </div>
                                                            <div class="modal-footer bg-light">
                                                                <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">Cancel</button>
                                                                <form method="POST" action="{{ route('archived.restore', ['type' => $item['type'], 'id' => $item['id']]) }}" class="d-inline">
                                                                    @csrf
                                                                    @method('PATCH')
                                                                    <button type="submit" class="btn btn-success px-3">
                                                                        Restore
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                {{-- ADMIN ONLY: PERMANENT DELETE MODAL --}}
                                                @if($isAdmin)
                                                    <div class="modal fade" id="forceDeleteModal{{ $modalSuffix }}" tabindex="-1" aria-hidden="true" style="text-align: left;">
                                                        <div class="modal-dialog modal-dialog-centered">
                                                            <div class="modal-content border-0 shadow-lg">
                                                                <div class="modal-header bg-danger text-white">
                                                                    <h5 class="modal-title d-flex align-items-center gap-2">
                                                                        <i class="bi bi-exclamation-triangle-fill"></i>
                                                                        Confirm Permanent Delete
                                                                    </h5>
                                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                                                </div>
                                                                <div class="modal-body p-4">
                                                                    <p class="mb-1 fw-semibold text-danger">Warning: Permanent deletion cannot be undone!</p>
                                                                    <p class="mb-1">Are you sure you want to permanently delete this archived {{ strtolower($item['type_label']) }}?</p>
                                                                    <h6 class="text-dark fw-bold">{{ $item['title'] }} ({{ $item['identifier'] }})</h6>
                                                                    <p class="text-muted small mt-2 mb-0">This will permanently remove the record from the database and it can never be recovered.</p>
                                                                </div>
                                                                <div class="modal-footer bg-light">
                                                                    <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">Cancel</button>
                                                                    <form method="POST" action="{{ route('archived.force-delete', ['type' => $item['type'], 'id' => $item['id']]) }}" class="d-inline">
                                                                        @csrf
                                                                        @method('DELETE')
                                                                        <button type="submit" class="btn btn-danger px-3">
                                                                            Permanently Delete
                                                                        </button>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center py-5 text-muted">
                                                <i class="bi bi-archive display-6 d-block mb-3 text-muted" style="opacity: 0.35;"></i>
                                                No archived records found{{ $search !== '' ? ' matching "' . $search . '"' : '' }}.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @if($records->hasPages())
                        <div class="card-footer bg-white border-top p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <small class="text-muted">
                                Showing {{ $records->firstItem() }}–{{ $records->lastItem() }} of {{ $records->total() }} archived record(s)
                            </small>
                            <div>{{ $records->links() }}</div>
                        </div>
                    @endif
                </div>

            </div>
        </main>
    </div>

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
