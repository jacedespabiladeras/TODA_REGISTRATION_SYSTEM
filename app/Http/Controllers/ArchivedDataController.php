<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\Franchise;
use App\Models\MtopApplication;
use App\Models\Operator;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ArchivedDataController extends Controller
{
    private const PER_PAGE = 10;

    /**
     * @var array<string, class-string<Model>>
     */
    private const MODEL_MAP = [
        'driver' => Driver::class,
        'operator' => Operator::class,
        'vehicle' => Vehicle::class,
        'franchise' => Franchise::class,
    ];

    /**
     * Display the Archived Data page for both Admin and Staff.
     */
    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'all');
        if (!in_array($tab, ['all', 'drivers', 'operators', 'vehicles', 'franchises'], true)) {
            $tab = 'all';
        }

        $search = trim((string) $request->query('search', ''));
        $isAdmin = auth()->user()->role?->name === 'admin';

        $counts = [
            'drivers' => Driver::onlyTrashed()->count(),
            'operators' => Operator::onlyTrashed()->count(),
            'vehicles' => Vehicle::onlyTrashed()->count(),
            'franchises' => Franchise::onlyTrashed()->count(),
        ];
        $counts['all'] = array_sum($counts);

        $records = match ($tab) {
            'drivers' => $this->paginateQuery($this->queryDrivers($search), $request, fn (Driver $d) => $this->formatDriver($d)),
            'operators' => $this->paginateQuery($this->queryOperators($search), $request, fn (Operator $o) => $this->formatOperator($o)),
            'vehicles' => $this->paginateQuery($this->queryVehicles($search), $request, fn (Vehicle $v) => $this->formatVehicle($v)),
            'franchises' => $this->paginateQuery($this->queryFranchises($search), $request, fn (Franchise $f) => $this->formatFranchise($f)),
            default => $this->paginateAll($search, $request),
        };

        return view('archived.index', compact('tab', 'search', 'counts', 'records', 'isAdmin'));
    }

    /**
     * Restore an archived record back to its active module (Admin & Staff).
     */
    public function restore(string $type, int $id): RedirectResponse
    {
        $modelClass = $this->resolveModelClass($type);
        $record = $modelClass::onlyTrashed()->findOrFail($id);
        $label = $this->describeRecord($type, $record);

        try {
            DB::transaction(function () use ($record) {
                $record->restore();
            });
        } catch (QueryException $e) {
            return back()->with('error', "Unable to restore {$label} due to a database conflict (a duplicate active record may already exist).");
        }

        return back()->with('success', "{$label} has been restored to its original module.");
    }

    /**
     * Permanently delete an archived record from the database (Admin ONLY).
     */
    public function forceDelete(string $type, int $id): RedirectResponse
    {
        if (auth()->user()->role?->name !== 'admin') {
            abort(403, 'Unauthorized action. Only administrators can permanently delete archived records.');
        }

        $modelClass = $this->resolveModelClass($type);
        $record = $modelClass::onlyTrashed()->findOrFail($id);
        $label = $this->describeRecord($type, $record);

        if ($blocker = $this->checkPermanentDeleteBlockers($type, $record)) {
            return back()->with('error', $blocker);
        }

        try {
            DB::transaction(function () use ($record) {
                $record->forceDelete();
            });
        } catch (QueryException $e) {
            return back()->with('error', "Cannot permanently delete {$label} because it is referenced by other records.");
        }

        return back()->with('success', "{$label} has been permanently deleted from the database.");
    }

    private function resolveModelClass(string $type): string
    {
        if (!isset(self::MODEL_MAP[$type])) {
            abort(404, 'Invalid archive record type.');
        }

        return self::MODEL_MAP[$type];
    }

    private function checkPermanentDeleteBlockers(string $type, Model $record): ?string
    {
        if ($type === 'operator') {
            if (Franchise::withTrashed()->where('operator_id', $record->id)->exists()) {
                return 'Cannot permanently delete this operator because they are still linked to one or more franchises. Permanently delete or unlink those franchises first.';
            }
            if (MtopApplication::where('operator_id', $record->id)->exists()) {
                return 'Cannot permanently delete this operator because they have existing MTOP application or permit records.';
            }
        }

        if ($type === 'vehicle') {
            if (Franchise::withTrashed()->where('vehicle_id', $record->id)->exists()) {
                return 'Cannot permanently delete this vehicle because it is still linked to one or more franchises. Permanently delete or unlink those franchises first.';
            }
            if (MtopApplication::where('vehicle_id', $record->id)->exists()) {
                return 'Cannot permanently delete this vehicle because it has existing MTOP application or permit records.';
            }
        }

        if ($type === 'franchise') {
            if (MtopApplication::where('franchise_id', $record->id)->exists()) {
                return 'Cannot permanently delete this franchise because it has existing MTOP application or permit records.';
            }
        }

        return null;
    }

    private function queryDrivers(string $search)
    {
        $query = Driver::onlyTrashed();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('driver_id', 'like', "%{$search}%")
                    ->orWhere('driver_id_number', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('license_number', 'like', "%{$search}%")
                    ->orWhere('toda_association', 'like', "%{$search}%");
            });
        }

        return $query->orderByDesc('deleted_at');
    }

    private function queryOperators(string $search)
    {
        $query = Operator::onlyTrashed();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('operator_id', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('contact_number', 'like', "%{$search}%")
                    ->orWhere('toda_association', 'like', "%{$search}%");
            });
        }

        return $query->orderByDesc('deleted_at');
    }

    private function queryVehicles(string $search)
    {
        $query = Vehicle::onlyTrashed()->with([
            'driver' => fn ($q) => $q->withTrashed(),
            'operator' => fn ($q) => $q->withTrashed(),
        ]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('vehicle_id', 'like', "%{$search}%")
                    ->orWhere('plate_number', 'like', "%{$search}%")
                    ->orWhere('franchise_number', 'like', "%{$search}%")
                    ->orWhere('make', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%");
            });
        }

        return $query->orderByDesc('deleted_at');
    }

    private function queryFranchises(string $search)
    {
        $query = Franchise::onlyTrashed()->with([
            'operator' => fn ($q) => $q->withTrashed(),
            'vehicle' => fn ($q) => $q->withTrashed(),
        ]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('franchise_number', 'like', "%{$search}%")
                    ->orWhereHas('operator', function ($sub) use ($search) {
                        $sub->withTrashed()
                            ->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('vehicle', function ($sub) use ($search) {
                        $sub->withTrashed()
                            ->where('plate_number', 'like', "%{$search}%");
                    });
            });
        }

        return $query->orderByDesc('deleted_at');
    }

    private function paginateQuery($query, Request $request, callable $formatter): LengthAwarePaginator
    {
        $paginator = $query->paginate(self::PER_PAGE)->withQueryString();
        $paginator->setCollection($paginator->getCollection()->map($formatter));

        return $paginator;
    }

    private function paginateAll(string $search, Request $request): LengthAwarePaginator
    {
        $items = collect()
            ->concat($this->queryDrivers($search)->get()->map(fn (Driver $d) => $this->formatDriver($d)))
            ->concat($this->queryOperators($search)->get()->map(fn (Operator $o) => $this->formatOperator($o)))
            ->concat($this->queryVehicles($search)->get()->map(fn (Vehicle $v) => $this->formatVehicle($v)))
            ->concat($this->queryFranchises($search)->get()->map(fn (Franchise $f) => $this->formatFranchise($f)))
            ->sortByDesc(fn (array $item) => $item['deleted_at_timestamp'])
            ->values();

        $page = max(1, (int) $request->query('page', 1));
        $slice = $items->slice(($page - 1) * self::PER_PAGE, self::PER_PAGE)->values();

        return new LengthAwarePaginator($slice, $items->count(), self::PER_PAGE, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);
    }

    private function formatDriver(Driver $driver): array
    {
        return [
            'id' => $driver->id,
            'type' => 'driver',
            'type_label' => 'Driver',
            'badge_class' => 'bg-primary-subtle text-primary',
            'icon' => 'bi-person-vcard',
            'identifier' => $driver->driver_id,
            'title' => trim($driver->first_name . ' ' . $driver->last_name),
            'subtitle' => 'License: ' . ($driver->license_number ?: 'N/A'),
            'details' => trim(implode(' • ', array_filter([
                $driver->toda_association,
                $driver->contact_number,
                $driver->license_expiration ? 'Exp: ' . \Carbon\Carbon::parse($driver->license_expiration)->format('M d, Y') : null,
            ]))),
            'deleted_at' => $driver->deleted_at?->format('M d, Y h:i A') ?? 'N/A',
            'deleted_at_timestamp' => $driver->deleted_at?->timestamp ?? 0,
        ];
    }

    private function formatOperator(Operator $operator): array
    {
        return [
            'id' => $operator->id,
            'type' => 'operator',
            'type_label' => 'Operator',
            'badge_class' => 'bg-info-subtle text-info',
            'icon' => 'bi-person-badge',
            'identifier' => $operator->operator_id,
            'title' => trim($operator->first_name . ' ' . $operator->last_name),
            'subtitle' => $operator->toda_association ?: 'No TODA',
            'details' => trim(implode(' • ', array_filter([
                $operator->contact_number,
                $operator->email,
                $operator->address,
            ]))),
            'deleted_at' => $operator->deleted_at?->format('M d, Y h:i A') ?? 'N/A',
            'deleted_at_timestamp' => $operator->deleted_at?->timestamp ?? 0,
        ];
    }

    private function formatVehicle(Vehicle $vehicle): array
    {
        $owner = $vehicle->operator
            ? trim($vehicle->operator->first_name . ' ' . $vehicle->operator->last_name)
            : ($vehicle->driver ? trim($vehicle->driver->first_name . ' ' . $vehicle->driver->last_name) : 'Unassigned');

        return [
            'id' => $vehicle->id,
            'type' => 'vehicle',
            'type_label' => 'Vehicle',
            'badge_class' => 'bg-secondary-subtle text-secondary',
            'icon' => 'bi-car-front',
            'identifier' => $vehicle->vehicle_id,
            'title' => 'Plate: ' . $vehicle->plate_number,
            'subtitle' => trim(($vehicle->make ?? '') . ' ' . ($vehicle->model ?? '')) ?: 'Vehicle Record',
            'details' => trim(implode(' • ', array_filter([
                'Owner/Driver: ' . $owner,
                $vehicle->franchise_number ? 'Franchise: ' . $vehicle->franchise_number : null,
                $vehicle->registration_expiration ? 'Reg Exp: ' . $vehicle->registration_expiration->format('M d, Y') : null,
            ]))),
            'deleted_at' => $vehicle->deleted_at?->format('M d, Y h:i A') ?? 'N/A',
            'deleted_at_timestamp' => $vehicle->deleted_at?->timestamp ?? 0,
        ];
    }

    private function formatFranchise(Franchise $franchise): array
    {
        $operatorName = $franchise->operator
            ? trim($franchise->operator->first_name . ' ' . $franchise->operator->last_name)
            : 'N/A';

        return [
            'id' => $franchise->id,
            'type' => 'franchise',
            'type_label' => 'Franchise',
            'badge_class' => 'bg-warning-subtle text-warning',
            'icon' => 'bi-file-earmark-text',
            'identifier' => $franchise->franchise_number,
            'title' => 'Operator: ' . $operatorName,
            'subtitle' => $franchise->vehicle ? 'Plate: ' . $franchise->vehicle->plate_number : 'No Vehicle Linked',
            'details' => trim(implode(' • ', array_filter([
                $franchise->franchise_date ? 'Issued: ' . $franchise->franchise_date->format('M d, Y') : null,
                $franchise->expiration_date ? 'Expires: ' . $franchise->expiration_date->format('M d, Y') : null,
                'Status: ' . ucfirst($franchise->status),
            ]))),
            'deleted_at' => $franchise->deleted_at?->format('M d, Y h:i A') ?? 'N/A',
            'deleted_at_timestamp' => $franchise->deleted_at?->timestamp ?? 0,
        ];
    }

    private function describeRecord(string $type, Model $record): string
    {
        return match ($type) {
            'driver' => "Driver {$record->first_name} {$record->last_name} ({$record->driver_id})",
            'operator' => "Operator {$record->first_name} {$record->last_name} ({$record->operator_id})",
            'vehicle' => "Vehicle {$record->plate_number} ({$record->vehicle_id})",
            'franchise' => "Franchise {$record->franchise_number}",
            default => 'Record',
        };
    }
}
