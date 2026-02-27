<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Stripe\Stripe;
use Stripe\Checkout\Session;
use App\Models\Service;
use App\Models\Booking;

class StripeController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Confirm Payment
    |--------------------------------------------------------------------------
    */

    public function confirmPayment(Request $request)
    {
        $request->validate([
            'session_id' => 'required|string'
        ]);

        Stripe::setApiKey(config('services.stripe.secret'));

        try {

            // 🔹 استرجاع الجلسة من Stripe
            $session = Session::retrieve($request->session_id);

            // 🔹 التأكد أن الدفع تم فعلاً
            if ($session->payment_status !== 'paid') {
                return response()->json([
                    'message' => 'Payment not completed.'
                ], 400);
            }

            // 🔹 منع إنشاء booking مكرر
            $existingBooking = Booking::where('stripe_session_id', $session->id)->first();

            if ($existingBooking) {
                return response()->json([
                    'message' => 'Booking already confirmed.',
                    'booking' => $existingBooking
                ]);
            }

            // 🔹 حساب المبلغ
            $amount = $session->amount_total / 100;

            // 🔹 نسبة عمولة الأدمن (10%)
            $adminPercentage = 10;

            $adminCommission = ($amount * $adminPercentage) / 100;
            $providerAmount  = $amount - $adminCommission;

            // 🔹 إنشاء الحجز
            $booking = Booking::create([
                'client_id'         => $session->metadata->user_id,
                'service_id'        => $session->metadata->service_id,
                'booking_date'      => $session->metadata->booking_date,
                'status'            => 'confirmed',
                'stripe_session_id' => $session->id,
                'amount'            => $amount,
                'provider_amount'   => $providerAmount,
                'admin_commission'  => $adminCommission,
            ]);

            return response()->json([
                'message' => 'Booking confirmed successfully.',
                'booking' => $booking
            ]);

        } catch (\Exception $e) {

            return response()->json([
                'message' => 'Payment verification failed.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Create Stripe Checkout Session
    |--------------------------------------------------------------------------
    */

    public function checkout(Request $request)
    {
        $request->validate([
            'service_id'   => 'required|exists:services,id',
            'booking_date' => 'required|date|after_or_equal:today',
        ]);

        $service = Service::findOrFail($request->service_id);

        Stripe::setApiKey(config('services.stripe.secret'));

        $session = Session::create([
            'payment_method_types' => ['card'],
            'mode' => 'payment',

            'line_items' => [[
                'price_data' => [
                    'currency' => 'usd',
                    'product_data' => [
                        'name' => $service->title,
                    ],
                    'unit_amount' => (int) ($service->price * 100),
                ],
                'quantity' => 1,
            ]],

            // 🔹 بيانات سنحتاجها بعد الدفع
            'metadata' => [
                'service_id'   => $service->id,
                'user_id'      => auth()->id(),
                'booking_date' => $request->booking_date,
            ],

            // 🔹 إعادة التوجيه بعد النجاح
            'success_url' => config('app.frontend_url')
                . '/payment-success?session_id={CHECKOUT_SESSION_ID}',

            'cancel_url' => config('app.frontend_url') . '/payment-cancel',
        ]);

        return response()->json([
            'url' => $session->url
        ]);
    }
}