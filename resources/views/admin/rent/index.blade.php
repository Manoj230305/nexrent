@extends('layouts.admin')

@section('title', 'Rent Tracking — NexRent Admin Portal')
@section('page', 'rent')
@section('page_title', 'Rent Tracking')
@section('breadcrumb', 'NexRent / Rent Tracking')

@section('content')
<div class="page-header">
  <div>
    <h2>Rent Tracking</h2>
    <p id="rentCountLabel">Showing {{ $records->count() }} of {{ $cycleTotalCount }} records</p>
  </div>
  <div class="page-actions">
    <button type="button" class="btn btn-secondary" id="openGenerateCycleBtn">+ Generate Monthly Rent</button>
    <button type="button" class="btn btn-primary" id="openRecordPaymentBtn">+ Record Payment</button>
  </div>
</div>

<!-- Summary KPI Cards -->
<section class="kpi-grid kpi-grid-4" aria-label="Rent tracking summary">
  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Total Expected Rent</span>
      <span class="kpi-micro-icon">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
      </span>
    </div>
    <div class="kpi-value">₹{{ number_format($kpis['expected'], 0) }}</div>
    <div class="kpi-meta">{{ $cycleTotalCount }} billing record(s)</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Collected Rent</span>
      <span class="kpi-tag">{{ $kpis['pct'] }}%</span>
    </div>
    <div class="kpi-value">₹{{ number_format($kpis['collected'], 0) }}</div>
    <div class="kpi-meta">Received payments in cycle</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Pending Balance</span>
      <span class="kpi-tag warn">Upcoming</span>
    </div>
    <div class="kpi-value">₹{{ number_format($kpis['pending'], 0) }}</div>
    <div class="kpi-meta">Remaining due / partial</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Overdue Balance</span>
      <span class="kpi-tag {{ $kpis['overdue'] > 0 ? 'danger' : '' }}">{{ $kpis['overdue'] > 0 ? 'Overdue' : 'Clear' }}</span>
    </div>
    <div class="kpi-value">₹{{ number_format($kpis['overdue'], 0) }}</div>
    <div class="kpi-meta">{{ $kpis['overdue'] > 0 ? 'Follow-up required' : 'No overdue balances' }}</div>
  </div>
</section>

