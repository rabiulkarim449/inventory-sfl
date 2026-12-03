@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Add Item') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 inv-module">
    @include('sfl-inventory::admin.partials.alerts')
    @include('sfl-inventory::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Add Item</h4>
            <a href="{{ route('inventory.items.index') }}" class="btn btn-sm ui-act ui-act-back" title="Back"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('inventory.items.store') }}">
                @csrf
                @include('sfl-inventory::admin.items.partials.fields')
                <button type="submit" class="btn btn-sm ui-act ui-act-save" title="Save Item"><i class="fa-solid fa-floppy-disk"></i> Save Item</button>
                <a href="{{ route('inventory.items.index') }}" class="btn btn-sm ui-act ui-act-cancel" title="Cancel"><i class="fa-solid fa-ban"></i> Cancel</a>
            </form>
        </div>
    </div>
</div>

@include('sfl-inventory::admin.partials.select2-init')

@push('js')
<script>
// Item code: a category with a code series (Masters → Item Categories) fills in its next code;
// a buyer item, or a code the user typed, is left alone. The server takes the next free number on save.
$(function () {
    var $form = $('form[action="{{ route('inventory.items.store') }}"]');
    var $code = $form.find('[name=item_code]'), $auto = $form.find('[name=item_code_auto]'), $cat = $form.find('[name=category_id]');
    var $buyers = $form.find('[name="buyer_ids[]"], [name="msfl_buyer_ids[]"]'), $hint = $('#itemCodeHint');
    var defaultHint = $hint.text(), seq = 0;
    var isAuto = function () { return $code.val() === '' || $code.val() === $auto.val(); };
    var hasBuyer = function () { return ($buyers.val() || []).length > 0; };
    function refresh() {
        if (!isAuto()) return;
        var mine = ++seq;
        if (hasBuyer() || !$cat.val()) {
            $code.val(''); $auto.val('');
            $hint.text(hasBuyer() ? 'Buyer item — type the item code yourself.' : defaultHint);
            return;
        }
        $.getJSON('{{ route('inventory.items.next-code') }}', { category_id: $cat.val() }, function (r) {
            if (mine !== seq || !isAuto()) return;
            $code.val(r.code || ''); $auto.val(r.code || '');
            $hint.text(r.code ? 'Next code of this category. If someone saves this number first, the next free one is used.' : 'This category has no code series — type the item code yourself.');
        });
    }
    $cat.on('change', refresh);
    $buyers.on('change', refresh);
    if ($cat.val() && $code.val() === '') refresh();
});
</script>
@endpush
@endsection
