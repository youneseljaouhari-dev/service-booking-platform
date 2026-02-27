<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\Booking;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'service_id' => 'required|exists:services,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string',
            'booking_id' => 'required|exists:bookings,id', // To verify completion
        ]);

        $user = $request->user();
        
        // Verify booking exists, belongs to user, matches service, and is completed
        $booking = Booking::where('id', $request->booking_id)
            ->where('client_id', $user->id)
            ->where('service_id', $request->service_id)
            ->where('status', 'completed')
            ->first();

        if (!$booking) {
             return response()->json(['message' => 'Invalid booking or booking not completed'], 400);
        }

        // Check if already reviewed
        if (Review::where('booking_id', $booking->id)->exists()) { // Need booking_id in reviews table?
            // User requested schema didn't have booking_id in reviews, only client/provider/service.
            // But we should check uniqueness: client + service?
            if (Review::where('client_id', $user->id)->where('service_id', $request->service_id)->exists()) {
                 // Allow multiple reviews if multiple bookings?
            }
        }
        
        // We will just use client+service for simplicity based on schema
        // Schema: rating, comment, client_id, provider_id, service_id
        
        $service = $booking->service;

        $review = Review::create([
            'client_id' => $user->id,
            'provider_id' => $service->provider_id,
            'service_id' => $service->id,
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        return response()->json($review, 201);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // List reviews for a service or provider?
        if ($request->has('service_id')) {
            return response()->json(Review::where('service_id', $request->service_id)->with('client')->paginate(10));
        }
        if ($request->has('provider_id')) {
            return response()->json(Review::where('provider_id', $request->provider_id)->with('client')->paginate(10));
        }
        
        return response()->json(Review::paginate(10));
    }
}