<!-- Rent Records Table -->
<section class="card">
  <form method="GET" action="{{ route('admin.rent.index') }}" class="toolbar">
    <div class="search-box">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="11" cy="11" r="8" />
        <line x1="21" y1="21" x2="16.65" y2="16.65" />
      </svg>
      <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search by tenant, property, or reference..." aria-label="Search rent records" />
    </div>

    <div class="filter-group">
      <select name="cycle" class="filter-select" aria-label="Filter by billing cycle" onchange="this.form.submit()">
        @foreach($availableCycles as $cyc)
          <option value="{{ $cyc }}" @selected($filters['cycle'] === $cyc)>
            {{ \Carbon\Carbon::createFromFormat('Y-m', $cyc)->format('F Y') }}
          </option>
        @endforeach
        <option value="ALL" @selected($filters['cycle'] === 'ALL')>All History</option>
      </select>

      <select name="status" class="filter-select" aria-label="Filter by rent status" onchange="this.form.submit()">
        <option value="All" @selected($filters['status'] === 'All')>All Statuses</option>
        <option value="Paid" @selected($filters['status'] === 'Paid')>Paid</option>
        <option value="Partial" @selected($filters['status'] === 'Partial')>Partial</option>
        <option value="Pending" @selected($filters['status'] === 'Pending')>Pending</option>
        <option value="Overdue" @selected($filters['status'] === 'Overdue')>Overdue</option>
      </select>

      @if($filters['q'] !== '' || $filters['status'] !== 'All')
        <a href="{{ route('admin.rent.index', ['cycle' => $filters['cycle']]) }}" class="btn btn-secondary btn-sm">Reset</a>
      @endif
    </div>
  </form>

  @if($records->isNotEmpty())
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Tenant</th>
            <th>Property</th>
            <th>Due / Paid</th>
            <th>Due Date</th>
            <th>Status</th>
            <th>Payment History</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          @foreach($records as $rec)
            @php
              $cycleLabel = \Carbon\Carbon::createFromFormat('Y-m', $rec->billing_cycle)->format('F Y');
              $paid = $rec->amount_paid;
              $balance = $rec->balance;
              $badgeClass = match($rec->status) {
                'Paid' => 'badge-paid',
                'Partial' => 'badge-rented',
                'Overdue' => 'badge-overdue',
                default => 'badge-pending',
              };
              $latestPayment = $rec->payments->first();
              $receiptPayload = [
                'id' => $rec->id,
                'cycle' => $cycleLabel,
                'tenant_name' => $rec->tenant?->name ?? 'Tenant',
                'property_name' => $rec->property?->name ?? 'Property',
                'amount_due' => number_format($rec->amount_due, 0),
                'amount_paid' => number_format($paid, 0),
                'balance' => number_format($balance, 0),
                'status' => $rec->status,
                'payments' => $rec->payments->map(fn($p) => [
                  'amount' => number_format($p->amount, 0),
                  'date' => $p->payment_date?->format('d M Y'),
                  'method' => $p->payment_method,
                  'reference' => $p->reference ?: '—',
                ])->values()->all(),
              ];
            @endphp
            <tr>
              <td>
                <span class="cell-title">{{ $rec->tenant?->name ?? 'Tenant' }}</span>
                <span class="cell-sub">{{ $cycleLabel }}</span>
              </td>
              <td>
                <span class="cell-title" style="font-weight:500;">{{ $rec->property?->name ?? 'Property' }}</span>
                <span class="cell-sub">{{ $rec->property?->location }}</span>
              </td>
              <td>
                <span class="cell-title" style="color:var(--text-primary);">₹{{ number_format($rec->amount_due, 0) }}</span>
                @if($paid > 0 && $balance > 0)
                  <span class="cell-sub">Paid ₹{{ number_format($paid, 0) }} · Bal ₹{{ number_format($balance, 0) }}</span>
                @elseif($paid > 0)
                  <span class="cell-sub">Settled in full</span>
                @else
                  <span class="cell-sub">Balance ₹{{ number_format($balance, 0) }}</span>
                @endif
              </td>
              <td>{{ $rec->due_date?->format('d M Y') }}</td>
              <td><span class="badge {{ $badgeClass }}">{{ $rec->status }}</span></td>
              <td>
                @if($latestPayment)
                  <span class="cell-title" style="font-weight:500;">
                    {{ $latestPayment->payment_method }} · {{ $latestPayment->payment_date?->format('d M Y') }}
                  </span>
                  <span class="cell-sub">
                    {{ $latestPayment->reference ?: 'No reference' }}
                    @if($rec->payments->count() > 1)
                      ({{ $rec->payments->count() }} payments)
                    @endif
                  </span>
                @else
                  <span class="cell-sub">Not recorded yet</span>
                @endif
              </td>
              <td>
                <div class="table-actions">
                  @if($balance > 0)
                    <button
                      type="button"
                      class="btn btn-primary btn-sm js-open-pay-btn"
                      data-record-id="{{ $rec->id }}"
                    >Record Payment</button>
                  @endif
                  @if($rec->payments->isNotEmpty())
                    <button
                      type="button"
                      class="btn btn-secondary btn-sm js-view-receipt-btn"
                      data-receipt='@json($receiptPayload)'
                    >{{ $balance > 0 ? 'History' : 'View Receipt' }}</button>
                  @endif
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    {{ $records->links('partials.pagination') }}
  @else
    <div class="empty-state">
      <h3>No matching rent records</h3>
      <p>Try a different search keyword, status filter, or generate monthly rent records for active tenants.</p>
      <a href="{{ route('admin.rent.index') }}" class="btn btn-secondary">Reset Filters</a>
    </div>
  @endif
</section>

