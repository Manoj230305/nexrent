@extends('layouts.super-admin')

@section('title', $customer->name . ' — Customer Activity')
@section('page', 'customers')
@section('page_title', $customer->name)
@section('breadcrumb', 'NexGenDev / Customers / Activity')

@section('content')
<div class="page-header">
  <div>
    <h2>{{ $customer->name }}</h2>
    <p>{{ $customer->email }} · {{ $customer->mobile ?: 'No mobile' }} · Joined {{ $customer->created_at?->format('d M Y') }}</p>
  </div>
  <div class="page-actions">
    <a href="{{ route('super-admin.customers.index') }}" class="btn btn-secondary">Back to Customers</a>
    <form method="POST" action="{{ route('super-admin.customers.toggle-status', $customer) }}" style="display:inline;">
      @csrf
      @method('PATCH')
      <button type="submit" class="btn btn-primary">{{ $customer->is_active ? 'Deactivate Account' : 'Activate Account' }}</button>
    </form>
  </div>
</div>

<section class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title">Customer Booking History</h3>
      <p class="card-subtitle">All rental booking requests submitted by this customer</p>
    </div>
  </div>
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th>Reference</th>
          <th>Property</th>
          <th>Owner</th>
          <th>Move-in Date</th>
          <th>Duration</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        @forelse($bookings as $bk)
          <tr>
            <td>{{ $bk->reference_no }}</td>
            <td>{{ $bk->property?->name ?? 'Property' }}</td>
            <td>{{ $bk->owner?->ownerProfile?->business_name ?? $bk->owner?->name ?? '—' }}</td>
            <td>{{ $bk->move_in_date?->format('d M Y') }}</td>
            <td>{{ $bk->rental_duration }}</td>
            <td><span class="badge {{ $bk->status === 'Approved' ? 'badge-paid' : ($bk->status === 'Rejected' ? 'badge-overdue' : 'badge-pending') }}">{{ $bk->status }}</span></td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="text-muted" style="text-align:center;padding:24px;">No booking requests submitted yet.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
  {{ $bookings->links('partials.pagination') }}
</section>
@endsection
