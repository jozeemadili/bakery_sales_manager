<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MaterialController extends Controller
{
    public function index()
    {
        return view('materials.index', ['materials' => Material::with('units')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $material = DB::transaction(function () use ($request) {
            $material = Material::create($this->validated($request));
            $this->syncUnits($material, $request);

            return $material;
        });

        return $request->expectsJson()
            ? response()->json([
                'id' => $material->id, 'name' => $material->name, 'label' => $material->name.' ('.$material->base_unit.')',
                'base' => $material->base_unit, 'units' => $material->load('units')->unitOptions(),
            ])
            : back()->with('success', __('Material saved.'));
    }

    public function show(Material $material)
    {
        return view('materials.show', [
            'material' => $material->load('units'),
            'movements' => StockMovement::where(['location' => 'material', 'item_type' => 'material', 'item_id' => $material->id])
                ->latest('id')->paginate(30),
        ]);
    }

    public function edit(Material $material)
    {
        return view('materials.edit', ['material' => $material->load('units')]);
    }

    public function update(Request $request, Material $material)
    {
        DB::transaction(function () use ($request, $material) {
            $data = $this->validated($request);
            $data['is_active'] = $request->boolean('is_active');
            $material->update($data);
            $this->syncUnits($material, $request);
        });

        return redirect()->route('materials.index')->with('success', __('Material saved.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'base_unit' => ['required', Rule::in(array_keys(Material::BASE_UNITS))],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
            'units' => ['array'],
            'units.*.name' => ['nullable', 'string', 'max:40'],
            'units.*.factor' => ['nullable', 'numeric', 'gt:0'],
        ]);
        unset($data['units']);
        $data['reorder_level'] = (float) ($data['reorder_level'] ?? 0);

        return $data;
    }

    /** Purchase units such as "Bag = 50 kg" or "Jerrycan = 20 L". */
    private function syncUnits(Material $material, Request $request): void
    {
        $material->units()->delete();
        foreach ((array) $request->input('units', []) as $u) {
            if (filled($u['name'] ?? null) && (float) ($u['factor'] ?? 0) > 0) {
                $material->units()->create(['name' => $u['name'], 'factor' => $u['factor']]);
            }
        }
    }
}
