<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookingRequestStoreRequest;
use App\Models\BookingRequest;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function create(Request $request, ?Property $property = null): View
    {
        if (! $property && $request->session()->has('pending_property_id')) {
            $property = Property::publiclyVisible(false)
                ->with(['primaryImage', 'owner.ownerProfile'])
                ->find($request->session()->get('pending_property_id'));
        }

        if ($property) {
            abort_unless($property->isPubliclyVisible(false), 404);
            $property->load(['primaryImage', 'owner.ownerProfile']);
        }

        return view('user.bookings.create', [
            'activePage' => 'properties',
            'property' => $property,
            'user' => Auth::user(),
            'durations' => BookingRequestStoreRequest::DURATIONS,
        ]);
    }

    public function store(BookingRequestStoreRequest $request, Property $property): RedirectResponse
    {
        if (! $property->isPubliclyVisible(true) || ! $property->owner_id) {
            return redirect()
                ->route('booking.create', $property->isPubliclyVisible(false) ? $property : null)
                ->with('error', 'This property is currently unavailable and not accepting new booking requests.');
        }

        $data = $request->validated();

        $booking = BookingRequest::create([
            'reference_no' => BookingRequest::generateReferenceNo(),
            'user_id' => Auth::id(),
            'property_id' => $property->id,
            'owner_id' => $property->owner_id,
            'customer_name' => trim($data['customer_name']),
            'email' => strtolower(trim($data['email'])),
            'mobile' => preg_replace('/\s+/', '', $data['mobile']),
            'move_in_date' => $data['move_in_date'],
            'rental_duration' => $data['rental_duration'],
            'message' => isset($data['message']) ? trim($data['message']) : null,
            'status' => 'Pending',
        ]);

        $request->session()->forget('pending_property_id');

        return redirect()
            ->route('booking.success', $booking)
            ->with('success', 'Your booking request has been submitted.');
    }

    public function success(BookingRequest $bookingRequest): View
    {
        if ((int) $bookingRequest->user_id !== (int) Auth::id()) {
            abort(403, 'Unauthorized access to booking confirmation.');
        }

        $bookingRequest->load(['property.primaryImage', 'owner.ownerProfile']);

        return view('user.bookings.success', [
            'activePage' => 'properties',
            'booking' => $bookingRequest,
        ]);
    }
}
