<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\Franchise;
use App\Models\MtopApplication;
use App\Models\MtopDocument;
use App\Models\MtopPermit;
use App\Models\Operator;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class MtopApplicationController extends Controller
{
    /**
     * Display MTOP applications listing with search, filter, and statistics.
     */
    public function index(Request $request)
    {
        Gate::authorize('viewAny', MtopApplication::class);

        $today = now()->toDateString();
        $warningDate = now()->addDays(30)->toDateString();

        $stats = [
            'total' => MtopApplication::count(),
            'pending' => MtopApplication::where('status', 'pending')->count(),
            'approved' => MtopApplication::where('status', 'approved')->count(),
            'rejected' => MtopApplication::where('status', 'rejected')->count(),
            'expiring_soon' => MtopApplication::where('status', 'approved')
                ->whereBetween('expiration_date', [$today, $warningDate])
                ->count(),
        ];

        $query = MtopApplication::with(['operator', 'driver', 'vehicle', 'franchise', 'documents', 'permit']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('application_number', 'like', "%{$search}%")
                    ->orWhere('mtop_number', 'like', "%{$search}%")
                    ->orWhere('franchise_number', 'like', "%{$search}%")
                    ->orWhere('plate_number', 'like', "%{$search}%")
                    ->orWhere('operator_name', 'like', "%{$search}%")
                    ->orWhere('driver_name', 'like', "%{$search}%")
                    ->orWhere('operating_zone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('application_type') && $request->input('application_type') !== 'all') {
            $query->where('application_type', $request->input('application_type'));
        }

        if ($request->filled('validity') && $request->input('validity') !== 'all') {
            $validity = $request->input('validity');
            if ($validity === 'active') {
                $query->where('status', 'approved')->where('expiration_date', '>', $warningDate);
            } elseif ($validity === 'expiring_soon') {
                $query->where('status', 'approved')->whereBetween('expiration_date', [$today, $warningDate]);
            } elseif ($validity === 'expired') {
                $query->where('status', 'approved')->where('expiration_date', '<', $today);
            }
        }

        $applications = $query->orderByDesc('id')->paginate(10)->withQueryString();

        return view('mtop.index', compact('applications', 'stats'));
    }

    /**
     * Show the form for creating a new MTOP application.
     */
    public function create(Request $request)
    {
        Gate::authorize('create', MtopApplication::class);

        $operators = Operator::orderBy('last_name')->orderBy('first_name')->get();
        $drivers = Driver::orderBy('last_name')->orderBy('first_name')->get();
        $vehicles = Vehicle::with(['operator', 'driver'])->orderBy('plate_number')->get();
        $franchises = Franchise::with(['operator', 'vehicle.driver'])->orderByDesc('id')->get();

        $suggestedApplicationNumber = MtopApplication::generateApplicationNumber();
        $suggestedMtopNumber = MtopApplication::generateMtopNumber();

        $renewalSource = null;
        if ($request->filled('renewal_from')) {
            $renewalSource = MtopApplication::with(['operator', 'driver', 'vehicle', 'franchise'])
                ->find($request->input('renewal_from'));
        }

        return view('mtop.create', [
            'operators' => $operators,
            'drivers' => $drivers,
            'vehicles' => $vehicles,
            'franchises' => $franchises,
            'suggestedApplicationNumber' => $suggestedApplicationNumber,
            'suggestedMtopNumber' => $suggestedMtopNumber,
            'renewalSource' => $renewalSource,
            'lookupData' => $this->buildLookupPayload($operators, $drivers, $vehicles, $franchises),
        ]);
    }

    /**
     * Store a newly created MTOP application as Pending.
     */
    public function store(Request $request)
    {
        Gate::authorize('create', MtopApplication::class);

        $validated = $this->validateApplicationRequest($request, isCreate: true);
        $isOperatorDriver = $request->boolean('is_operator_driver');

        $application = DB::transaction(function () use ($request, $validated, $isOperatorDriver) {
            $operator = Operator::findOrFail($validated['operator_id']);
            $vehicle = Vehicle::findOrFail($validated['vehicle_id']);
            $franchise = Franchise::findOrFail($validated['franchise_id']);

            // Automatically link previous approved MTOP when application is a renewal
            $previousApplicationId = $request->input('previous_mtop_application_id');
            if ($validated['application_type'] === 'renewal' && empty($previousApplicationId)) {
                $previousApplicationId = MtopApplication::where('franchise_id', $franchise->id)
                    ->where('status', 'approved')
                    ->orderByDesc('id')
                    ->value('id');
            }

            // Enrich existing operator/vehicle records safely without overwriting existing values unnecessarily
            $this->enrichExistingRecords($operator, $vehicle, $validated);

            $application = MtopApplication::create([
                'application_number' => $validated['application_number'] ?? MtopApplication::generateApplicationNumber(),
                'operator_id' => $operator->id,
                'driver_id' => $validated['driver_id'] ?? null,
                'vehicle_id' => $vehicle->id,
                'franchise_id' => $franchise->id,
                'previous_mtop_application_id' => $previousApplicationId ?: null,
                'is_operator_driver' => $isOperatorDriver,

                // Section A: Operator Information
                'operator_name' => $validated['operator_name'],
                'operator_birthdate' => $validated['operator_birthdate'] ?? null,
                'operator_gender' => $validated['operator_gender'] ?? null,
                'operator_address' => $validated['operator_address'],
                'operator_barangay' => $validated['operator_barangay'] ?? null,
                'operator_contact_number' => $validated['operator_contact_number'],
                'toda_association' => $validated['toda_association'] ?? null,

                // Section B: Driver Information
                'driver_name' => $validated['driver_name'],
                'driver_license_number' => $validated['driver_license_number'],
                'driver_contact_number' => $validated['driver_contact_number'],
                'driver_address' => $validated['driver_address'],

                // Section C: Vehicle Information
                'plate_number' => $validated['plate_number'],
                'body_number' => $validated['body_number'] ?? null,
                'make_model' => $validated['make_model'],
                'year_model' => $validated['year_model'] ?? null,
                'engine_number' => $validated['engine_number'] ?? null,
                'chassis_number' => $validated['chassis_number'] ?? null,
                'or_number' => $validated['or_number'] ?? null,
                'cr_number' => $validated['cr_number'] ?? null,
                'insurance_expiration' => $validated['insurance_expiration'] ?? null,

                // Section D: Franchise & MTOP Information
                'franchise_number' => $validated['franchise_number'],
                'mtop_number' => $validated['mtop_number'],
                'operating_zone' => $validated['operating_zone'],
                'date_issued' => $validated['date_issued'],
                'expiration_date' => $validated['expiration_date'],
                'application_type' => $validated['application_type'],

                // Workflow step 5: Always save new applications as Pending
                'status' => 'pending',
                'submitted_by' => auth()->id(),
            ]);

            $this->handleDocumentUploads($request, $application);

            return $application;
        });

        return redirect()->route('mtop.show', $application->id)
            ->with('success', "MTOP Application {$application->application_number} saved as Pending and ready for review.");
    }

    /**
     * Display the specified MTOP application, documents, and review actions.
     */
    public function show(MtopApplication $mtop)
    {
        Gate::authorize('view', $mtop);

        $mtop->load([
            'operator',
            'driver',
            'vehicle',
            'franchise',
            'previousApplication',
            'permit.registeredBy',
            'documents.verifiedBy',
            'submittedBy',
            'reviewedBy',
        ]);

        return view('mtop.show', ['application' => $mtop]);
    }

    /**
     * Show the form for editing the specified MTOP application.
     */
    public function edit(MtopApplication $mtop)
    {
        Gate::authorize('update', $mtop);

        $mtop->load(['documents', 'operator', 'driver', 'vehicle', 'franchise']);

        $operators = Operator::orderBy('last_name')->orderBy('first_name')->get();
        $drivers = Driver::orderBy('last_name')->orderBy('first_name')->get();
        $vehicles = Vehicle::with(['operator', 'driver'])->orderBy('plate_number')->get();
        $franchises = Franchise::with(['operator', 'vehicle.driver'])->orderByDesc('id')->get();

        return view('mtop.edit', [
            'application' => $mtop,
            'operators' => $operators,
            'drivers' => $drivers,
            'vehicles' => $vehicles,
            'franchises' => $franchises,
            'lookupData' => $this->buildLookupPayload($operators, $drivers, $vehicles, $franchises),
        ]);
    }

    /**
     * Update the specified MTOP application and keep synchronized with any registered permit.
     */
    public function update(Request $request, MtopApplication $mtop)
    {
        Gate::authorize('update', $mtop);

        $validated = $this->validateApplicationRequest($request, isCreate: false, existingApplication: $mtop);
        $isOperatorDriver = $request->boolean('is_operator_driver');

        DB::transaction(function () use ($request, $mtop, $validated, $isOperatorDriver) {
            $operator = Operator::findOrFail($validated['operator_id']);
            $vehicle = Vehicle::findOrFail($validated['vehicle_id']);
            $franchise = Franchise::findOrFail($validated['franchise_id']);

            $this->enrichExistingRecords($operator, $vehicle, $validated);

            $mtop->update([
                'operator_id' => $operator->id,
                'driver_id' => $validated['driver_id'] ?? null,
                'vehicle_id' => $vehicle->id,
                'franchise_id' => $franchise->id,
                'is_operator_driver' => $isOperatorDriver,

                'operator_name' => $validated['operator_name'],
                'operator_birthdate' => $validated['operator_birthdate'] ?? null,
                'operator_gender' => $validated['operator_gender'] ?? null,
                'operator_address' => $validated['operator_address'],
                'operator_barangay' => $validated['operator_barangay'] ?? null,
                'operator_contact_number' => $validated['operator_contact_number'],
                'toda_association' => $validated['toda_association'] ?? null,

                'driver_name' => $validated['driver_name'],
                'driver_license_number' => $validated['driver_license_number'],
                'driver_contact_number' => $validated['driver_contact_number'],
                'driver_address' => $validated['driver_address'],

                'plate_number' => $validated['plate_number'],
                'body_number' => $validated['body_number'] ?? null,
                'make_model' => $validated['make_model'],
                'year_model' => $validated['year_model'] ?? null,
                'engine_number' => $validated['engine_number'] ?? null,
                'chassis_number' => $validated['chassis_number'] ?? null,
                'or_number' => $validated['or_number'] ?? null,
                'cr_number' => $validated['cr_number'] ?? null,
                'insurance_expiration' => $validated['insurance_expiration'] ?? null,

                'franchise_number' => $validated['franchise_number'],
                'mtop_number' => $validated['mtop_number'],
                'operating_zone' => $validated['operating_zone'],
                'date_issued' => $validated['date_issued'],
                'expiration_date' => $validated['expiration_date'],
                'application_type' => $validated['application_type'],
            ]);

            // Keep registered MTOP permit automatically synchronized if application is already approved
            if ($mtop->status === 'approved' && $mtop->permit) {
                $mtop->permit->update([
                    'operator_id' => $operator->id,
                    'driver_id' => $validated['driver_id'] ?? null,
                    'vehicle_id' => $vehicle->id,
                    'franchise_id' => $franchise->id,
                    'mtop_number' => $validated['mtop_number'],
                    'franchise_number' => $validated['franchise_number'],
                    'operating_zone' => $validated['operating_zone'],
                    'date_issued' => $validated['date_issued'],
                    'expiration_date' => $validated['expiration_date'],
                    'permit_type' => $validated['application_type'],
                ]);
            }

            $this->handleDocumentUploads($request, $mtop);
        });

        return redirect()->route('mtop.show', $mtop->id)
            ->with('success', "MTOP Application {$mtop->application_number} updated successfully.");
    }

    /**
     * Approve a pending MTOP application and register the MTOP permit inside a transaction.
     */
    public function approve(Request $request, MtopApplication $mtop)
    {
        Gate::authorize('approve', $mtop);

        $request->validate([
            'review_remarks' => 'nullable|string|max:1000',
        ]);

        try {
            DB::transaction(function () use ($request, $mtop) {
                $lockedApp = MtopApplication::whereKey($mtop->id)->lockForUpdate()->firstOrFail();

                if ($lockedApp->status === 'approved') {
                    throw new \RuntimeException('This MTOP application is already approved.');
                }

                $mtopNumber = $lockedApp->mtop_number ?: MtopApplication::generateMtopNumber();

                $lockedApp->update([
                    'mtop_number' => $mtopNumber,
                    'status' => 'approved',
                    'reviewed_by' => auth()->id(),
                    'reviewed_at' => now(),
                    'approved_at' => now(),
                    'rejected_at' => null,
                    'review_remarks' => $request->input('review_remarks'),
                ]);

                // Supersede previous registered MTOP permits for this franchise while preserving history
                MtopPermit::where('franchise_id', $lockedApp->franchise_id)
                    ->where('status', 'registered')
                    ->update(['status' => 'superseded']);

                // Register the new/renewed MTOP permit
                MtopPermit::updateOrCreate(
                    ['mtop_application_id' => $lockedApp->id],
                    [
                        'operator_id' => $lockedApp->operator_id,
                        'driver_id' => $lockedApp->driver_id,
                        'vehicle_id' => $lockedApp->vehicle_id,
                        'franchise_id' => $lockedApp->franchise_id,
                        'mtop_number' => $mtopNumber,
                        'franchise_number' => $lockedApp->franchise_number,
                        'operating_zone' => $lockedApp->operating_zone,
                        'date_issued' => $lockedApp->date_issued,
                        'expiration_date' => $lockedApp->expiration_date,
                        'permit_type' => $lockedApp->application_type,
                        'status' => 'registered',
                        'registered_by' => auth()->id(),
                        'registered_at' => now(),
                    ]
                );
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('mtop.show', $mtop->id)
            ->with('success', "MTOP Application {$mtop->application_number} has been approved and the MTOP Permit ({$mtop->fresh()->mtop_number}) is now registered.");
    }

    /**
     * Reject a pending MTOP application inside a transaction.
     */
    public function reject(Request $request, MtopApplication $mtop)
    {
        Gate::authorize('reject', $mtop);

        $request->validate([
            'review_remarks' => 'required|string|max:1000',
        ]);

        try {
            DB::transaction(function () use ($request, $mtop) {
                $lockedApp = MtopApplication::whereKey($mtop->id)->lockForUpdate()->firstOrFail();

                if ($lockedApp->status === 'approved') {
                    throw new \RuntimeException('Approved MTOP applications cannot be rejected.');
                }

                $lockedApp->update([
                    'status' => 'rejected',
                    'reviewed_by' => auth()->id(),
                    'reviewed_at' => now(),
                    'rejected_at' => now(),
                    'review_remarks' => $request->input('review_remarks'),
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('mtop.show', $mtop->id)
            ->with('success', "MTOP Application {$mtop->application_number} has been marked as Rejected.");
    }

    /**
     * Render a clean A4-sized printable MTOP application form.
     */
    public function print(MtopApplication $mtop)
    {
        Gate::authorize('view', $mtop);

        $mtop->load([
            'operator',
            'driver',
            'vehicle',
            'franchise',
            'documents.verifiedBy',
            'submittedBy',
            'reviewedBy',
            'permit',
        ]);

        return view('mtop.print', ['application' => $mtop]);
    }

    /**
     * Preview an uploaded MTOP document securely (Admin only, inline).
     */
    public function previewDocument(MtopDocument $document)
    {
        Gate::authorize('view', $document->application);

        if (!Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'Document file not found.');
        }

        $safeName = basename($document->original_name);

        return Storage::disk('local')->response($document->file_path, $safeName, [
            'Content-Type' => $document->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="' . $safeName . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Download an uploaded MTOP document securely (Admin only).
     */
    public function downloadDocument(MtopDocument $document)
    {
        Gate::authorize('view', $document->application);

        if (!Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'Document file not found.');
        }

        return Storage::disk('local')->download($document->file_path, basename($document->original_name));
    }

    /**
     * Verify or unverify an uploaded MTOP document.
     */
    public function verifyDocument(Request $request, MtopDocument $document)
    {
        Gate::authorize('update', $document->application);

        $request->validate([
            'is_verified' => 'required|boolean',
            'verification_remarks' => 'nullable|string|max:500',
        ]);

        $verified = $request->boolean('is_verified');

        $document->update([
            'is_verified' => $verified,
            'verified_by' => $verified ? auth()->id() : null,
            'verified_at' => $verified ? now() : null,
            'verification_remarks' => $request->input('verification_remarks'),
        ]);

        $label = $document->type_label;
        $stateText = $verified ? 'verified' : 'marked as unverified';

        return back()->with('success', "{$label} has been {$stateText}.");
    }

    /**
     * Remove a pending or rejected application and its uploaded documents.
     */
    public function destroy(MtopApplication $mtop)
    {
        Gate::authorize('delete', $mtop);

        if ($mtop->status === 'approved') {
            return back()->with('error', 'Approved MTOP applications with registered permits cannot be deleted to preserve historical permit records.');
        }

        DB::transaction(function () use ($mtop) {
            foreach ($mtop->documents as $doc) {
                if (Storage::disk('local')->exists($doc->file_path)) {
                    Storage::disk('local')->delete($doc->file_path);
                }
            }
            $mtop->delete();
        });

        return redirect()->route('mtop.index')
            ->with('success', "MTOP Application {$mtop->application_number} has been deleted.");
    }

    /**
     * Validate request inputs for creating or updating an MTOP application.
     */
    protected function validateApplicationRequest(
        Request $request,
        bool $isCreate,
        ?MtopApplication $existingApplication = null
    ): array {
        $existingDocs = $existingApplication
            ? $existingApplication->documents->keyBy('document_type')
            : collect();

        $rules = [
            'operator_id' => 'required|exists:operators,id',
            'is_operator_driver' => 'nullable|boolean',
            'driver_id' => 'nullable|required_unless:is_operator_driver,1|exists:drivers,id',
            'vehicle_id' => 'required|exists:vehicles,id',
            'franchise_id' => 'required|exists:franchises,id',
            'previous_mtop_application_id' => 'nullable|exists:mtop_applications,id',

            // Section A: Operator Information
            'operator_name' => 'required|string|max:255',
            'operator_birthdate' => 'required|date',
            'operator_gender' => 'required|in:Male,Female,Other',
            'operator_address' => 'required|string|max:255',
            'operator_barangay' => 'required|string|max:150',
            'operator_contact_number' => 'required|string|max:30',
            'toda_association' => 'required|string|max:255',

            // Section B: Driver Information
            'driver_name' => 'required|string|max:255',
            'driver_license_number' => 'required|string|max:100',
            'driver_contact_number' => 'required|string|max:30',
            'driver_address' => 'required|string|max:255',

            // Section C: Vehicle Information
            'plate_number' => 'required|string|max:50',
            'body_number' => 'nullable|string|max:100',
            'make_model' => 'required|string|max:255',
            'year_model' => 'nullable|string|max:20',
            'engine_number' => 'nullable|string|max:255',
            'chassis_number' => 'nullable|string|max:255',
            'or_number' => 'nullable|string|max:100',
            'cr_number' => 'nullable|string|max:100',
            'insurance_expiration' => 'nullable|date',

            // Section D: Franchise and MTOP Information
            'franchise_number' => 'required|string|max:100',
            'mtop_number' => 'required|string|max:100',
            'operating_zone' => 'required|string|max:255',
            'date_issued' => 'required|date',
            'expiration_date' => 'required|date|after_or_equal:date_issued',
            'application_type' => 'required|in:new,renewal',
        ];

        if ($isCreate) {
            $rules['application_number'] = 'nullable|string|max:100|unique:mtop_applications,application_number';
        }

        // Section E: Required Documents
        $hasRoadworthiness = $existingDocs->has('certificate_of_roadworthiness');
        $hasFranchiseCert = $existingDocs->has('certificate_of_franchise');
        $hasPrevMtop = $existingDocs->has('previous_mtop');

        $rules['certificate_of_roadworthiness'] = ($isCreate || !$hasRoadworthiness ? 'required' : 'nullable') . '|file|mimes:pdf,jpg,jpeg,png|max:5120';
        $rules['certificate_of_franchise'] = ($isCreate || !$hasFranchiseCert ? 'required' : 'nullable') . '|file|mimes:pdf,jpg,jpeg,png|max:5120';
        $rules['previous_mtop'] = (($isCreate || !$hasPrevMtop) && $request->input('application_type') === 'renewal' ? 'required' : 'nullable') . '|file|mimes:pdf,jpg,jpeg,png|max:5120';

        return $request->validate($rules, [
            'driver_id.required_unless' => 'Please select an existing Driver or check "Operator is also the driver".',
            'previous_mtop.required' => 'The Previous MTOP document is required for renewal applications.',
        ]);
    }

    /**
     * Store uploaded documents securely in private storage.
     */
    protected function handleDocumentUploads(Request $request, MtopApplication $application): void
    {
        foreach (array_keys(MtopDocument::TYPES) as $type) {
            if (!$request->hasFile($type)) {
                continue;
            }

            $file = $request->file($type);
            $path = $file->store("mtop_documents/{$application->id}", 'local');

            $existing = MtopDocument::where('mtop_application_id', $application->id)
                ->where('document_type', $type)
                ->first();

            if ($existing && Storage::disk('local')->exists($existing->file_path)) {
                Storage::disk('local')->delete($existing->file_path);
            }

            MtopDocument::updateOrCreate(
                [
                    'mtop_application_id' => $application->id,
                    'document_type' => $type,
                ],
                [
                    'original_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'mime_type' => $file->getClientMimeType(),
                    'file_size' => $file->getSize(),
                    'is_verified' => false,
                    'verified_by' => null,
                    'verified_at' => null,
                    'verification_remarks' => null,
                ]
            );
        }
    }

    /**
     * Enrich existing operator/vehicle records with missing MTOP metadata without duplicating records.
     */
    protected function enrichExistingRecords(Operator $operator, Vehicle $vehicle, array $validated): void
    {
        $operatorUpdates = [];
        if (empty($operator->birthdate) && !empty($validated['operator_birthdate'])) {
            $operatorUpdates['birthdate'] = $validated['operator_birthdate'];
        }
        if (empty($operator->gender) && !empty($validated['operator_gender'])) {
            $operatorUpdates['gender'] = $validated['operator_gender'];
        }
        if (empty($operator->barangay) && !empty($validated['operator_barangay'])) {
            $operatorUpdates['barangay'] = $validated['operator_barangay'];
        }
        if (!empty($operatorUpdates)) {
            $operator->update($operatorUpdates);
        }

        $vehicleUpdates = [];
        foreach (['body_number', 'year_model', 'or_number', 'cr_number', 'insurance_expiration'] as $field) {
            if (empty($vehicle->{$field}) && !empty($validated[$field])) {
                $vehicleUpdates[$field] = $validated[$field];
            }
        }
        if (!empty($vehicleUpdates)) {
            $vehicle->update($vehicleUpdates);
        }
    }

    /**
     * Build lookup JSON payload for auto-filling form sections from existing database records.
     */
    protected function buildLookupPayload($operators, $drivers, $vehicles, $franchises): array
    {
        return [
            'operators' => $operators->mapWithKeys(fn ($op) => [
                $op->id => [
                    'id' => $op->id,
                    'operator_id' => $op->operator_id,
                    'full_name' => trim($op->first_name . ' ' . ($op->middle_name ? $op->middle_name . ' ' : '') . $op->last_name),
                    'birthdate' => $op->birthdate ? $op->birthdate->format('Y-m-d') : '',
                    'gender' => $op->gender ?? '',
                    'address' => $op->address ?? '',
                    'barangay' => $op->barangay ?? '',
                    'contact_number' => $op->contact_number ?? '',
                    'toda_association' => $op->toda_association ?? '',
                ],
            ]),
            'drivers' => $drivers->mapWithKeys(fn ($drv) => [
                $drv->id => [
                    'id' => $drv->id,
                    'driver_id' => $drv->driver_id,
                    'full_name' => trim($drv->first_name . ' ' . ($drv->middle_name ? $drv->middle_name . ' ' : '') . $drv->last_name),
                    'license_number' => $drv->license_number ?? '',
                    'contact_number' => $drv->contact_number ?? '',
                    'address' => $drv->address ?? '',
                ],
            ]),
            'vehicles' => $vehicles->mapWithKeys(fn ($veh) => [
                $veh->id => [
                    'id' => $veh->id,
                    'vehicle_id' => $veh->vehicle_id,
                    'plate_number' => $veh->plate_number ?? '',
                    'body_number' => $veh->body_number ?? '',
                    'make_model' => trim(($veh->make ?? '') . ' ' . ($veh->model ?? '')),
                    'year_model' => $veh->year_model ?? '',
                    'engine_number' => $veh->motor_number ?? '',
                    'chassis_number' => $veh->chassis_number ?? '',
                    'or_number' => $veh->or_number ?? '',
                    'cr_number' => $veh->cr_number ?? '',
                    'insurance_expiration' => $veh->insurance_expiration ? $veh->insurance_expiration->format('Y-m-d') : '',
                    'operator_id' => $veh->operator_id,
                    'driver_id' => $veh->driver_id,
                ],
            ]),
            'franchises' => $franchises->mapWithKeys(fn ($fr) => [
                $fr->id => [
                    'id' => $fr->id,
                    'franchise_number' => $fr->franchise_number,
                    'operator_id' => $fr->operator_id,
                    'vehicle_id' => $fr->vehicle_id,
                    'driver_id' => $fr->vehicle?->driver_id,
                    'date_issued' => $fr->franchise_date ? $fr->franchise_date->format('Y-m-d') : now()->toDateString(),
                    'expiration_date' => $fr->expiration_date ? $fr->expiration_date->format('Y-m-d') : now()->addYear()->toDateString(),
                ],
            ]),
        ];
    }
}

