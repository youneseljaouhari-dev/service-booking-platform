<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;

class ServiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $services = QueryBuilder::for(Service::class)
            ->allowedFilters([
                'title',
                'category',
                'location',
                AllowedFilter::exact('provider_id'),
                AllowedFilter::callback('min_price', function ($query, $value) {
                    $query->where('price', '>=', $value);
                }),
                AllowedFilter::callback('max_price', function ($query, $value) {
                    $query->where('price', '<=', $value);
                }),
            ])
            ->allowedSorts(['price', 'created_at'])
            ->with(['provider', 'reviews']) // Eager load provider and reviews
            ->paginate(15);

        return response()->json($services);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'category' => 'required|string|max:255',
            'location' => 'required|string|max:255',
        ]);

        // Ensure user is provider
        if (! $request->user()->hasRole('provider')) {
            return response()->json(['message' => 'Unauthorized. Only providers can create services.'], 403);
        }

        $service = $request->user()->services()->create($request->all());

        return response()->json($service, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Service $service)
    {
        $service->load(['provider', 'reviews.client']);
        return response()->json($service);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Service $service)
    {
        // Check ownership
        if ($service->provider_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'price' => 'sometimes|numeric|min:0',
            'category' => 'sometimes|string|max:255',
            'location' => 'sometimes|string|max:255',
        ]);

        $service->update($request->all());

        return response()->json($service);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Service $service)
    {
         // Check ownership
         if ($service->provider_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $service->delete();

        return response()->json(['message' => 'Service deleted successfully']);
    }
}
