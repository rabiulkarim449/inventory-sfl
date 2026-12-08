<?php

namespace ME\SflInventory\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use ME\SflInventory\Models\ManualChallanSize;
use ME\SflInventory\Support\ManualChallanTypes;

/**
 * Manual Challan > Size: the size-wise columns of the Shipment & Sizeset challan.
 * Active sizes appear on the challan form in Sort Order.
 */
class ManualChallanSizeController extends Controller
{
    private const PERM = 'inv_mc_size';

    public function index(Request $request): View
    {
        $this->authorize(self::PERM . '.list');

        $sizes = ManualChallanSize::query()
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%' . $request->search . '%'))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->ordered()
            ->paginate(50)
            ->withQueryString();

        return view('sfl-inventory::admin.manual-challan-sizes.index', compact('sizes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize(self::PERM . '.add');
        $data = $this->validated($request);
        $data['created_by'] = auth()->id();
        ManualChallanSize::create($data);
        ManualChallanTypes::flushSizes();

        return back()->with('success', "Size {$data['name']} added.");
    }

    public function update(Request $request, ManualChallanSize $size): RedirectResponse
    {
        $this->authorize(self::PERM . '.edit');
        $data = $this->validated($request, $size);

        // Challans keep the size by its name: a size already used keeps it.
        if ($data['name'] !== $size->name && $size->isUsed()) {
            return back()->with('error', "Size {$size->name} is already used on a challan, so its name cannot be changed. Make it Inactive and add a new size instead.");
        }

        $size->update($data);
        ManualChallanTypes::flushSizes();

        return back()->with('success', "Size {$size->name} updated.");
    }

    public function destroy(ManualChallanSize $size): RedirectResponse
    {
        $this->authorize(self::PERM . '.delete');

        if ($size->isUsed()) {
            return back()->with('error', "Size {$size->name} is used on a challan and cannot be deleted. Make it Inactive to hide it from new challans.");
        }

        $size->delete();
        ManualChallanTypes::flushSizes();

        return back()->with('success', "Size {$size->name} deleted.");
    }

    private function validated(Request $request, ?ManualChallanSize $size = null): array
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);

        $data = $request->validate([
            // The name is a form field key and a column heading: letters, digits and - / . + space only.
            'name' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9][A-Za-z0-9\/\.\+\- ]*$/',
                Rule::notIn(ManualChallanTypes::EXTRA_COLUMNS),
                Rule::unique('inv_manual_challan_sizes', 'name')->ignore($size?->id)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['nullable', 'boolean'],
        ], ['name.regex' => 'Use letters, digits, space and - / . + only.', 'name.not_in' => 'This name is reserved.']);

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        return $data;
    }
}
