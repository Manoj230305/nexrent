<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RentPayment;
use App\Models\RentRecord;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RentController extends Controller
{
    public function index(Request $request): View
    {
        $ownerId = Auth::user()->ownerAccountId();

        $this->refreshOverdueStatuses($ownerId);

        $availableCycles = RentRecord::forOwner($ownerId)
            ->select('billing_cycle')
            ->distinct()
            ->orderByDesc('billing_cycle')
            ->pluck('billing_cycle')
            ->all();

        $currentCycle = now()->format('Y-m');
        if (! in_array($currentCycle, $availableCycles, true)) {
            array_unshift($availableCycles, $currentCycle);
        }

        $defaultCycle = $availableCycles[0] ?? $currentCycle;
        $cycle = (string) $request->query('cycle', $defaultCycle);
        $status = (string) $request->query('status', 'All');
        $q = trim((string) $request->query('q', ''));

        $cycleQuery = RentRecord::forOwner($ownerId)->with(['tenant', 'property', 'payments']);
        if ($cycle !== 'ALL') {
            $cycleQuery->where('billing_cycle', $cycle);
        }

        $allCycleRecords = $cycleQuery->orderByDesc('billing_cycle')->orderBy('due_date')->get();

        // KPIs computed from all owner records in selected cycle
        $expected = $allCycleRecords->sum('amount_due');
        $collected = $allCycleRecords->sum(fn ($r) => $r->amount_paid);
        $pendingBalance = $allCycleRecords->whereIn('status', ['Pending', 'Partial'])->sum(fn ($r) => $r->balance);
        $overdueBalance = $allCycleRecords->where('status', 'Overdue')->sum(fn ($r) => $r->balance);

        $records = RentRecord::forOwner($ownerId)
            ->with(['tenant', 'property', 'payments'])
            ->when($cycle !== 'ALL', fn ($query) => $query->where('billing_cycle', $cycle))
            ->when($status !== 'All' && in_array($status, ['Paid', 'Partial', 'Pending', 'Overdue'], true), fn ($query) => $query->where('status', $status))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->whereHas('tenant', fn ($tq) => $tq->where('name', 'like', "%{$q}%"))
                        ->orWhereHas('property', fn ($pq) => $pq->where('name', 'like', "%{$q}%")->orWhere('location', 'like', "%{$q}%"))
                        ->orWhereHas('payments', fn ($rq) => $rq->where('reference', 'like', "%{$q}%"));
                });
            })
            ->orderByDesc('billing_cycle')
            ->orderBy('due_date')
            ->paginate(15)
            ->withQueryString();

        $unpaidRecords = RentRecord::forOwner($ownerId)
            ->with(['tenant', 'property', 'payments'])
            ->whereIn('status', ['Pending', 'Partial', 'Overdue'])
            ->orderByDesc('billing_cycle')
            ->get();

        $activeTenants = Tenant::forOwner($ownerId)
            ->with('property')
            ->where('status', 'Active')
            ->orderBy('name')
            ->get();

        return view('admin.rent.index', [
            'activePage' => 'rent',
            'records' => $records,
            'cycleTotalCount' => $allCycleRecords->count(),
            'availableCycles' => $availableCycles,
            'selectedCycle' => $cycle,
            'filters' => [
                'q' => $q,
                'status' => $status,
                'cycle' => $cycle,
            ],
            'kpis' => [
                'expected' => $expected,
                'collected' => $collected,
                'pending' => $pendingBalance,
                'overdue' => $overdueBalance,
                'pct' => $expected > 0 ? (int) round(($collected / $expected) * 100) : 0,
            ],
            'unpaidRecords' => $unpaidRecords,
            'activeTenants' => $activeTenants,
            'openRecordModal' => $request->query('action') === 'record',
        ]);
    }

    public function generateCycle(Request $request): RedirectResponse
    {
        $ownerId = Auth::user()->ownerAccountId();

        $data = $request->validate([
            'billing_cycle' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'due_day' => ['required', 'integer', 'min:1', 'max:28'],
        ]);

        $cycle = $data['billing_cycle'];
        $dueDate = Carbon::createFromFormat('Y-m-d', $cycle . '-' . str_pad((string) $data['due_day'], 2, '0', STR_PAD_LEFT));
        $activeTenants = Tenant::forOwner($ownerId)->with('activeTenancy')->where('status', 'Active')->get();

        $created = 0;
        DB::transaction(function () use ($activeTenants, $cycle, $dueDate, $ownerId, &$created) {
            foreach ($activeTenants as $tenant) {
                $exists = RentRecord::forOwner($ownerId)
                    ->where('tenant_id', $tenant->id)
                    ->where('billing_cycle', $cycle)
                    ->exists();

                if (! $exists) {
                    RentRecord::create([
                        'owner_id' => $ownerId,
                        'tenant_id' => $tenant->id,
                        'tenancy_id' => $tenant->activeTenancy?->id,
                        'property_id' => $tenant->property_id,
                        'billing_cycle' => $cycle,
                        'due_date' => $dueDate->toDateString(),
                        'amount_due' => $tenant->monthly_rent,
                        'status' => $dueDate->lt(now()->startOfDay()) ? 'Overdue' : 'Pending',
                    ]);
                    $created++;
                }
            }
        });

        $msg = $created > 0
            ? "Generated {$created} monthly rent record(s) for " . Carbon::createFromFormat('Y-m', $cycle)->format('F Y') . '.'
            : 'All active tenants already have rent records for ' . Carbon::createFromFormat('Y-m', $cycle)->format('F Y') . '.';

        return redirect()
            ->route('admin.rent.index', ['cycle' => $cycle])
            ->with('success', $msg);
    }

    public function storeRecord(Request $request): RedirectResponse
    {
        $ownerId = Auth::user()->ownerAccountId();

        $data = $request->validate([
            'tenant_id' => [
                'required',
                Rule::exists('tenants', 'id')->where('owner_id', $ownerId),
            ],
            'billing_cycle' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'due_date' => ['required', 'date'],
            'amount_due' => ['required', 'numeric', 'min:1'],
        ]);

        $tenant = Tenant::forOwner($ownerId)->with('activeTenancy')->findOrFail($data['tenant_id']);

        $duplicate = RentRecord::forOwner($ownerId)
            ->where('tenant_id', $tenant->id)
            ->where('billing_cycle', $data['billing_cycle'])
            ->exists();

        if ($duplicate) {
            return back()->with('error', 'A rent record already exists for this tenant in ' . $data['billing_cycle'] . '.');
        }

        $dueDate = Carbon::parse($data['due_date']);
        RentRecord::create([
            'owner_id' => $ownerId,
            'tenant_id' => $tenant->id,
            'tenancy_id' => $tenant->activeTenancy?->id,
            'property_id' => $tenant->property_id,
            'billing_cycle' => $data['billing_cycle'],
            'due_date' => $dueDate->toDateString(),
            'amount_due' => $data['amount_due'],
            'status' => $dueDate->lt(now()->startOfDay()) ? 'Overdue' : 'Pending',
        ]);

        return redirect()
            ->route('admin.rent.index', ['cycle' => $data['billing_cycle']])
            ->with('success', "Rent record created for {$tenant->name}.");
    }

    public function recordPayment(Request $request): RedirectResponse
    {
        $ownerId = Auth::user()->ownerAccountId();

        $data = $request->validate([
            'rent_record_id' => [
                'required',
                'integer',
                Rule::exists('rent_records', 'id')->where('owner_id', $ownerId),
            ],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', Rule::in(['UPI', 'Bank Transfer', 'Cash'])],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $error = DB::transaction(function () use ($data, $ownerId) {
            $record = RentRecord::forOwner($ownerId)
                ->with('payments')
                ->lockForUpdate()
                ->findOrFail($data['rent_record_id']);

            $this->authorize('recordPayment', $record);

            $remaining = $record->balance;

            if ($remaining <= 0) {
                return 'This rent record is already paid in full.';
            }

            if ((float) $data['amount'] > $remaining) {
                return 'Payment amount (₹' . number_format((float) $data['amount'], 0) . ') exceeds the remaining balance (₹' . number_format($remaining, 0) . ').';
            }

            RentPayment::create([
                'owner_id' => $ownerId,
                'recorded_by' => Auth::id(),
                'rent_record_id' => $record->id,
                'amount' => $data['amount'],
                'payment_date' => $data['payment_date'],
                'payment_method' => $data['payment_method'],
                'reference' => $data['reference'] ?: $data['payment_method'] . ' payment',
                'notes' => $data['notes'] ?? null,
            ]);

            $record->recalculateStatus();

            return null;
        });

        if ($error) {
            return back()->with('error', $error)->withInput();
        }

        return redirect()
            ->route('admin.rent.index', ['cycle' => $request->input('redirect_cycle', now()->format('Y-m'))])
            ->with('success', 'Rent payment recorded successfully.');
    }

    private function refreshOverdueStatuses(int $ownerId): void
    {
        $today = now()->toDateString();

        RentRecord::forOwner($ownerId)
            ->whereIn('status', ['Pending', 'Partial'])
            ->whereDate('due_date', '<', $today)
            ->update(['status' => 'Overdue']);
    }
}
