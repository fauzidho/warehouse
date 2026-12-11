<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CatalogApiController extends Controller
{
    public function locations(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Location::orderBy('id');

        if (! $user->isAdmin()) {
            $query->where('id', $user->assignedLocationId());
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    public function categories(Request $request): JsonResponse
    {
        $user = $request->user();
        $categories = Category::withCount([
            'items' => fn ($q) => $q->accessibleBy($user),
        ])->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => $categories,
        ]);
    }

    public function items(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Item::with(['category', 'locationModel'])->accessibleBy($user);

        if ($user->isAdmin()) {
            $locationFilter = $request->input('location_id', $request->input('location'));
            $query->forLocation($locationFilter);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $status = $request->input('status');
            if ($status === 'low') {
                $query->whereColumn('current_stock', '<=', 'minimum_stock')
                      ->where('current_stock', '>', 0);
            } elseif ($status === 'out') {
                $query->where('current_stock', '<=', 0);
            } elseif ($status === 'safe') {
                $query->whereColumn('current_stock', '>', 'minimum_stock');
            }
        }

        $perPage = min(100, max(1, (int) $request->input('per_page', 50)));
        $paginator = $query->orderBy('name')->paginate($perPage);

        $data = $paginator->getCollection()->map(fn (Item $item) => $this->formatItem($item));

        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function showItem(Item $item): JsonResponse
    {
        Gate::authorize('view', $item);
        $item->load(['category', 'locationModel']);

        return response()->json([
            'success' => true,
            'data' => $this->formatItem($item),
        ]);
    }

    private function formatItem(Item $item): array
    {
        return [
            'id' => $item->id,
            'name' => $item->name,
            'unit' => $item->unit,
            'current_stock' => (float) $item->current_stock,
            'minimum_stock' => (float) $item->minimum_stock,
            'cost_price' => (float) $item->cost_price,
            'is_low_stock' => $item->isLowStock(),
            'is_out_of_stock' => $item->isOutOfStock(),
            'description' => $item->description,
            'category' => $item->category ? [
                'id' => $item->category->id,
                'name' => $item->category->name,
                'slug' => $item->category->slug,
            ] : null,
            'location_id' => $item->location_id,
            'location' => $item->locationModel ? [
                'id' => $item->locationModel->id,
                'code' => $item->locationModel->code,
                'name' => $item->locationModel->name,
                'is_main' => $item->locationModel->is_main,
            ] : null,
            'updated_at' => $item->updated_at?->toISOString(),
        ];
    }
}
