<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Service;
use App\Models\Booking;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function updateBookingStatus(Request $request, $id)
{
    $request->validate([
        'status' => 'required|in:pending,approved,rejected,completed,cancelled'
    ]);

    $booking = Booking::findOrFail($id);

    $booking->update([
        'status' => $request->status
    ]);

    return response()->json([
        'message' => 'Booking status updated successfully',
        'booking' => $booking
    ]);
}
    /*
    |--------------------------------------------------------------------------
    | Dashboard Stats
    |--------------------------------------------------------------------------
    */
    public function stats()
{
    $paidBookings = Booking::where('status', 'confirmed')->get();

    $totalRevenue = $paidBookings->sum('amount');
    $totalCommission = $paidBookings->sum('admin_commission');
    $totalProviderPayout = $paidBookings->sum('provider_amount');

    return response()->json([
        'total_users' => User::count(),
        'providers' => User::role('provider')->count(),
        'total_services' => Service::count(),
        'total_bookings' => Booking::count(),

        // 🔥 NEW
        'total_revenue' => $totalRevenue,
        'total_commission' => $totalCommission,
        'total_provider_payout' => $totalProviderPayout,
    ]);
}

    /*
    |--------------------------------------------------------------------------
    | All Users (Search + Filter + Pagination)
    |--------------------------------------------------------------------------
    */
    public function users(Request $request)
    {
        $query = User::with('roles');

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        if ($request->role) {
            $query->role($request->role);
        }

        return response()->json($query->paginate(10));
    }

    /*
    |--------------------------------------------------------------------------
    | Delete User
    |--------------------------------------------------------------------------
    */
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        // منع حذف نفسك
        if (auth()->id() == $user->id) {
            return response()->json([
                'message' => 'You cannot delete your own account.'
            ], 403);
        }

        // منع حذف آخر Admin
        if ($user->hasRole('admin')) {
            if (User::role('admin')->count() <= 1) {
                return response()->json([
                    'message' => 'Cannot delete the last admin.'
                ], 403);
            }
        }

        $user->delete();

        return response()->json([
            'message' => 'User deleted successfully.'
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Change User Role
    |--------------------------------------------------------------------------
    */
    public function updateRole(Request $request, $id)
    {
        $request->validate([
            'role' => 'required|in:admin,provider,client'
        ]);

        $user = User::findOrFail($id);

        // منع تغيير دور نفسك
        if (auth()->id() == $user->id) {
            return response()->json([
                'message' => 'You cannot change your own role.'
            ], 403);
        }

        // منع إزالة آخر Admin
        if ($user->hasRole('admin') && $request->role !== 'admin') {
            if (User::role('admin')->count() <= 1) {
                return response()->json([
                    'message' => 'Cannot remove role from the last admin.'
                ], 403);
            }
        }

        $user->syncRoles([$request->role]);

        return response()->json([
            'message' => 'Role updated successfully.'
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | All Services (Admin View)
    |--------------------------------------------------------------------------
    */
    public function services()
    {
        $services = Service::with('provider')
            ->latest()
            ->paginate(15);

        return response()->json($services);
    }

    public function destroyService($id)
    {
        $service = Service::findOrFail($id);
        $service->delete();

        return response()->json([
            'message' => 'Service deleted successfully.'
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | All Bookings (Admin View)
    |--------------------------------------------------------------------------
    */
    public function bookings()
    {
        $bookings = Booking::with(['client', 'service.provider'])
            ->latest()
            ->paginate(15);

        return response()->json($bookings);
    }

    public function destroyBooking($id)
    {
        $booking = Booking::findOrFail($id);
        $booking->delete();

        return response()->json([
            'message' => 'Booking deleted successfully.'
        ]);
    }
}