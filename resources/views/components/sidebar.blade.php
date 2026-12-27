<aside id="sidebar" class="sidebar">

    {{-- =====================================================
         LOGO / BRAND
    ====================================================== --}}

    <div class="sidebar-brand">

        <div class="brand-logo">
            <img
                src="{{ asset('images/Sorsogon_City_Seal.png') }}"
                alt="Sorsogon City Seal"
            >
        </div>

        <div class="brand-text">

            <strong>
                SORSOGON CITY
            </strong>

            <small>
                Government Portal
            </small>

        </div>

    </div>


    {{-- =====================================================
         SIDEBAR MENU
    ====================================================== --}}

    <div class="sidebar-menu">


        {{-- MAIN MENU --}}

        <div class="menu-title">
            MAIN MENU
        </div>


        {{-- DASHBOARD --}}

        <a
            href="{{ route('dashboard') }}"
            class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
        >

            <i class="bi bi-speedometer2"></i>

            <span>
                Dashboard
            </span>

        </a>


        {{-- DRIVER REGISTRATION --}}

        <a
            href="{{ route('drivers.index') }}"
            class="sidebar-link {{ request()->routeIs('drivers.*') ? 'active' : '' }}"
        >

            <i class="bi bi-person-vcard"></i>

            <span>
                Driver Registration
            </span>

        </a>


        {{-- OPERATOR REGISTRATION --}}

        <a
            href="{{ route('operators.index') }}"
            class="sidebar-link {{ request()->routeIs('operators.*') ? 'active' : '' }}"
        >

            <i class="bi bi-person-badge"></i>

            <span>
                Operator Registration
            </span>

        </a>


        {{-- VEHICLE REGISTRATION --}}

        <a
            href="{{ route('vehicles.index') }}"
            class="sidebar-link {{ request()->routeIs('vehicles.*') ? 'active' : '' }}"
        >

            <i class="bi bi-car-front"></i>

            <span>
                Vehicle Registration
            </span>

        </a>


        @php
            $isFranchiseActive = request()->routeIs('franchises.*') || request()->routeIs('renewals.*');
        @endphp

        <a
            href="#franchiseMenu"
            class="sidebar-link {{ $isFranchiseActive ? 'active' : '' }}"
            data-bs-toggle="collapse"
            role="button"
            aria-expanded="{{ $isFranchiseActive ? 'true' : 'false' }}"
            aria-controls="franchiseMenu"
        >

            <i class="bi bi-file-earmark-text"></i>

            <span>
                Franchise
            </span>

            <i class="bi bi-chevron-down ms-auto sidebar-arrow"></i>

        </a>


        <div
            class="collapse sidebar-submenu {{ $isFranchiseActive ? 'show' : '' }}"
            id="franchiseMenu"
        >

            {{-- FRANCHISE REGISTRATION --}}

            <a
                href="{{ route('franchises.index') }}"
                class="sidebar-sublink {{ request()->routeIs('franchises.*') ? 'active fw-bold' : '' }}"
                style="{{ request()->routeIs('franchises.*') ? 'color: #0b2342; font-weight: 700;' : '' }}"
            >

                <i class="bi bi-dot {{ request()->routeIs('franchises.*') ? 'text-primary' : '' }}"></i>

                Franchise Registration

            </a>


            {{-- FRANCHISE RENEWAL --}}

            <a
                href="{{ route('renewals.index') }}"
                class="sidebar-sublink {{ request()->routeIs('renewals.*') ? 'active fw-bold' : '' }}"
                style="{{ request()->routeIs('renewals.*') ? 'color: #0b2342; font-weight: 700;' : '' }}"
            >

                <i class="bi bi-dot {{ request()->routeIs('renewals.*') ? 'text-primary' : '' }}"></i>

                Franchise Renewal

            </a>

        </div>


        {{-- TRACKING & ALERTS --}}

        <a
            href="{{ route('tracking.index') }}"
            class="sidebar-link {{ request()->routeIs('tracking.*') ? 'active' : '' }}"
        >

            <i class="bi bi-bell"></i>

            <span>
                Tracking & Alerts
            </span>

        </a>


        {{-- SMS NOTIFICATION HISTORY --}}

        <a
            href="{{ route('sms.history') }}"
            class="sidebar-link {{ request()->routeIs('sms.history') ? 'active' : '' }}"
        >

            <i class="bi bi-chat-left-text"></i>

            <span>
                SMS History
            </span>

        </a>


        {{-- ARCHIVED DATA --}}

        <a
            href="{{ route('archived.index') }}"
            class="sidebar-link {{ request()->routeIs('archived.*') ? 'active' : '' }}"
        >

            <i class="bi bi-archive"></i>

            <span>
                Archived Data
            </span>

        </a>


        {{-- REPORTS --}}

        <a
            href="{{ route('reports.index') }}"
            class="sidebar-link {{ request()->routeIs('reports.*') ? 'active' : '' }}"
        >

            <i class="bi bi-bar-chart"></i>

            <span>
                Reports
            </span>

        </a>


        {{-- SETTINGS --}}

        <a
            href="{{ route('settings') }}"
            class="sidebar-link {{ request()->routeIs('settings*') || request()->routeIs('profile*') ? 'active' : '' }}"
        >

            <i class="bi bi-gear"></i>

            <span>
                Settings
            </span>

        </a>



        {{-- =================================================
             ADMINISTRATION
        ================================================== --}}

        @if(auth()->user()->role?->name === 'admin')

            <div class="menu-title admin-title">
                ADMINISTRATION
            </div>


            {{-- MEMBER REGISTRATION --}}

            <a
                href="{{ route('members.index') }}"
                class="sidebar-link {{ request()->routeIs('members.*') ? 'active' : '' }}"
            >

                <i class="bi bi-people"></i>

                <span>
                    Member Registration
                </span>

            </a>


            {{-- MTOP APPLICATION AND REGISTRATION --}}

            <a
                href="{{ route('mtop.index') }}"
                class="sidebar-link {{ request()->routeIs('mtop.*') ? 'active' : '' }}"
            >

                <i class="bi bi-card-checklist"></i>

                <span>
                    MTOP Application and Registration
                </span>

            </a>

        @endif


    </div>


    {{-- =====================================================
         USER PROFILE & LOGOUT
    ====================================================== --}}

    <div class="sidebar-bottom">

        <div class="sidebar-user">

            @if(auth()->user()->profile_picture)

                <img
                    src="{{ asset('storage/' . auth()->user()->profile_picture) }}"
                    class="user-avatar"
                    alt="{{ auth()->user()->name }}"
                >

            @else

                <div class="user-avatar">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>

            @endif

            <div class="user-info">

                <strong>
                    {{ auth()->user()->name }}
                </strong>

                <small>
                    {{ auth()->user()->role?->name === 'admin' ? 'Administrator' : 'Staff' }}
                </small>

            </div>

        </div>


        <form
            method="POST"
            action="{{ route('logout') }}"
        >

            @csrf

            <button
                type="submit"
                class="logout-btn"
            >

                <i class="bi bi-box-arrow-right"></i>

                <span>
                    Logout
                </span>

            </button>

        </form>

    </div>

</aside>