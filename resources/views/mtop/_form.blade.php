@php
    $isEdit = isset($application);
    $renewal = $renewalSource ?? null;

    $selectedOperatorId = old('operator_id', $application->operator_id ?? ($renewal->operator_id ?? ''));
    $selectedDriverId = old('driver_id', $application->driver_id ?? ($renewal->driver_id ?? ''));
    $selectedVehicleId = old('vehicle_id', $application->vehicle_id ?? ($renewal->vehicle_id ?? ''));
    $selectedFranchiseId = old('franchise_id', $application->franchise_id ?? ($renewal->franchise_id ?? ''));

    $isOpDriver = old('is_operator_driver', $application->is_operator_driver ?? ($renewal->is_operator_driver ?? false));
    $appType = old('application_type', $application->application_type ?? ($renewal ? 'renewal' : 'new'));

    $existingDocs = $isEdit ? $application->documents->keyBy('document_type') : collect();
@endphp

@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert" style="border-left: 4px solid #dc3545;">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <strong>Please review the following errors:</strong>
        <ul class="mb-0 ps-3 mt-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if($renewal)
    <input type="hidden" name="previous_mtop_application_id" value="{{ $renewal->id }}">
    <div class="alert alert-info mb-4" style="border-left: 4px solid #0b2342;">
        <i class="bi bi-arrow-repeat me-2"></i>
        <strong>Renewal Application:</strong> Pre-filled from previous MTOP Permit <code>{{ $renewal->mtop_number }}</code> ({{ $renewal->application_number }}).
    </div>
@endif

