<?php

namespace App\Http\Controllers;

use App\Models\Franchise;
use App\Models\Operator;
use App\Models\Driver;
use App\Models\User;
use App\Mail\FranchiseReportMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class ReportController extends Controller
{
    /**
     * Display reports summary and interactive dashboard for Admin and Staff.
     */
    public function index(Request $request)
    {
        $query = $this->buildReportQuery($request);

        $franchises = $query->orderBy('franchise_number')->get();

        // Get unique TODA associations for dropdown
        $operatorTodas = Operator::whereNotNull('toda_association')
            ->where('toda_association', '!=', '')
            ->pluck('toda_association');

        $driverTodas = Driver::whereNotNull('toda_association')
            ->where('toda_association', '!=', '')
            ->pluck('toda_association');

        $todaAssociations = $operatorTodas->merge($driverTodas)
            ->unique()
            ->sort()
            ->values();

        // Get Admin and Staff users who can process transactions
        $processors = User::whereHas('role', function ($q) {
            $q->whereIn('name', ['admin', 'staff']);
        })->orderBy('name')->get();

        // Compute summary counts for the filtered set
        $stats = [
            'total' => $franchises->count(),
            'active' => $franchises->where('calculated_status', 'Active')->count(),
            'expiring' => $franchises->where('calculated_status', 'Expiring')->count(),
            'inactive' => $franchises->whereIn('calculated_status', ['Inactive', 'Expired'])->count(),
            'cancelled' => $franchises->where('calculated_status', 'Cancelled')->count(),
        ];

        $activeFiltersSummary = $this->generateFilterSummary($request, $processors);

        return view('reports.index', compact(
            'franchises',
            'todaAssociations',
            'processors',
            'stats',
            'activeFiltersSummary'
        ));
    }

    /**
     * Download the filtered report as a PDF soft copy formatted for Philippine Long Bond Paper.
     */
    public function downloadPdf(Request $request)
    {
        $franchises = $this->buildReportQuery($request)
            ->orderBy('franchise_number')
            ->get();

        $generatedAt = now()->format('F d, Y h:i A');
        $generatedBy = auth()->user()->name ?? 'System User';

        $processors = User::all();
        $activeFiltersSummary = $this->generateFilterSummary($request, $processors);

        $pdf = Pdf::loadView('reports.pdf', compact(
            'franchises',
            'generatedAt',
            'generatedBy',
            'activeFiltersSummary'
        ));

        // Philippine Long Bond Paper: 8.5 x 13 inches (612 x 936 pt). Landscape: 936 x 612 pt
        $pdf->setPaper([0, 0, 612, 936], 'landscape');
        $pdf->getDomPDF()->getOptions()->set('isPhpEnabled', true);

        $filename = 'TODA-Franchise-Registration-Report-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Send the generated report as a PDF attachment through Gmail / Laravel Mail.
     */
    public function sendEmail(Request $request)
    {
        $request->validate([
            'recipient_email' => 'required|email|max:255',
            'subject' => 'required|string|max:255',
            'message' => 'nullable|string|max:2000',
        ]);

        $recipient = $request->input('recipient_email');
        $subject = $request->input('subject', 'TODA Franchise Registration Report');
        $messageBody = $request->input('message', 'Please find attached the official TODA Franchise Registration Report generated from the Sorsogon City Government Portal.');

        // Build report data
        $franchises = $this->buildReportQuery($request)
            ->orderBy('franchise_number')
            ->get();

        $generatedAt = now()->format('F d, Y h:i A');
        $generatedBy = auth()->user()->name ?? 'System User';

        $processors = User::all();
        $activeFiltersSummary = $this->generateFilterSummary($request, $processors);

        // Generate PDF in memory
        $pdf = Pdf::loadView('reports.pdf', compact(
            'franchises',
            'generatedAt',
            'generatedBy',
            'activeFiltersSummary'
        ));

        $pdf->setPaper([0, 0, 612, 936], 'landscape');
        $pdf->getDomPDF()->getOptions()->set('isPhpEnabled', true);

        $pdfBinary = $pdf->output();
        $pdfFilename = 'TODA-Franchise-Registration-Report-' . now()->format('Ymd-His') . '.pdf';

        // Check Gmail / SMTP configuration status
        $mailer = config('mail.default');
        $smtpUsername = config('mail.mailers.smtp.username');
        $smtpPassword = config('mail.mailers.smtp.password');

        if ($mailer === 'smtp' && (empty($smtpUsername) || empty($smtpPassword))) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gmail SMTP is not yet configured. Please configure MAIL_MAILER=smtp, MAIL_HOST=smtp.gmail.com, MAIL_USERNAME, and MAIL_PASSWORD (your Gmail App Password) in your .env file.');
        }

        try {
            Mail::to($recipient)->send(new FranchiseReportMail(
                $subject,
                $messageBody,
                $pdfBinary,
                $pdfFilename
            ));

            return redirect()->back()
                ->with('success', "Report successfully sent to {$recipient}.");
        } catch (\Throwable $e) {
            $errorMessage = $e->getMessage();

            // Provide clear advice if SMTP auth or connection fails
            if (str_contains($errorMessage, 'Connection could not be established') || str_contains($errorMessage, '535') || str_contains($errorMessage, 'Authentication failed')) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', "Unable to send email through Gmail SMTP: {$errorMessage}. Please verify your Gmail address and 16-character Google App Password in .env.");
            }

            return redirect()->back()
                ->withInput()
                ->with('error', "An error occurred while sending the email: {$errorMessage}");
        }
    }

    /**
     * Display legacy reports output page for admin.
     */
    public function output()
    {
        return view('admin.reports-output');
    }

    /**
     * Build the query for retrieving franchises according to report filter inputs.
     */
    protected function buildReportQuery(Request $request)
    {
        $query = Franchise::with([
            'operator',
            'vehicle.driver',
            'renewals.processedBy',
            'processedBy',
        ]);

        // 1. Franchise Number search
        if ($request->filled('search_franchise')) {
            $search = $request->input('search_franchise');
            $query->where('franchise_number', 'like', "%{$search}%");
        } elseif ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('franchise_number', 'like', "%{$search}%")
                    ->orWhereHas('operator', function ($sub) use ($search) {
                        $sub->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhereRaw("first_name || ' ' || last_name LIKE ?", ["%{$search}%"]);
                    })
                    ->orWhereHas('vehicle', function ($sub) use ($search) {
                        $sub->where('plate_number', 'like', "%{$search}%");
                    });
            });
        }

        // 2. Operator Name search
        if ($request->filled('search_operator')) {
            $opSearch = $request->input('search_operator');
            $query->whereHas('operator', function ($sub) use ($opSearch) {
                $sub->where('first_name', 'like', "%{$opSearch}%")
                    ->orWhere('last_name', 'like', "%{$opSearch}%")
                    ->orWhereRaw("first_name || ' ' || last_name LIKE ?", ["%{$opSearch}%"]);
            });
        }

        // 3. TODA Association filter
        if ($request->filled('toda_association') && $request->input('toda_association') !== 'all') {
            $toda = $request->input('toda_association');
            $query->where(function ($q) use ($toda) {
                $q->whereHas('operator', function ($sub) use ($toda) {
                    $sub->where('toda_association', $toda);
                })->orWhereHas('vehicle.driver', function ($sub) use ($toda) {
                    $sub->where('toda_association', $toda);
                });
            });
        }

        // 4. Franchise Status filter
        if ($request->filled('status') && $request->input('status') !== 'all') {
            $status = $request->input('status');
            $today = now()->toDateString();
            $warningDate = now()->addDays(30)->toDateString();

            if ($status === 'active') {
                $query->where('status', 'active')
                    ->where(function ($q) use ($warningDate) {
                        $q->whereNull('expiration_date')
                            ->orWhere('expiration_date', '>', $warningDate);
                    });
            } elseif ($status === 'expiring') {
                $query->where('status', 'active')
                    ->whereNotNull('expiration_date')
                    ->whereBetween('expiration_date', [$today, $warningDate]);
            } elseif ($status === 'inactive') {
                $query->where(function ($q) use ($today) {
                    $q->whereIn('status', ['inactive', 'expired'])
                        ->orWhere(function ($sub) use ($today) {
                            $sub->where('status', 'active')
                                ->whereNotNull('expiration_date')
                                ->where('expiration_date', '<', $today);
                        });
                });
            } elseif ($status === 'cancelled') {
                $query->where('status', 'cancelled');
            }
        }

        // 5. Franchise Validity filter
        if ($request->filled('validity') && $request->input('validity') !== 'all') {
            $validity = $request->input('validity');
            $today = now()->toDateString();

            if ($validity === 'valid') {
                $query->where(function ($q) use ($today) {
                    $q->whereNull('expiration_date')
                        ->orWhere('expiration_date', '>=', $today);
                })->where('status', '!=', 'cancelled');
            } elseif ($validity === 'expired') {
                $query->where(function ($q) use ($today) {
                    $q->whereNotNull('expiration_date')
                        ->where('expiration_date', '<', $today)
                        ->orWhereIn('status', ['expired', 'inactive']);
                });
            }
        }

        // 6. Processed By filter
        if ($request->filled('processed_by') && $request->input('processed_by') !== 'all') {
            $processorId = $request->input('processed_by');
            if (in_array($processorId, ['unrecorded', 'not_recorded'], true)) {
                $query->whereNull('processed_by')
                    ->whereDoesntHave('renewals', function ($sub) {
                        $sub->whereNotNull('processed_by');
                    });
            } else {
                $query->where(function ($q) use ($processorId) {
                    $q->where('processed_by', $processorId)
                        ->orWhereHas('renewals', function ($sub) use ($processorId) {
                            $sub->where('processed_by', $processorId);
                        });
                });
            }
        }

        // 7. Date range filter on franchise_date
        if ($request->filled('date_from')) {
            $query->whereDate('franchise_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('franchise_date', '<=', $request->input('date_to'));
        }

        return $query;
    }

    /**
     * Generate human-readable summary of active filters.
     */
    protected function generateFilterSummary(Request $request, $processors): string
    {
        $parts = [];

        if ($request->filled('search_franchise')) {
            $parts[] = "Franchise No: \"{$request->search_franchise}\"";
        } elseif ($request->filled('search')) {
            $parts[] = "Keyword: \"{$request->search}\"";
        }

        if ($request->filled('search_operator')) {
            $parts[] = "Operator: \"{$request->search_operator}\"";
        }

        if ($request->filled('toda_association') && $request->toda_association !== 'all') {
            $parts[] = "TODA: {$request->toda_association}";
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $parts[] = "Status: " . ucfirst($request->status);
        }

        if ($request->filled('validity') && $request->validity !== 'all') {
            $parts[] = "Validity: " . ucfirst($request->validity);
        }

        if ($request->filled('processed_by') && $request->processed_by !== 'all') {
            if (in_array($request->processed_by, ['unrecorded', 'not_recorded'], true)) {
                $parts[] = "Processor: Not Recorded";
            } else {
                $proc = $processors->firstWhere('id', $request->processed_by);
                $parts[] = "Processor: " . ($proc ? $proc->name : "ID #{$request->processed_by}");
            }
        }

        if ($request->filled('date_from') && $request->filled('date_to')) {
            $parts[] = "Date: " . Carbon::parse($request->date_from)->format('M d, Y') . " to " . Carbon::parse($request->date_to)->format('M d, Y');
        } elseif ($request->filled('date_from')) {
            $parts[] = "From: " . Carbon::parse($request->date_from)->format('M d, Y');
        } elseif ($request->filled('date_to')) {
            $parts[] = "To: " . Carbon::parse($request->date_to)->format('M d, Y');
        }

        return implode(' | ', $parts);
    }
}
