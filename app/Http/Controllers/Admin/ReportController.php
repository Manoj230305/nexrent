<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\RentRecord;
use App\Models\Tenant;
use App\Support\NexRentExcelExporter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $ownerId = Auth::user()->ownerAccountId();

        $availableCycles = RentRecord::forOwner($ownerId)
            ->select('billing_cycle')
            ->distinct()
            ->orderByDesc('billing_cycle')
            ->pluck('billing_cycle')
            ->all();

        $defaultPeriod = $availableCycles[0] ?? now()->format('Y-m');
        $period = (string) $request->query('period', $defaultPeriod);

        $recordsQuery = RentRecord::forOwner($ownerId)->with(['tenant', 'property', 'payments']);
        if ($period !== 'ALL') {
            $recordsQuery->where('billing_cycle', $period);
        }
        $records = $recordsQuery->orderByDesc('billing_cycle')->orderBy('due_date')->get();

        $periodLabel = $period === 'ALL'
            ? 'All Months'
            : Carbon::createFromFormat('Y-m', $period)->format('F Y');

        $expected = $records->sum('amount_due');
        $collected = $records->sum(fn ($r) => $r->amount_paid);
        $pending = $records->whereIn('status', ['Pending', 'Partial'])->sum(fn ($r) => $r->balance);
        $overdue = $records->where('status', 'Overdue')->sum(fn ($r) => $r->balance);
        $collectionRate = $expected > 0 ? (int) round(($collected / $expected) * 100) : 0;

        $totalProps = Property::forOwner($ownerId)->notArchived()->count();
        $rentedProps = Property::forOwner($ownerId)->notArchived()->where('status', 'Rented')->count();
        $availableProps = Property::forOwner($ownerId)->notArchived()->where('status', 'Available')->count();
        $occupancyPct = $totalProps > 0 ? (int) round(($rentedProps / $totalProps) * 100) : 0;
        $fullPotential = (float) Property::forOwner($ownerId)->notArchived()->sum('monthly_rent');

        $activeTenants = Tenant::forOwner($ownerId)->where('status', 'Active')->get();
        $activeCount = $activeTenants->count();
        $totalTenantRent = (float) $activeTenants->sum('monthly_rent');
        $avgRent = $activeCount > 0 ? (int) round($totalTenantRent / $activeCount) : 0;
        $totalDeposits = (float) $activeTenants->sum('security_deposit');
        $expiringSoon = $activeTenants->filter(function ($t) {
            return $t->end_date && $t->end_date->lte(now()->addDays(90));
        })->count();

        $chartCycles = collect($availableCycles)->take(6)->reverse()->values();
        $chartSeries = $chartCycles->map(function (string $cyc) use ($ownerId) {
            $recs = RentRecord::forOwner($ownerId)->with('payments')->where('billing_cycle', $cyc)->get();

            return [
                'cycle' => $cyc,
                'label' => Carbon::createFromFormat('Y-m', $cyc)->format('M'),
                'fullLabel' => Carbon::createFromFormat('Y-m', $cyc)->format('F Y'),
                'expected' => (float) $recs->sum('amount_due'),
                'paid' => (float) $recs->sum(fn ($r) => $r->amount_paid),
            ];
        })->all();

        return view('admin.reports.index', [
            'activePage' => 'reports',
            'availableCycles' => $availableCycles,
            'period' => $period,
            'periodLabel' => $periodLabel,
            'records' => $records,
            'rentSummary' => [
                'expected' => $expected,
                'collected' => $collected,
                'pending' => $pending,
                'overdue' => $overdue,
                'collectionRate' => $collectionRate,
            ],
            'propertySummary' => [
                'total' => $totalProps,
                'rented' => $rentedProps,
                'available' => $availableProps,
                'occupancyPct' => $occupancyPct,
                'fullPotential' => $fullPotential,
            ],
            'tenantSummary' => [
                'activeCount' => $activeCount,
                'avgRent' => $avgRent,
                'totalRent' => $totalTenantRent,
                'totalDeposits' => $totalDeposits,
                'expiringSoon' => $expiringSoon,
            ],
            'chartSeries' => $chartSeries,
        ]);
    }

    public function exportCsv(Request $request, NexRentExcelExporter $exporter): Response
    {
        $ownerId = Auth::user()->ownerAccountId();
        $period = (string) $request->query('period', 'ALL');

        $recordsQuery = RentRecord::forOwner($ownerId)->with(['tenant', 'property', 'payments']);
        if ($period !== 'ALL') {
            $recordsQuery->where('billing_cycle', $period);
        }
        $records = $recordsQuery->orderByDesc('billing_cycle')->orderBy('due_date')->get();

        $periodLabel = $period === 'ALL'
            ? 'All Months'
            : Carbon::createFromFormat('Y-m', $period)->format('F Y');

        $expected = $records->sum('amount_due');
        $collected = $records->sum(fn ($r) => $r->amount_paid);
        $pending = $records->whereIn('status', ['Pending', 'Partial'])->sum(fn ($r) => $r->balance);
        $overdue = $records->where('status', 'Overdue')->sum(fn ($r) => $r->balance);
        $collectionRate = $expected > 0 ? (int) round(($collected / $expected) * 100) : 0;

        $xlsx = $exporter->buildRentReport($records, $periodLabel, [
            'expected' => $expected,
            'collected' => $collected,
            'pending' => $pending,
            'overdue' => $overdue,
            'collectionRate' => $collectionRate,
        ]);

        $filename = 'nexrent-report-' . strtolower($period) . '.xlsx';

        return response($xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