{{-- EXISTING RECORD LINKING PANEL --}}
<div class="mb-4 p-4 rounded border bg-light">
    <h6 class="text-uppercase mb-2" style="font-size: 11px; font-weight: 700; letter-spacing: 0.5px; color: #0b2342;">
        <i class="bi bi-link-45deg me-1"></i> Select Existing System Records (Reuses Existing Data)
    </h6>
    <p class="text-muted small mb-3">
        Select an existing Franchise, Operator, Driver, and Vehicle record to automatically populate the application fields without creating duplicate records.
    </p>
    <div class="row g-3">
        <div class="col-md-6">
            <label for="franchise_id" class="form-label fw-semibold">Existing Franchise Record <span class="text-danger">*</span></label>
            <select name="franchise_id" id="franchise_id" class="form-select @error('franchise_id') is-invalid @enderror" required>
                <option value="">-- Select Franchise --</option>
                @foreach($franchises as $fr)
                    <option value="{{ $fr->id }}" {{ (string)$selectedFranchiseId === (string)$fr->id ? 'selected' : '' }}>
                        {{ $fr->franchise_number }} — {{ $fr->operator?->first_name }} {{ $fr->operator?->last_name }} ({{ $fr->vehicle?->plate_number ?? 'No Plate' }})
                    </option>
                @endforeach
            </select>
            @error('franchise_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label for="operator_id" class="form-label fw-semibold">Existing Operator Record <span class="text-danger">*</span></label>
            <select name="operator_id" id="operator_id" class="form-select @error('operator_id') is-invalid @enderror" required>
                <option value="">-- Select Operator --</option>
                @foreach($operators as $op)
                    <option value="{{ $op->id }}" {{ (string)$selectedOperatorId === (string)$op->id ? 'selected' : '' }}>
                        {{ $op->operator_id }} — {{ $op->first_name }} {{ $op->last_name }} ({{ $op->toda_association ?? 'No TODA' }})
                    </option>
                @endforeach
            </select>
            @error('operator_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label for="driver_id" class="form-label fw-semibold">Existing Driver Record <span id="driverRequiredStar" class="text-danger">{{ $isOpDriver ? '' : '*' }}</span></label>
            <select name="driver_id" id="driver_id" class="form-select @error('driver_id') is-invalid @enderror">
                <option value="">-- Select Driver --</option>
                @foreach($drivers as $drv)
                    <option value="{{ $drv->id }}" {{ (string)$selectedDriverId === (string)$drv->id ? 'selected' : '' }}>
                        {{ $drv->driver_id }} — {{ $drv->first_name }} {{ $drv->last_name }} ({{ $drv->license_number }})
                    </option>
                @endforeach
            </select>
            @error('driver_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label for="vehicle_id" class="form-label fw-semibold">Existing Vehicle Record <span class="text-danger">*</span></label>
            <select name="vehicle_id" id="vehicle_id" class="form-select @error('vehicle_id') is-invalid @enderror" required>
                <option value="">-- Select Vehicle --</option>
                @foreach($vehicles as $veh)
                    <option value="{{ $veh->id }}" {{ (string)$selectedVehicleId === (string)$veh->id ? 'selected' : '' }}>
                        {{ $veh->plate_number }} — {{ $veh->make }} {{ $veh->model }} ({{ $veh->vehicle_id }})
                    </option>
                @endforeach
            </select>
            @error('vehicle_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>

{{-- SECTION A: OPERATOR INFORMATION --}}
<div class="mb-4">
    <h6 class="text-uppercase border-bottom pb-2 mb-3" style="font-size: 12px; font-weight: 700; letter-spacing: 0.5px; color: #0b2342;">
        A. Operator Information
    </h6>
    <div class="row g-3">
        <div class="col-md-6">
            <label for="operator_name" class="form-label">Full Name <span class="text-danger">*</span></label>
            <input type="text" name="operator_name" id="operator_name" class="form-control @error('operator_name') is-invalid @enderror" value="{{ old('operator_name', $application->operator_name ?? ($renewal->operator_name ?? '')) }}" required>
            @error('operator_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-3">
            <label for="operator_birthdate" class="form-label">Birthdate <span class="text-danger">*</span></label>
            <input type="date" name="operator_birthdate" id="operator_birthdate" class="form-control @error('operator_birthdate') is-invalid @enderror" value="{{ old('operator_birthdate', isset($application) && $application->operator_birthdate ? $application->operator_birthdate->format('Y-m-d') : ($renewal && $renewal->operator_birthdate ? $renewal->operator_birthdate->format('Y-m-d') : '')) }}" required>
            @error('operator_birthdate')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-3">
            <label for="operator_gender" class="form-label">Gender <span class="text-danger">*</span></label>
            <select name="operator_gender" id="operator_gender" class="form-select @error('operator_gender') is-invalid @enderror" required>
                <option value="">-- Select --</option>
                @foreach(['Male', 'Female', 'Other'] as $genderOpt)
                    <option value="{{ $genderOpt }}" {{ old('operator_gender', $application->operator_gender ?? ($renewal->operator_gender ?? '')) === $genderOpt ? 'selected' : '' }}>{{ $genderOpt }}</option>
                @endforeach
            </select>
            @error('operator_gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-6">
            <label for="operator_address" class="form-label">Complete Address <span class="text-danger">*</span></label>
            <input type="text" name="operator_address" id="operator_address" class="form-control @error('operator_address') is-invalid @enderror" value="{{ old('operator_address', $application->operator_address ?? ($renewal->operator_address ?? '')) }}" required>
            @error('operator_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-3">
            <label for="operator_barangay" class="form-label">Barangay <span class="text-danger">*</span></label>
            <input type="text" name="operator_barangay" id="operator_barangay" class="form-control @error('operator_barangay') is-invalid @enderror" placeholder="e.g. Brgy. Bibincahan" value="{{ old('operator_barangay', $application->operator_barangay ?? ($renewal->operator_barangay ?? '')) }}" required>
            @error('operator_barangay')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-3">
            <label for="operator_contact_number" class="form-label">Contact Number <span class="text-danger">*</span></label>
            <input type="text" name="operator_contact_number" id="operator_contact_number" class="form-control @error('operator_contact_number') is-invalid @enderror" value="{{ old('operator_contact_number', $application->operator_contact_number ?? ($renewal->operator_contact_number ?? '')) }}" required>
            @error('operator_contact_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-6">
            <label for="toda_association" class="form-label">TODA Association <span class="text-danger">*</span></label>
            <input type="text" name="toda_association" id="toda_association" class="form-control @error('toda_association') is-invalid @enderror" value="{{ old('toda_association', $application->toda_association ?? ($renewal->toda_association ?? '')) }}" required>
            @error('toda_association')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
</div>

{{-- SECTION B: DRIVER INFORMATION --}}
<div class="mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-2 mb-3 gap-2">
        <h6 class="text-uppercase mb-0" style="font-size: 12px; font-weight: 700; letter-spacing: 0.5px; color: #0b2342;">
            B. Driver Information
        </h6>
        <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" role="switch" id="is_operator_driver" name="is_operator_driver" value="1" {{ $isOpDriver ? 'checked' : '' }}>
            <label class="form-check-label small fw-semibold text-dark" for="is_operator_driver">
                Operator is also the driver
            </label>
        </div>
    </div>
    <div class="row g-3">
        <div class="col-md-6">
            <label for="driver_name" class="form-label">Full Name <span class="text-danger">*</span></label>
            <input type="text" name="driver_name" id="driver_name" class="form-control @error('driver_name') is-invalid @enderror" value="{{ old('driver_name', $application->driver_name ?? ($renewal->driver_name ?? '')) }}" required>
            @error('driver_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-3">
            <label for="driver_license_number" class="form-label">Driver's License Number <span class="text-danger">*</span></label>
            <input type="text" name="driver_license_number" id="driver_license_number" class="form-control @error('driver_license_number') is-invalid @enderror" value="{{ old('driver_license_number', $application->driver_license_number ?? ($renewal->driver_license_number ?? '')) }}" required>
            @error('driver_license_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-3">
            <label for="driver_contact_number" class="form-label">Contact Number <span class="text-danger">*</span></label>
            <input type="text" name="driver_contact_number" id="driver_contact_number" class="form-control @error('driver_contact_number') is-invalid @enderror" value="{{ old('driver_contact_number', $application->driver_contact_number ?? ($renewal->driver_contact_number ?? '')) }}" required>
            @error('driver_contact_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <label for="driver_address" class="form-label">Address <span class="text-danger">*</span></label>
            <input type="text" name="driver_address" id="driver_address" class="form-control @error('driver_address') is-invalid @enderror" value="{{ old('driver_address', $application->driver_address ?? ($renewal->driver_address ?? '')) }}" required>
            @error('driver_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
</div>

{{-- SECTION C: VEHICLE INFORMATION --}}
<div class="mb-4">
    <h6 class="text-uppercase border-bottom pb-2 mb-3" style="font-size: 12px; font-weight: 700; letter-spacing: 0.5px; color: #0b2342;">
        C. Vehicle Information
    </h6>
    <div class="row g-3">
        <div class="col-md-3">
            <label for="plate_number" class="form-label">Plate Number <span class="text-danger">*</span></label>
            <input type="text" name="plate_number" id="plate_number" class="form-control @error('plate_number') is-invalid @enderror" value="{{ old('plate_number', $application->plate_number ?? ($renewal->plate_number ?? '')) }}" required>
            @error('plate_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-3">
            <label for="body_number" class="form-label">Body Number</label>
            <input type="text" name="body_number" id="body_number" class="form-control @error('body_number') is-invalid @enderror" placeholder="e.g. BDY-045" value="{{ old('body_number', $application->body_number ?? ($renewal->body_number ?? '')) }}">
            @error('body_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-4">
            <label for="make_model" class="form-label">Make and Model <span class="text-danger">*</span></label>
            <input type="text" name="make_model" id="make_model" class="form-control @error('make_model') is-invalid @enderror" placeholder="e.g. Kawasaki Barako 175" value="{{ old('make_model', $application->make_model ?? ($renewal->make_model ?? '')) }}" required>
            @error('make_model')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-2">
            <label for="year_model" class="form-label">Year Model</label>
            <input type="text" name="year_model" id="year_model" class="form-control @error('year_model') is-invalid @enderror" placeholder="e.g. 2024" value="{{ old('year_model', $application->year_model ?? ($renewal->year_model ?? '')) }}">
            @error('year_model')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label for="engine_number" class="form-label">Engine Number</label>
            <input type="text" name="engine_number" id="engine_number" class="form-control @error('engine_number') is-invalid @enderror" value="{{ old('engine_number', $application->engine_number ?? ($renewal->engine_number ?? '')) }}">
            @error('engine_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-4">
            <label for="chassis_number" class="form-label">Chassis Number</label>
            <input type="text" name="chassis_number" id="chassis_number" class="form-control @error('chassis_number') is-invalid @enderror" value="{{ old('chassis_number', $application->chassis_number ?? ($renewal->chassis_number ?? '')) }}">
            @error('chassis_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-4">
            <label for="insurance_expiration" class="form-label">Insurance Expiration Date</label>
            <input type="date" name="insurance_expiration" id="insurance_expiration" class="form-control @error('insurance_expiration') is-invalid @enderror" value="{{ old('insurance_expiration', isset($application) && $application->insurance_expiration ? $application->insurance_expiration->format('Y-m-d') : ($renewal && $renewal->insurance_expiration ? $renewal->insurance_expiration->format('Y-m-d') : '')) }}">
            @error('insurance_expiration')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-6">
            <label for="or_number" class="form-label">OR Number</label>
            <input type="text" name="or_number" id="or_number" class="form-control @error('or_number') is-invalid @enderror" placeholder="Official Receipt Number" value="{{ old('or_number', $application->or_number ?? ($renewal->or_number ?? '')) }}">
            @error('or_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label for="cr_number" class="form-label">CR Number</label>
            <input type="text" name="cr_number" id="cr_number" class="form-control @error('cr_number') is-invalid @enderror" placeholder="Certificate of Registration Number" value="{{ old('cr_number', $application->cr_number ?? ($renewal->cr_number ?? '')) }}">
            @error('cr_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
</div>

{{-- SECTION D: FRANCHISE AND MTOP INFORMATION --}}
<div class="mb-4">
    <h6 class="text-uppercase border-bottom pb-2 mb-3" style="font-size: 12px; font-weight: 700; letter-spacing: 0.5px; color: #0b2342;">
        D. Franchise and MTOP Information
    </h6>
    <div class="row g-3">
        @if(!$isEdit)
            <div class="col-md-4">
                <label for="application_number" class="form-label">Application Reference No.</label>
                <input type="text" name="application_number" id="application_number" class="form-control @error('application_number') is-invalid @enderror" value="{{ old('application_number', $suggestedApplicationNumber) }}" readonly>
                @error('application_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        @endif

        <div class="col-md-4">
            <label for="franchise_number" class="form-label">Franchise Number <span class="text-danger">*</span></label>
            <input type="text" name="franchise_number" id="franchise_number" class="form-control @error('franchise_number') is-invalid @enderror" value="{{ old('franchise_number', $application->franchise_number ?? ($renewal->franchise_number ?? '')) }}" required>
            @error('franchise_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label for="mtop_number" class="form-label">MTOP Number <span class="text-danger">*</span></label>
            <input type="text" name="mtop_number" id="mtop_number" class="form-control @error('mtop_number') is-invalid @enderror" value="{{ old('mtop_number', $application->mtop_number ?? ($renewal->mtop_number ?? $suggestedMtopNumber)) }}" required>
            @error('mtop_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label for="operating_zone" class="form-label">Operating Zone <span class="text-danger">*</span></label>
            <input type="text" name="operating_zone" id="operating_zone" class="form-control @error('operating_zone') is-invalid @enderror" placeholder="e.g. Zone 1 - East District" value="{{ old('operating_zone', $application->operating_zone ?? ($renewal->operating_zone ?? '')) }}" required>
            @error('operating_zone')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label for="date_issued" class="form-label">Date Issued <span class="text-danger">*</span></label>
            <input type="date" name="date_issued" id="date_issued" class="form-control @error('date_issued') is-invalid @enderror" value="{{ old('date_issued', isset($application) && $application->date_issued ? $application->date_issued->format('Y-m-d') : now()->toDateString()) }}" required>
            @error('date_issued')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label for="expiration_date" class="form-label">Expiration Date <span class="text-danger">*</span></label>
            <input type="date" name="expiration_date" id="expiration_date" class="form-control @error('expiration_date') is-invalid @enderror" value="{{ old('expiration_date', isset($application) && $application->expiration_date ? $application->expiration_date->format('Y-m-d') : now()->addYear()->toDateString()) }}" required>
            @error('expiration_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label for="application_type" class="form-label">Application Type <span class="text-danger">*</span></label>
            <select name="application_type" id="application_type" class="form-select @error('application_type') is-invalid @enderror" required>
                <option value="new" {{ $appType === 'new' ? 'selected' : '' }}>New</option>
                <option value="renewal" {{ $appType === 'renewal' ? 'selected' : '' }}>Renewal</option>
            </select>
            @error('application_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
            <label class="form-label">Application Status</label>
            <div class="form-control bg-light d-flex align-items-center justify-content-between">
                @php
                    $displayStatus = $isEdit ? ucfirst($application->status) : 'Pending';
                    $badgeStyle = \App\Models\MtopApplication::badgeStyleForStatus($displayStatus);
                @endphp
                <span class="badge px-2.5 py-1 text-uppercase" style="font-size: 11px; {{ $badgeStyle }}">{{ $displayStatus }}</span>
                <small class="text-muted">{{ $isEdit ? 'Updated via Review actions' : 'Saved as Pending upon submit' }}</small>
            </div>
        </div>
    </div>
</div>

{{-- SECTION E: REQUIRED DOCUMENTS --}}
<div class="mb-4">
    <h6 class="text-uppercase border-bottom pb-2 mb-3" style="font-size: 12px; font-weight: 700; letter-spacing: 0.5px; color: #0b2342;">
        E. Required Documents <small class="text-muted fw-normal text-lowercase">(PDF, JPG, PNG — max 5MB each)</small>
    </h6>

    <div class="row g-3">
        @foreach(\App\Models\MtopDocument::TYPES as $docKey => $docLabel)
            @php
                $uploadedDoc = $existingDocs->get($docKey);
                $isPrevMtop = $docKey === 'previous_mtop';
            @endphp
            <div class="col-md-4">
                <div class="p-3 border rounded h-100 {{ $isPrevMtop ? 'bg-light' : 'bg-white' }}">
                    <label for="{{ $docKey }}" class="form-label fw-semibold small mb-1">
                        {{ $docLabel }}
                        @if(!$isPrevMtop)
                            @if(!$isEdit || !$uploadedDoc)
                                <span class="text-danger">*</span>
                            @endif
                        @else
                            <span id="prevMtopRequiredBadge" class="text-danger {{ $appType === 'renewal' && (!$isEdit || !$uploadedDoc) ? '' : 'd-none' }}">*</span>
                        @endif
                    </label>
                    <input
                        type="file"
                        name="{{ $docKey }}"
                        id="{{ $docKey }}"
                        accept=".pdf,.jpg,.jpeg,.png"
                        class="form-control form-control-sm @error($docKey) is-invalid @enderror"
                        @if(!$isEdit && !$isPrevMtop) required @endif
                    >
                    @error($docKey)
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror

                    @if($uploadedDoc)
                        <div class="mt-2 p-2 bg-light rounded border small d-flex justify-content-between align-items-center">
                            <span class="text-truncate me-2" title="{{ $uploadedDoc->original_name }}">
                                <i class="bi bi-file-earmark-check text-success me-1"></i>
                                {{ $uploadedDoc->original_name }}
                            </span>
                            <a href="{{ route('mtop.documents.preview', $uploadedDoc->id) }}" target="_blank" class="badge bg-primary text-decoration-none">View</a>
                        </div>
                        <small class="text-muted d-block mt-1">Uploading a new file replaces the current file.</small>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const lookup = @json($lookupData);
        const franchiseSelect = document.getElementById('franchise_id');
        const operatorSelect = document.getElementById('operator_id');
        const driverSelect = document.getElementById('driver_id');
        const vehicleSelect = document.getElementById('vehicle_id');
        const isOpDriverCheck = document.getElementById('is_operator_driver');
        const appTypeSelect = document.getElementById('application_type');
        const prevMtopStar = document.getElementById('prevMtopRequiredBadge');
        const driverStar = document.getElementById('driverRequiredStar');

        function fillOperator(opId) {
            const op = lookup.operators[opId];
            if (!op) return;
            document.getElementById('operator_name').value = op.full_name || '';
            if (op.birthdate) document.getElementById('operator_birthdate').value = op.birthdate;
            if (op.gender) document.getElementById('operator_gender').value = op.gender;
            document.getElementById('operator_address').value = op.address || '';
            if (op.barangay) document.getElementById('operator_barangay').value = op.barangay;
            document.getElementById('operator_contact_number').value = op.contact_number || '';
            document.getElementById('toda_association').value = op.toda_association || '';

            if (isOpDriverCheck.checked) {
                syncOperatorToDriver();
            }
        }

        function fillDriver(drvId) {
            const drv = lookup.drivers[drvId];
            if (!drv) return;
            document.getElementById('driver_name').value = drv.full_name || '';
            document.getElementById('driver_license_number').value = drv.license_number || '';
            document.getElementById('driver_contact_number').value = drv.contact_number || '';
            document.getElementById('driver_address').value = drv.address || '';
        }

        function fillVehicle(vehId) {
            const veh = lookup.vehicles[vehId];
            if (!veh) return;
            document.getElementById('plate_number').value = veh.plate_number || '';
            if (veh.body_number) document.getElementById('body_number').value = veh.body_number;
            document.getElementById('make_model').value = veh.make_model || '';
            if (veh.year_model) document.getElementById('year_model').value = veh.year_model;
            document.getElementById('engine_number').value = veh.engine_number || '';
            document.getElementById('chassis_number').value = veh.chassis_number || '';
            if (veh.or_number) document.getElementById('or_number').value = veh.or_number;
            if (veh.cr_number) document.getElementById('cr_number').value = veh.cr_number;
            if (veh.insurance_expiration) document.getElementById('insurance_expiration').value = veh.insurance_expiration;
        }

        function fillFranchise(frId) {
            const fr = lookup.franchises[frId];
            if (!fr) return;
            document.getElementById('franchise_number').value = fr.franchise_number || '';
            if (fr.date_issued && !{{ $isEdit ? 'true' : 'false' }}) {
                document.getElementById('date_issued').value = fr.date_issued;
            }
            if (fr.expiration_date && !{{ $isEdit ? 'true' : 'false' }}) {
                document.getElementById('expiration_date').value = fr.expiration_date;
            }
            if (fr.operator_id && operatorSelect.value !== String(fr.operator_id)) {
                operatorSelect.value = fr.operator_id;
                fillOperator(fr.operator_id);
            }
            if (fr.vehicle_id && vehicleSelect.value !== String(fr.vehicle_id)) {
                vehicleSelect.value = fr.vehicle_id;
                fillVehicle(fr.vehicle_id);
            }
            if (fr.driver_id && !isOpDriverCheck.checked && driverSelect.value !== String(fr.driver_id)) {
                driverSelect.value = fr.driver_id;
                fillDriver(fr.driver_id);
            }
        }

        function syncOperatorToDriver() {
            if (isOpDriverCheck.checked) {
                driverStar.textContent = '';
                document.getElementById('driver_name').value = document.getElementById('operator_name').value;
                document.getElementById('driver_contact_number').value = document.getElementById('operator_contact_number').value;
                document.getElementById('driver_address').value = document.getElementById('operator_address').value;
            } else {
                driverStar.textContent = '*';
                if (driverSelect.value) {
                    fillDriver(driverSelect.value);
                }
            }
        }

        function updateRenewalDocHint() {
            if (appTypeSelect.value === 'renewal') {
                prevMtopStar?.classList.remove('d-none');
            } else {
                prevMtopStar?.classList.add('d-none');
            }
        }

        franchiseSelect.addEventListener('change', (e) => fillFranchise(e.target.value));
        operatorSelect.addEventListener('change', (e) => fillOperator(e.target.value));
        driverSelect.addEventListener('change', (e) => fillDriver(e.target.value));
        vehicleSelect.addEventListener('change', (e) => fillVehicle(e.target.value));
        isOpDriverCheck.addEventListener('change', syncOperatorToDriver);
        appTypeSelect.addEventListener('change', updateRenewalDocHint);
        updateRenewalDocHint();
    });
</script>