<!-- Record Payment Modal -->
<div class="modal-backdrop" id="recordPaymentModal" role="dialog" aria-modal="true" aria-labelledby="recordPaymentTitle">
  <div class="modal">
    <div class="modal-header">
      <h3 class="modal-title" id="recordPaymentTitle">Record Rent Payment</h3>
      <button type="button" class="modal-close" data-close-pay-modal aria-label="Close modal">&times;</button>
    </div>
    <form method="POST" action="{{ route('admin.rent.payments.store') }}" id="recordPaymentForm" novalidate>
      @csrf
      <input type="hidden" name="redirect_cycle" value="{{ $selectedCycle }}" />
      <div class="modal-body">
        <div class="form-grid">
          <div class="form-group full-width">
            <label for="payRecordSelect" class="form-label">Tenant / Rent Record <span class="required-star">*</span></label>
            <select id="payRecordSelect" name="rent_record_id" class="form-control" required>
              <option value="">Select unpaid or partial rent record...</option>
              @foreach($unpaidRecords as $ur)
                <option
                  value="{{ $ur->id }}"
                  data-property="{{ $ur->property?->name }} ({{ $ur->property?->location }})"
                  data-balance="{{ $ur->balance }}"
                  @selected((string) old('rent_record_id') === (string) $ur->id)
                >
                  {{ $ur->tenant?->name }} — {{ $ur->property?->name }} ({{ $ur->billing_cycle }} · Bal ₹{{ number_format($ur->balance, 0) }} · {{ $ur->status }})
                </option>
              @endforeach
            </select>
            <div class="form-hint">Partial payments are supported — enter any amount up to the remaining balance.</div>
          </div>

          <div class="form-group full-width">
            <label for="payPropertyDisplay" class="form-label">Assigned Property</label>
            <input type="text" id="payPropertyDisplay" class="form-control" readonly style="background:var(--bg-muted);" placeholder="Auto-filled when record is selected" />
          </div>

          <div class="form-group">
            <label for="payAmount" class="form-label">Amount Paid (₹) <span class="required-star">*</span></label>
            <input type="number" id="payAmount" name="amount" value="{{ old('amount') }}" class="form-control" min="1" step="1" required />
          </div>

          <div class="form-group">
            <label for="payDate" class="form-label">Payment Date <span class="required-star">*</span></label>
            <input type="date" id="payDate" name="payment_date" value="{{ old('payment_date', now()->toDateString()) }}" class="form-control" required />
          </div>

          <div class="form-group">
            <label for="payMethod" class="form-label">Payment Method <span class="required-star">*</span></label>
            <select id="payMethod" name="payment_method" class="form-control" required>
              <option value="UPI" @selected(old('payment_method', 'UPI') === 'UPI')>UPI</option>
              <option value="Bank Transfer" @selected(old('payment_method') === 'Bank Transfer')>Bank Transfer</option>
              <option value="Cash" @selected(old('payment_method') === 'Cash')>Cash</option>
            </select>
          </div>

          <div class="form-group">
            <label for="payReference" class="form-label">Transaction Reference / Notes</label>
            <input type="text" id="payReference" name="reference" value="{{ old('reference') }}" class="form-control" placeholder="Optional e.g. UPI-99881234" />
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-close-pay-modal>Cancel</button>
        <button type="submit" class="btn btn-primary" @disabled($unpaidRecords->isEmpty())>Save Payment</button>
      </div>
    </form>
  </div>
</div>

