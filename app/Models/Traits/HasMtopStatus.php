<?php

namespace App\Models\Traits;

use App\Models\MtopApplication;
use Carbon\Carbon;

trait HasMtopStatus
{
    /**
     * Compute the unified MTOP status & current permit details from MTOP applications/permits.
     *
     * Rules:
     * - Active: Approved and not expired (> 30 days remaining).
     * - Expiring Soon: Approved and expires within 30 days (0 to 30 days remaining).
     * - Expired: Expiration date has passed (< 0 days remaining) and no newer pending/valid permit.
     * - Pending: Application awaiting approval, with no currently valid permit.
     * - Rejected: Application rejected and no currently valid permit.
     * - No MTOP: No registered application or permit.
     *
     * Note: If an existing approved MTOP is still valid while a renewal is pending or rejected,
     * continue displaying the existing valid MTOP until the renewal is approved or existing expires.
     */
    public function getMtopSummaryAttribute(): array
    {
        $apps = $this->relationLoaded('mtopApplications')
            ? $this->mtopApplications->sortByDesc('id')->values()
            : $this->mtopApplications()->with(['franchise', 'vehicle', 'permit'])->orderByDesc('id')->get();

        if ($apps->isEmpty()) {
            return [
                'status' => 'No MTOP',
                'badge_style' => MtopApplication::badgeStyleForStatus('No MTOP'),
                'mtop_number' => null,
                'date_issued' => null,
                'expiration_date' => null,
                'remaining_days' => null,
                'franchise_number' => null,
                'operating_zone' => null,
                'application' => null,
                'pending_renewal' => null,
                'history' => collect(),
            ];
        }

        $today = now()->startOfDay();
        $approvedApps = $apps->where('status', 'approved');

        // Look for any currently valid approved MTOP (expiration_date >= today)
        $validApproved = $approvedApps
            ->filter(function ($app) use ($today) {
                $expDate = $app->permit?->expiration_date ?? $app->expiration_date;
                return $expDate && Carbon::parse($expDate)->startOfDay()->gte($today);
            })
            ->sortByDesc(function ($app) {
                $expDate = $app->permit?->expiration_date ?? $app->expiration_date;
                return Carbon::parse($expDate)->timestamp;
            })
            ->first();

        $pendingApp = $apps->where('status', 'pending')->first();

        if ($validApproved) {
            $permit = $validApproved->permit;
            $dateIssued = $permit?->date_issued ?? $validApproved->date_issued;
            $expirationDate = $permit?->expiration_date ?? $validApproved->expiration_date;
            $remainingDays = $expirationDate
                ? (int) $today->diffInDays(Carbon::parse($expirationDate)->startOfDay(), false)
                : null;

            $status = ($remainingDays !== null && $remainingDays <= 30) ? 'Expiring Soon' : 'Active';

            return [
                'status' => $status,
                'badge_style' => MtopApplication::badgeStyleForStatus($status),
                'mtop_number' => $permit?->mtop_number ?? $validApproved->mtop_number,
                'date_issued' => $dateIssued ? Carbon::parse($dateIssued) : null,
                'expiration_date' => $expirationDate ? Carbon::parse($expirationDate) : null,
                'remaining_days' => $remainingDays,
                'franchise_number' => $permit?->franchise_number ?? $validApproved->franchise?->franchise_number ?? $validApproved->franchise_number,
                'operating_zone' => $permit?->operating_zone ?? $validApproved->operating_zone,
                'application' => $validApproved,
                'pending_renewal' => $pendingApp && $pendingApp->id !== $validApproved->id ? $pendingApp : null,
                'history' => $apps,
            ];
        }

        // No currently valid permit exists
        if ($pendingApp) {
            return [
                'status' => 'Pending',
                'badge_style' => MtopApplication::badgeStyleForStatus('Pending'),
                'mtop_number' => $pendingApp->mtop_number,
                'date_issued' => $pendingApp->date_issued ? Carbon::parse($pendingApp->date_issued) : null,
                'expiration_date' => $pendingApp->expiration_date ? Carbon::parse($pendingApp->expiration_date) : null,
                'remaining_days' => $pendingApp->expiration_date
                    ? (int) $today->diffInDays(Carbon::parse($pendingApp->expiration_date)->startOfDay(), false)
                    : null,
                'franchise_number' => $pendingApp->franchise?->franchise_number ?? $pendingApp->franchise_number,
                'operating_zone' => $pendingApp->operating_zone,
                'application' => $pendingApp,
                'pending_renewal' => null,
                'history' => $apps,
            ];
        }

        $latestApp = $apps->first();

        if ($latestApp && $latestApp->status === 'rejected') {
            return [
                'status' => 'Rejected',
                'badge_style' => MtopApplication::badgeStyleForStatus('Rejected'),
                'mtop_number' => $latestApp->mtop_number,
                'date_issued' => $latestApp->date_issued ? Carbon::parse($latestApp->date_issued) : null,
                'expiration_date' => $latestApp->expiration_date ? Carbon::parse($latestApp->expiration_date) : null,
                'remaining_days' => null,
                'franchise_number' => $latestApp->franchise?->franchise_number ?? $latestApp->franchise_number,
                'operating_zone' => $latestApp->operating_zone,
                'application' => $latestApp,
                'pending_renewal' => null,
                'history' => $apps,
            ];
        }

        // Otherwise latest approved permit has expired
        $expiredApproved = $approvedApps->first() ?? $latestApp;
        $permit = $expiredApproved->permit;
        $dateIssued = $permit?->date_issued ?? $expiredApproved->date_issued;
        $expirationDate = $permit?->expiration_date ?? $expiredApproved->expiration_date;
        $remainingDays = $expirationDate
            ? (int) $today->diffInDays(Carbon::parse($expirationDate)->startOfDay(), false)
            : null;

        return [
            'status' => 'Expired',
            'badge_style' => MtopApplication::badgeStyleForStatus('Expired'),
            'mtop_number' => $permit?->mtop_number ?? $expiredApproved->mtop_number,
            'date_issued' => $dateIssued ? Carbon::parse($dateIssued) : null,
            'expiration_date' => $expirationDate ? Carbon::parse($expirationDate) : null,
            'remaining_days' => $remainingDays,
            'franchise_number' => $permit?->franchise_number ?? $expiredApproved->franchise?->franchise_number ?? $expiredApproved->franchise_number,
            'operating_zone' => $permit?->operating_zone ?? $expiredApproved->operating_zone,
            'application' => $expiredApproved,
            'pending_renewal' => null,
            'history' => $apps,
        ];
    }
}

