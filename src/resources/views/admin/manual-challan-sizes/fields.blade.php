{{-- props: size (ManualChallanSize or null when adding), suffix (unique id part) --}}
@php $nextOrder = $size ? $size->sort_order : ((int) \ME\SflInventory\Models\ManualChallanSize::max('sort_order') + 10); @endphp
<div class="row">
    <div class="col-md-5 mb-3">
        <label class="form-label">Name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control form-control-sm" value="{{ $size?->name ?? old('name') }}" maxlength="30" placeholder="e.g. 4XL" required>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Sort Order</label>
        <input type="number" name="sort_order" class="form-control form-control-sm" value="{{ $nextOrder }}" min="0">
    </div>
    <div class="col-md-3 mb-3 d-flex align-items-end">
        <div class="custom-control custom-switch mb-2">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" class="custom-control-input" id="mcSizeActive{{ $suffix }}" @checked($size?->is_active ?? true)>
            <label class="custom-control-label" for="mcSizeActive{{ $suffix }}">Active</label>
        </div>
    </div>
</div>