<!-- Generate Monthly Rent Modal -->
<div class="modal-backdrop" id="generateCycleModal" role="dialog" aria-modal="true" aria-labelledby="generateCycleTitle">
  <div class="modal modal-sm">
    <div class="modal-header">
      <h3 class="modal-title" id="generateCycleTitle">Generate Monthly Rent Records</h3>
      <button type="button" class="modal-close" data-close-gen-modal aria-label="Close modal">&times;</button>
    </div>
    <form method="POST" action="{{ route('admin.rent.generate') }}">
      @csrf
      <div class="modal-body">
        <p style="font-size:0.88rem;color:var(--text-secondary);margin-bottom:16px;">
          Create pending monthly rent dues for all <strong>{{ $activeTenants->count() }}</strong> active tenant(s) who don't yet have a record for the chosen month.
        </p>
        <div class="form-group" style="margin-bottom:14px;">
          <label for="genBillingCycle" class="form-label">Billing Month <span class="required-star">*</span></label>
          <input type="month" id="genBillingCycle" name="billing_cycle" value="{{ now()->format('Y-m') }}" class="form-control" required />
        </div>
        <div class="form-group">
          <label for="genDueDay" class="form-label">Due Day of Month <span class="required-star">*</span></label>
          <input type="number" id="genDueDay" name="due_day" value="5" min="1" max="28" class="form-control" required />
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-close-gen-modal>Cancel</button>
        <button type="submit" class="btn btn-primary">Generate Records</button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const ui = window.RentNestAdminUI;
    const payModal = document.getElementById('recordPaymentModal');
    const genModal = document.getElementById('generateCycleModal');
    const paySelect = document.getElementById('payRecordSelect');
    const propDisplay = document.getElementById('payPropertyDisplay');
    const payAmount = document.getElementById('payAmount');

    function syncPayFields() {
      const opt = paySelect.options[paySelect.selectedIndex];
      if (opt && opt.value) {
        propDisplay.value = opt.dataset.property || '';
        payAmount.value = opt.dataset.balance || '';
        payAmount.max = opt.dataset.balance || '';
      } else {
        propDisplay.value = '';
        payAmount.value = '';
      }
    }

    function openPayModal(recordId) {
      if (recordId) {
        paySelect.value = String(recordId);
      } else if (!paySelect.value && paySelect.options.length > 1) {
        paySelect.selectedIndex = 1;
      }
      syncPayFields();
      payModal.classList.add('open');
    }

    if (paySelect) paySelect.addEventListener('change', syncPayFields);
    document.getElementById('openRecordPaymentBtn')?.addEventListener('click', () => openPayModal());
    document.querySelectorAll('[data-close-pay-modal]').forEach(btn => {
      btn.addEventListener('click', () => payModal.classList.remove('open'));
    });

    document.getElementById('openGenerateCycleBtn')?.addEventListener('click', () => genModal.classList.add('open'));
    document.querySelectorAll('[data-close-gen-modal]').forEach(btn => {
      btn.addEventListener('click', () => genModal.classList.remove('open'));
    });

    document.addEventListener('click', (e) => {
      const payBtn = e.target.closest('.js-open-pay-btn');
      if (payBtn) {
        openPayModal(payBtn.dataset.recordId);
        return;
      }

      const receiptBtn = e.target.closest('.js-view-receipt-btn');
      if (!receiptBtn) return;
      const rec = JSON.parse(receiptBtn.getAttribute('data-receipt'));
      const rowsHtml = rec.payments.map(p => `
        <div class="kv-row">
          <span class="kv-key">${ui.escapeHtml(p.date)} · ${ui.escapeHtml(p.method)} (${ui.escapeHtml(p.reference)})</span>
          <span class="kv-val">₹${ui.escapeHtml(p.amount)}</span>
        </div>
      `).join('');

      ui.openModal({
        title: 'Payment Receipt #RN-' + rec.id,
        small: true,
        bodyHtml: `
          <div class="receipt-hero">
            <div>
              <div class="receipt-amount-label">Total Paid (${ui.escapeHtml(rec.cycle)})</div>
              <div class="receipt-amount-value">₹${ui.escapeHtml(rec.amount_paid)} <span style="font-size:0.85rem;color:var(--text-muted);font-weight:500;">/ ₹${ui.escapeHtml(rec.amount_due)}</span></div>
            </div>
            <span class="badge ${rec.status === 'Paid' ? 'badge-paid' : 'badge-rented'}">${ui.escapeHtml(rec.status)}</span>
          </div>
          <div class="kv-list">
            <div class="kv-row"><span class="kv-key">Tenant</span><span class="kv-val">${ui.escapeHtml(rec.tenant_name)}</span></div>
            <div class="kv-row"><span class="kv-key">Property</span><span class="kv-val">${ui.escapeHtml(rec.property_name)}</span></div>
            <div class="kv-row"><span class="kv-key">Remaining Balance</span><span class="kv-val">₹${ui.escapeHtml(rec.balance)}</span></div>
            ${rowsHtml}
          </div>
        `,
        footerHtml: '<button type="button" class="btn btn-primary" id="closeReceiptBtn">Done</button>'
      });
      document.getElementById('closeReceiptBtn').addEventListener('click', ui.closeModal);
    });

    @if($openRecordModal)
      openPayModal();
    @endif
  });
</script>
@endpush
