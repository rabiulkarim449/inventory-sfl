{{-- props: category (optional, for edit), parents --}}
<div class="row">
<div class="col-md-3 mb-3">
    <label class="form-label">Name <span class="text-danger">*</span></label>
    <input type="text" name="name" class="form-control form-control-sm" value="{{ old('name', $category?->name ?? '') }}" required>
</div>
<div class="col-md-3 mb-3">
    <label class="form-label">Code</label>
    <input type="text" name="code" class="form-control form-control-sm" value="{{ old('code', $category?->code ?? '') }}">
</div>
<div class="col-md-3 mb-3">
    <label class="form-label">Parent Category</label>
    <select name="parent_id" class="form-control form-control-sm inv-select2">
        <option value="">— None (top level) —</option>
        @foreach($parents as $parent)
            @continue(isset($category) && $parent->id === $category?->id)
            <option value="{{ $parent->id }}" @selected(old('parent_id', $category?->parent_id ?? '') == $parent->id)>{{ $parent->name }}</option>
        @endforeach
    </select>
</div>
<div class="col-md-3 mb-3">
    <label class="form-label">Item Code Prefix</label>
    <input type="text" name="item_code_prefix" class="form-control form-control-sm" maxlength="30" placeholder="e.g. SFL-SW-" value="{{ old('item_code_prefix', $category?->item_code_prefix ?? '') }}">
</div>
<div class="col-md-3 mb-3">
    <label class="form-label">Start No</label>
    <input type="number" name="item_code_start" class="form-control form-control-sm" min="1" placeholder="e.g. 200" value="{{ old('item_code_start', $category?->item_code_start ?? '') }}">
</div>
<div class="col-md-6 mb-3 small text-muted">
    With a prefix, a new item in this category gets its code by itself: prefix + next number (e.g. SFL-SW-200, SFL-SW-201 …).
    Leave the prefix blank to type item codes by hand. A sub-category without a prefix uses its parent's.
</div>
<div class="col-md-3 mb-3 d-flex align-items-center"><div class="custom-control custom-switch mb-4">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" class="custom-control-input" id="categoryActive{{ $category?->id ?? 'new' }}"
        @checked(old('is_active', $category?->is_active ?? true))>
    <label class="custom-control-label" for="categoryActive{{ $category?->id ?? 'new' }}">Active</label>
</div>
</div></div>
