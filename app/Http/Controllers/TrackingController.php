<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\Franchise;
use App\Models\MtopApplication;
use App\Models\MtopDocument;
use App\Models\MtopPermit;
use App\Models\Operator;
use App\Models\Todo;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class TrackingController extends Controller
{
    private const EARLY_WARNING_DAYS = 60;
    private const PER_PAGE = 15;

    /**
     * Display the role-aware Tracking & Expiration Alerts dashboard.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $isAdmin = $user->role?->name === 'admin';
        $today = now()->startOfDay();
        $earlyWindowEnd = $today->copy()->addDays(self::EARLY_WARNING_DAYS);

        $allAlerts = $this->collectAlerts($today, $earlyWindowEnd, $isAdmin);

        $summary = [
            'total' => $allAlerts->count(),
            'expired' => $allAlerts->where('urgency', 'expired')->count(),
            'urgent' => $allAlerts->where('urgency', 'urgent')->count(),
            'warning' => $allAlerts->where('urgency', 'warning')->count(),
            'upcoming' => $allAlerts->where('urgency', 'upcoming')->count(),
            'categories' => [
                'franchise' => $allAlerts->where('category', 'franchise')->count(),
                'driver_license' => $allAlerts->where('category', 'driver_license')->count(),
                'vehicle_registration' => $allAlerts->where('category', 'vehicle_registration')->count(),
                'vehicle_insurance' => $allAlerts->where('category', 'vehicle_insurance')->count(),
                'mtop_permit' => $allAlerts->where('category', 'mtop_permit')->count(),
            ],
        ];

        $filters = [
            'category' => $request->input('category', 'all'),
            'urgency' => $request->input('urgency', 'all'),
            'toda' => $request->input('toda', 'all'),
            'search' => trim((string) $request->input('search', '')),
        ];

        $filteredAlerts = $this->applyFilters($allAlerts, $filters, $isAdmin);
        $alerts = $this->paginateCollection($filteredAlerts, $request, self::PER_PAGE);

        $todaAssociations = $this->getTodaAssociations();
        $roleData = $this->getRoleOperationalData($user, $isAdmin, $today);

        return view('tracking.index', array_merge([
            'isAdmin' => $isAdmin,
            'summary' => $summary,
            'filters' => $filters,
            'alerts' => $alerts,
            'todaAssociations' => $todaAssociations,
        ], $roleData));
    }

    /**
     * Gather expiration and compliance alerts across all tracked modules.
     */
    private function collectAlerts(Carbon $today, Carbon $earlyWindowEnd, bool $isAdmin): Collection
    {
        $alerts = collect();
        $cutoffDate = $earlyWindowEnd->toDateString();

        // 1. Franchises (including explicitly expired records and any expiring within 60 days)
        $franchises = Franchise::with(['operator', 'vehicle'])
            ->where('status', '!=', 'cancelled')
            ->where(function ($query) use ($cutoffDate) {
                $query->where('status', 'expired')
                    ->orWhere(function ($sub) use ($cutoffDate) {
                        $sub->whereNotNull('expiration_date')
                            ->where('expiration_date', '<=', $cutoffDate);
                    });
            })
            ->get();

        foreach ($franchises as $franchise) {
            $operator = $franchise->operator;
            $personName = $operator
                ? trim($operator->first_name . ' ' . $operator->last_name)
                : 'Unassigned Operator';

            $alerts->push($this->makeAlertItem(
                category: 'franchise',
                categoryLabel: 'Franchise',
                categoryIcon: 'bi-file-earmark-text',
                identifier: $franchise->franchise_number,
                personName: $personName,
                toda: $operator?->toda_association,
                contactNumber: $operator?->contact_number,
                subtext: $franchise->vehicle ? 'Plate: ' . $franchise->vehicle->plate_number : null,
                expirationDate: $franchise->expiration_date,
                today: $today,
                viewUrl: route('franchises.show', $franchise->id),
                actionUrl: route('franchises.renew', $franchise->id),
                actionLabel: 'Renew',
                actionIcon: 'bi-arrow-repeat',
                forceExpired: $franchise->status === 'expired'
            ));
        }

        // 2. Driver Licenses
        $drivers = Driver::whereNotNull('license_expiration')
            ->where('license_expiration', '<=', $cutoffDate)
            ->get();

        foreach ($drivers as $driver) {
            $alerts->push($this->makeAlertItem(
                category: 'driver_license',
                categoryLabel: 'Driver License',
                categoryIcon: 'bi-person-vcard',
                identifier: $driver->license_number ?: $driver->driver_id,
                personName: trim($driver->first_name . ' ' . $driver->last_name),
                toda: $driver->toda_association,
                contactNumber: $driver->contact_number,
                subtext: 'Driver ID: ' . $driver->driver_id,
                expirationDate: $driver->license_expiration,
                today: $today,
                viewUrl: route('drivers.show', $driver->id),
                actionUrl: route('drivers.edit', $driver->id),
                actionLabel: 'Update',
                actionIcon: 'bi-pencil-square'
            ));
        }

        // 3. Vehicle Registrations & Insurance
        $vehicles = Vehicle::with(['operator', 'driver'])
            ->where(function ($query) use ($cutoffDate) {
                $query->where(function ($q) use ($cutoffDate) {
                    $q->whereNotNull('registration_expiration')
                        ->where('registration_expiration', '<=', $cutoffDate);
                })->orWhere(function ($q) use ($cutoffDate) {
                    $q->whereNotNull('insurance_expiration')
                        ->where('insurance_expiration', '<=', $cutoffDate);
                });
            })
            ->get();

        foreach ($vehicles as $vehicle) {
            [$personName, $toda, $contactNumber] = $this->resolveVehicleOwnerDetails($vehicle);
            $vehicleDetails = trim(($vehicle->make ?? '') . ' ' . ($vehicle->model ?? ''));
            $subtext = $vehicleDetails !== '' ? $vehicleDetails . ' (' . $vehicle->vehicle_id . ')' : $vehicle->vehicle_id;
            $identifier = $vehicle->plate_number ?: $vehicle->vehicle_id;

            if ($vehicle->registration_expiration && Carbon::parse($vehicle->registration_expiration)->startOfDay()->lte($earlyWindowEnd)) {
                $alerts->push($this->makeAlertItem(
                    category: 'vehicle_registration',
                    categoryLabel: 'Vehicle Reg.',
                    categoryIcon: 'bi-car-front',
                    identifier: $identifier,
                    personName: $personName,
                    toda: $toda,
                    contactNumber: $contactNumber,
                    subtext: $subtext,
                    expirationDate: $vehicle->registration_expiration,
                    today: $today,
                    viewUrl: route('vehicles.show', $vehicle->id),
                    actionUrl: route('vehicles.edit', $vehicle->id),
                    actionLabel: 'Update',
                    actionIcon: 'bi-pencil-square'
                ));
            }

            if ($vehicle->insurance_expiration && Carbon::parse($vehicle->insurance_expiration)->startOfDay()->lte($earlyWindowEnd)) {
                $alerts->push($this->makeAlertItem(
                    category: 'vehicle_insurance',
                    categoryLabel: 'Insurance',
                    categoryIcon: 'bi-shield-exclamation',
                    identifier: $identifier,
                    personName: $personName,
                    toda: $toda,
                    contactNumber: $contactNumber,
                    subtext: $subtext,
                    expirationDate: $vehicle->insurance_expiration,
                    today: $today,
                    viewUrl: route('vehicles.show', $vehicle->id),
                    actionUrl: route('vehicles.edit', $vehicle->id),
                    actionLabel: 'Update',
                    actionIcon: 'bi-pencil-square'
                ));
            }
        }

        // 4. MTOP Permits (Admin-only module)
        if ($isAdmin) {
            $permits = MtopPermit::with(['operator', 'driver', 'vehicle', 'application'])
                ->where('status', 'registered')
                ->whereNotNull('expiration_date')
                ->where('expiration_date', '<=', $cutoffDate)
                ->get();

            foreach ($permits as $permit) {
                $operator = $permit->operator;
                $driver = $permit->driver;
                $personName = $operator
                    ? trim($operator->first_name . ' ' . $operator->last_name)
                    : ($driver ? trim($driver->first_name . ' ' . $driver->last_name) : ($permit->application?->operator_name ?? 'N/A'));
                $toda = $operator?->toda_association
                    ?? $driver?->toda_association
                    ?? $permit->application?->toda_association;
                $contact = $operator?->contact_number
                    ?? $driver?->contact_number
                    ?? $permit->application?->operator_contact_number;
                $zoneOrPlate = $permit->operating_zone ?: ($permit->vehicle?->plate_number ? 'Plate: ' . $permit->vehicle->plate_number : null);

                $alerts->push($this->makeAlertItem(
                    category: 'mtop_permit',
                    categoryLabel: 'MTOP Permit',
                    categoryIcon: 'bi-card-checklist',
                    identifier: $permit->mtop_number,
                    personName: $personName,
                    toda: $toda,
                    contactNumber: $contact,
                    subtext: $zoneOrPlate,
                    expirationDate: $permit->expiration_date,
                    today: $today,
                    viewUrl: route('mtop.show', $permit->mtop_application_id),
                    actionUrl: route('mtop.show', $permit->mtop_application_id),
                    actionLabel: 'Review',
                    actionIcon: 'bi-eye'
                ));
            }
        }

        return $alerts
            ->sortBy(fn (array $item) => $item['days_remaining'] ?? -999999)
            ->values();
    }

    /**
     * Resolve display name, TODA, and contact number from a vehicle's operator or driver.
     */
    private function resolveVehicleOwnerDetails(Vehicle $vehicle): array
    {
        if ($vehicle->operator) {
            return [
                trim($vehicle->operator->first_name . ' ' . $vehicle->operator->last_name),
                $vehicle->operator->toda_association,
                $vehicle->operator->contact_number,
            ];
        }

        if ($vehicle->driver) {
            return [
                trim($vehicle->driver->first_name . ' ' . $vehicle->driver->last_name),
                $vehicle->driver->toda_association,
                $vehicle->driver->contact_number,
            ];
        }

        return ['Unassigned', null, null];
    }

    /**
     * Normalize an alert record with uniform urgency classification and badge styling.
     */
    private function makeAlertItem(
        string $category,
        string $categoryLabel,
        string $categoryIcon,
        string $identifier,
        string $personName,
        ?string $toda,
        ?string $contactNumber,
        ?string $subtext,
        mixed $expirationDate,
        Carbon $today,
        string $viewUrl,
        string $actionUrl,
        string $actionLabel,
        string $actionIcon,
        bool $forceExpired = false
    ): array {
        $expCarbon = $expirationDate ? Carbon::parse($expirationDate)->startOfDay() : null;
        $daysRemaining = $expCarbon ? (int) $today->diffInDays($expCarbon, false) : null;

        if ($forceExpired && ($daysRemaining === null || $daysRemaining >= 0)) {
            $urgency = 'expired';
            $urgencyLabel = 'Expired';
            $badgeClass = 'alert-badge-expired';
        } elseif ($daysRemaining === null || $daysRemaining < 0) {
            $urgency = 'expired';
            $urgencyLabel = $daysRemaining !== null ? 'Expired ' . abs($daysRemaining) . 'd ago' : 'Expired';
            $badgeClass = 'alert-badge-expired';
        } elseif ($daysRemaining <= 7) {
            $urgency = 'urgent';
            $urgencyLabel = $daysRemaining === 0 ? 'Due Today' : $daysRemaining . 'd left';
            $badgeClass = 'alert-badge-urgent';
        } elseif ($daysRemaining <= 30) {
            $urgency = 'warning';
            $urgencyLabel = $daysRemaining . 'd left';
            $badgeClass = 'alert-badge-warning';
        } else {
            $urgency = 'upcoming';
            $urgencyLabel = $daysRemaining . 'd left';
            $badgeClass = 'alert-badge-upcoming';
        }

        return [
            'category' => $category,
            'category_label' => $categoryLabel,
            'category_icon' => $categoryIcon,
            'identifier' => $identifier,
            'person_name' => $personName,
            'toda' => $toda,
            'contact_number' => $contactNumber,
            'subtext' => $subtext,
            'expiration_date' => $expCarbon ? $expCarbon->format('M d, Y') : 'Not Set',
            'days_remaining' => $daysRemaining,
            'urgency' => $urgency,
            'urgency_label' => $urgencyLabel,
            'badge_class' => $badgeClass,
            'view_url' => $viewUrl,
            'action_url' => $actionUrl,
            'action_label' => $actionLabel,
            'action_icon' => $actionIcon,
        ];
    }

    /**
     * Filter collected alerts by category, urgency window, TODA association, and search query.
     */
    private function applyFilters(Collection $alerts, array $filters, bool $isAdmin): Collection
    {
        return $alerts->filter(function (array $item) use ($filters, $isAdmin) {
            if ($filters['category'] !== 'all') {
                if ($filters['category'] === 'mtop_permit' && !$isAdmin) {
                    return false;
                }
                if ($item['category'] !== $filters['category']) {
                    return false;
                }
            }

            if ($filters['urgency'] !== 'all') {
                if ($filters['urgency'] === 'within_30') {
                    if (!in_array($item['urgency'], ['expired', 'urgent', 'warning'], true)) {
                        return false;
                    }
                } elseif ($item['urgency'] !== $filters['urgency']) {
                    return false;
                }
            }

            if ($filters['toda'] !== 'all' && strcasecmp((string) $item['toda'], $filters['toda']) !== 0) {
                return false;
            }

            if ($filters['search'] !== '') {
                $needle = mb_strtolower($filters['search']);
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $item['identifier'],
                    $item['person_name'],
                    $item['toda'],
                    $item['subtext'],
                    $item['contact_number'],
                ])));
                if (!str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        })->values();
    }

    /**
     * Paginate an in-memory alert collection while preserving query parameters.
     */
    private function paginateCollection(Collection $items, Request $request, int $perPage): LengthAwarePaginator
    {
        $page = max(1, (int) $request->input('page', 1));
        $slice = $items->slice(($page - 1) * $perPage, $perPage)->values();

        return (new LengthAwarePaginator($slice, $items->count(), $perPage, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]));
    }

    /**
     * Collect distinct TODA associations from drivers and operators for filter dropdowns.
     */
    private function getTodaAssociations(): Collection
    {
        $operatorTodas = Operator::whereNotNull('toda_association')
            ->where('toda_association', '!=', '')
            ->pluck('toda_association');

        $driverTodas = Driver::whereNotNull('toda_association')
            ->where('toda_association', '!=', '')
            ->pluck('toda_association');

        return $operatorTodas->merge($driverTodas)->unique()->sort()->values();
    }

    /**
     * Fetch role-specific operational queues (MTOP & overdue staff tasks for Admin; due tasks for Staff).
     */
    private function getRoleOperationalData(User $user, bool $isAdmin, Carbon $today): array
    {
        if ($isAdmin) {
            $pendingMtopCount = MtopApplication::where('status', 'pending')->count();
            $pendingMtopApps = MtopApplication::with(['operator', 'vehicle', 'documents'])
                ->where('status', 'pending')
                ->orderBy('created_at')
                ->take(6)
                ->get();

            $unverifiedDocsCount = MtopDocument::where('is_verified', false)
                ->whereHas('application', fn ($q) => $q->where('status', 'pending'))
                ->count();

            $overdueTodos = Todo::with('assignedUser')
                ->where('status', 'pending')
                ->whereNotNull('deadline')
                ->where('deadline', '<', $today->toDateString())
                ->orderBy('deadline')
                ->take(6)
                ->get();

            $staffMembers = User::whereHas('role', fn ($q) => $q->where('name', 'staff'))
                ->orWhere('role_id', 2)
                ->orderBy('name')
                ->get();

            return [
                'pendingMtopCount' => $pendingMtopCount,
                'pendingMtopApps' => $pendingMtopApps,
                'unverifiedDocsCount' => $unverifiedDocsCount,
                'overdueTodos' => $overdueTodos,
                'staffMembers' => $staffMembers,
                'myDueTodos' => collect(),
            ];
        }

        $dueSoonEnd = $today->copy()->addDays(3)->toDateString();
        $myDueTodos = Todo::with('creator')
            ->where('assigned_to', $user->id)
            ->where('status', 'pending')
            ->whereNotNull('deadline')
            ->where('deadline', '<=', $dueSoonEnd)
            ->orderBy('deadline')
            ->get();

        return [
            'pendingMtopCount' => 0,
            'pendingMtopApps' => collect(),
            'unverifiedDocsCount' => 0,
            'overdueTodos' => collect(),
            'staffMembers' => collect(),
            'myDueTodos' => $myDueTodos,
        ];
    }
}
