<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Location;
use App\Models\PosMenu;
use App\Models\PosMenuIngredient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PosMenuController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $activeLocationId = $user->isAdmin()
            ? (session('pos_location_id') ?: $user->assignedLocationId())
            : $user->assignedLocationId();
        $activeLocation = Location::find($activeLocationId) ?? Location::first();

        $menus = PosMenu::with('ingredients')
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        $wmsItems = Item::select('name', 'unit')
            ->distinct()
            ->orderBy('name')
            ->get();

        return view('pos.menus', compact('menus', 'wmsItems', 'activeLocation'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateMenu($request);

        DB::transaction(function () use ($validated) {
            $menu = PosMenu::create([
                'name' => $validated['name'],
                'category' => $validated['category'],
                'price' => $validated['price'],
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'],
            ]);

            $this->syncIngredients($menu, $validated['ingredients'] ?? []);
        });

        return redirect()->route('pos.menus.index')
            ->with('success', 'Menu POS & resep bahan baku berhasil ditambahkan.');
    }

    public function update(Request $request, PosMenu $menu)
    {
        $validated = $this->validateMenu($request);

        DB::transaction(function () use ($menu, $validated) {
            $menu->update([
                'name' => $validated['name'],
                'category' => $validated['category'],
                'price' => $validated['price'],
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'],
            ]);

            $menu->ingredients()->delete();
            $this->syncIngredients($menu, $validated['ingredients'] ?? []);
        });

        return redirect()->route('pos.menus.index')
            ->with('success', "Menu '{$menu->name}' berhasil diperbarui.");
    }

    public function destroy(PosMenu $menu)
    {
        $name = $menu->name;
        $menu->delete();

        return redirect()->route('pos.menus.index')
            ->with('success', "Menu '{$name}' berhasil dihapus.");
    }

    private function validateMenu(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'ingredients' => ['nullable', 'array'],
            'ingredients.*.item_name' => ['required_with:ingredients.*.quantity', 'nullable', 'string', 'max:255'],
            'ingredients.*.unit' => ['nullable', 'string', 'max:50'],
            'ingredients.*.quantity' => ['required_with:ingredients.*.item_name', 'nullable', 'numeric', 'min:0.01'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        return $validated;
    }

    private function syncIngredients(PosMenu $menu, array $ingredients): void
    {
        foreach ($ingredients as $ing) {
            $name = trim((string) ($ing['item_name'] ?? ''));
            $qty = (float) ($ing['quantity'] ?? 0);
            if ($name === '' || $qty <= 0) {
                continue;
            }

            PosMenuIngredient::create([
                'pos_menu_id' => $menu->id,
                'item_name' => $name,
                'unit' => trim((string) ($ing['unit'] ?? 'pcs')) ?: 'pcs',
                'quantity' => $qty,
            ]);
        }
    }
}
