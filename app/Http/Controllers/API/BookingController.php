<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;


class BookingController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->hasRole('client')) {
            $bookings = $user->bookings()->with('service.provider')->paginate(15);
        } elseif ($user->hasRole('provider')) {
            // Get bookings for services owned by provider
            $bookings = Booking::whereHas('service', function ($query) use ($user) {
                $query->where('provider_id', $user->id);
            })->with(['client', 'service'])->paginate(15);
        } else {
             // Admin?
            $bookings = Booking::with(['client', 'service.provider'])->paginate(15);
        }

        return response()->json($bookings);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'service_id' => 'required|exists:services,id',
            'booking_date' => 'required|date|after:today',
        ]);

        $service = Service::findOrFail($request->service_id);

        if ($service->provider_id === $request->user()->id) {
             return response()->json(['message' => 'Cannot book your own service'], 400);
        }

        $booking = $request->user()->bookings()->create([
            'service_id' => $request->service_id,
            'booking_date' => $request->booking_date,
            'status' => 'pending',
        ]);

        return response()->json($booking, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Booking $booking)
    {
        $this->authorize('view', $booking); // Need policy, or manual check
        
        // Manual check for now
        $user = Auth::user();
        if ($booking->client_id !== $user->id && $booking->service->provider_id !== $user->id && !$user->hasRole('admin')) {
             return response()->json(['message' => 'Unauthorized'], 403);
        }

        $booking->load(['client', 'service.provider']);

        return response()->json($booking);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Booking $booking)
{
    $user = $request->user();
    $booking->load('service');

    $request->validate([
        'status' => 'required|in:approved,rejected,completed,cancelled',
    ]);

    $newStatus = $request->status;

    // ===============================
    // Provider Logic
    // ===============================
    if ($booking->service->provider_id === $user->id) {

        if ($booking->status === 'pending' && in_array($newStatus, ['approved', 'rejected'])) {
            $booking->update(['status' => $newStatus]);
        }
        elseif ($booking->status === 'approved' && $newStatus === 'completed') {
            $booking->update(['status' => 'completed']);
        }
        else {
            return response()->json(['message' => 'Invalid status change'], 400);
        }

    }
    // ===============================
    // Client Logic
    // ===============================
    elseif ($booking->client_id === $user->id) {

        if ($booking->status === 'pending' && $newStatus === 'cancelled') {
            $booking->update(['status' => 'cancelled']);
        } else {
            return response()->json(['message' => 'Clients can only cancel pending bookings'], 403);
        }

    }
    // ===============================
    // Admin Logic
    // ===============================
    elseif ($user->hasRole('admin')) {
        $booking->update(['status' => $newStatus]);
    }
    else {
        return response()->json(['message' => 'Unauthorized'], 403);
    }

    return response()->json($booking);
}

    public function providerBookings(Request $request)
{
    $user = $request->user();

    if (!$user) {
        return response()->json(['message' => 'Unauthenticated'], 401);
    }

    if (!$user->hasRole('provider')) {
        return response()->json(['message' => 'Unauthorized'], 403);
    }

    $bookings = Booking::whereHas('service', function ($query) use ($user) {
        $query->where('provider_id', $user->id);
    })
    ->with(['service', 'client'])
    ->get();

    return response()->json([
        'data' => $bookings
    ]);
}


public function updateStatus(Request $request, $id)
{
    $request->validate([
        'status' => 'required|in:confirmed,cancelled'
    ]);

    $booking = Booking::findOrFail($id);

    $booking->status = $request->status;
    $booking->save();

    return response()->json([
        'message' => 'Booking status updated successfully',
        'booking' => $booking
    ]);
}

public function providerEarnings(Request $request)
{
    $user = $request->user();

    if (!$user->hasRole('provider')) {
        return response()->json(['message' => 'Unauthorized'], 403);
    }

    $bookings = Booking::whereHas('service', function ($query) use ($user) {
        $query->where('provider_id', $user->id);
    })
    ->where('status', 'confirmed')
    ->get();

    $totalEarnings = $bookings->sum('provider_amount');

    return response()->json([
        'total_earnings' => $totalEarnings,
        'bookings_count' => $bookings->count()
    ]);
}

}
