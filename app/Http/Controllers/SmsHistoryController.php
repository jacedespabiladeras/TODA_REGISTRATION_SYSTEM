<?php

namespace App\Http\Controllers;

use App\Models\FranchiseSmsNotification;
use App\Services\SemaphoreService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SmsHistoryController extends Controller
{
    /**
     * Display read-only Franchise SMS Notification History for Admin and Staff.
     */
    public function index(Request $request, SemaphoreService $semaphore): View
    {
        $query = FranchiseSmsNotification::with('franchise');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('recipient_name', 'like', "%{$search}%")
                    ->orWhere('recipient_number', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%")
                    ->orWhere('semaphore_message_id', 'like', "%{$search}%")
                    ->orWhereHas('franchise', fn ($sub) => $sub->where('franchise_number', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('reminder_type') && $request->input('reminder_type') !== 'all') {
            $query->where('reminder_type', $request->input('reminder_type'));
        }

        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', $request->input('status'));
        }

        $notifications = $query->orderByDesc('id')->paginate(15)->withQueryString();

        $stats = [
            'total' => FranchiseSmsNotification::count(),
            'sent' => FranchiseSmsNotification::where('status', 'sent')->count(),
            'queued_pending' => FranchiseSmsNotification::whereIn('status', ['queued', 'pending'])->count(),
            'skipped' => FranchiseSmsNotification::where('status', 'skipped')->count(),
            'failed_refunded' => FranchiseSmsNotification::whereIn('status', ['failed', 'refunded'])->count(),
        ];

        $smsEnabled = $semaphore->isEnabled();
        $isAdmin = auth()->user()->role?->name === 'admin';

        return view('sms-history.index', compact('notifications', 'stats', 'smsEnabled', 'isAdmin'));
    }
}
