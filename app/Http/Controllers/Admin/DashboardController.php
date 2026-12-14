<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingRequest;
use App\Models\Property;
use App\Models\RentPayment;
use App\Models\RentRecord;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $ownerId = Auth::user()->ownerAccountId();

        $totalProps = Property::forOwner($ownerId)->notArchived()->count();
        $availableProps = Property::forOwner($ownerId)->notArchived()->where('status', 'Available')->count();
        $rentedProps = Property::forOwner($ownerId)->notArchived()->where('status', 'Rented')->count();
        $activeTenants = Tenant::forOwner($ownerId)->where('status', 'Active')->count();
        $pendingBookings = BookingRequest::forOwner($ownerId)->where('status', 'Pending')->count();

        // Use current month if it has records for this owner, otherwise the latest cycle for this owner
        $currentCycle = now()->format('Y-m');
        if (! RentRecord::forOwner($ownerId)->where('billing_cycle', $currentCycle)->exists()) {
            $latestCycle = RentRecord::forOwner($ownerId)->max('billing_cycle');
            if ($latestCycle) {
                $currentCycle = $latestCycle;
            }
        }

        $cycleLabel = Carbon::createFromFormat('Y-m', $currentCycle)->format('F Y');
        $currentRecords = RentRecord::forOwner($ownerId)
            ->with('payments')
            ->where('billing_cycle', $currentCycle)
            ->get();

        $expected = $currentRecords->sum('amount_due');
        $collected = $currentRecords->sum(fn ($r) => $r->amount_paid);
        $pendingOnly = $currentRecords->whereIn('status', ['Pending', 'Partial'])->sum(fn ($r) => $r->balance);
        $overdueOnly = $currentRecords->where('status', 'Overdue')->sum(fn ($r) => $r->balance);
        $totalPending = $pendingOnly + $overdueOnly;
        $pctCollected = $expected > 0 ? (int) round(($collected / $expected) * 100) : 0;

        // Last 6 billing cycles chart series (owner-scoped)
        $cycles = RentRecord::forOwner($ownerId)
            ->select('billing_cycle')
            ->distinct()
            ->orderByDesc('billing_cycle')
            ->take(6)
            ->pluck('billing_cycle')
            ->reverse()
            ->values();

        $chartSeries = $cycles->map(function (string $cyc) use ($ownerId) {
            $recs = RentRecord::forOwner($ownerId)->with('payments')->where('billing_cycle', $cyc)->get();

            return [
                'cycle' => $cyc,
                'label' => Carbon::createFromFormat('Y-m', $cyc)->format('M'),
                'fullLabel' => Carbon::createFromFormat('Y-m', $cyc)->format('F Y'),
                'expected' => (float) $recs->sum('amount_due'),
                'paid' => (float) $recs->sum(fn ($r) => $r->amount_paid),
            ];
        })->all();

        $recentPayments = RentPayment::forOwner($ownerId)
            ->with(['rentRecord.tenant', 'rentRecord.property'])
            ->latest('payment_date')
            ->latest('id')
            ->take(5)
            ->get();

        $activities = collect();
        foreach ($recentPayments->take(3) as $pay) {
            $activities->push([
                'type' => 'payment',
                'text' => ($pay->rentRecord?->tenant?->name ?? 'Tenant') . ' paid ₹' . number_format($pay->amount, 0) . ' via ' . $pay->payment_method . ' for ' . ($pay->rentRecord?->property?->name ?? 'property') . '.',
                'time' => $pay->payment_date?->format('d M Y') ?? '',
                'sort' => $pay->created_at?->timestamp ?? 0,
            ]);
        }
        foreach (BookingRequest::forOwner($ownerId)->with('property')->latest()->take(2)->get() as $bk) {
            $activities->push([
                'type' => 'alert',
                'text' => 'Booking request ' . $bk->reference_no . ' from ' . $bk->customer_name . ' (' . $bk->status . ').',
                'time' => $bk->created_at?->format('d M Y') ?? '',
                'sort' => $bk->created_at?->timestamp ?? 0,
            ]);
        }

        return view('admin.dashboard', [
            'activePage' => 'dashboard',
            'cycleLabel' => $cycleLabel,
            'kpis' => [
                'expected' => $expected,
                'collected' => $collected,
                'pendingOnly' => $pendingOnly,
                'overdueOnly' => $overdueOnly,
                'totalPending' => $totalPending,
                'pctCollected' => $pctCollected,
                'totalProps' => $totalProps,
                'availableProps' => $availableProps,
                'rentedProps' => $rentedProps,
                'occupancyPct' => $totalProps > 0 ? (int) round(($rentedProps / $totalProps) * 100) : 0,
                'activeTenants' => $activeTenants,
                'pendingBookings' => $pendingBookings,
            ],
            'chartSeries' => $chartSeries,
            'activities' => $activities->sortByDesc('sort')->take(5)->values(),
            'recentPayments' => $recentPayments,
        ]);
    }
}
