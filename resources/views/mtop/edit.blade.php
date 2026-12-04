<x-app-layout>
    <x-sidebar />

    <div id="mainWrapper" class="main-wrapper">
        {{-- TOPBAR --}}
        <header class="topbar">
            <div class="d-flex align-items-center gap-3">
                <button id="sidebarToggle" class="sidebar-toggle" type="button">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="page-title">Edit MTOP Application: {{ $application->application_number }}</h1>
            </div>
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('mtop.show', $application->id) }}" class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-1.5">
                    <i class="bi bi-arrow-left"></i> Back to Application
                </a>
            </div>
        </header>

        {{-- MAIN CONTENT --}}
        <main class="content">
            <div class="container-fluid">
                <div class="row justify-content-center">
                    <div class="col-lg-11">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-bottom p-4 d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="card-title mb-0" style="font-weight: 600; color: #0b2342;">
                                        <i class="bi bi-pencil-square me-2"></i>Update MTOP Application Details
                                    </h5>
                                    <p class="text-muted small mb-0 mt-1">
                                        Application Ref: <code>{{ $application->application_number }}</code>
                                        @if($application->status === 'approved')
                                            &mdash; Changes automatically synchronize with the registered MTOP permit and Driver/Operator profiles.
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('mtop.update', $application->id) }}" enctype="multipart/form-data" class="card-body p-4">
                                @csrf
                                @method('PUT')

                                @include('mtop._form')

                                <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                                    <a href="{{ route('mtop.show', $application->id) }}" class="btn btn-outline-secondary px-4">Cancel</a>
                                    <button type="submit" class="btn btn-primary px-4 d-flex align-items-center gap-2" style="background-color: #0b2342; border-color: #0b2342;">
                                        <i class="bi bi-save"></i> Update Application
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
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

