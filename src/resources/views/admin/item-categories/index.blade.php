@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Item Categories') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 inv-module">
    @include('sfl-inventory::admin.partials.alerts')
    @include('sfl-inventory::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Item Categories</h4>
            <div>
                @can('inv_item_category.delete')
                    <button type="button" class="btn btn-sm ui-act ui-act-delete" data-toggle="modal" data-target="#categoryTrashModal" title="Trash"><i class="fa-solid fa-trash"></i> Trash<span class="ui-btn-count">{{ $trashedCategories->count() }}</span></button>
                @endcan
                @can('inv_item_category.add')
                    <button type="button" class="btn btn-sm ui-act ui-act-create" data-toggle="modal" data-target="#createCategoryModal" title="Add Category"><i class="fa-solid fa-plus"></i> Add Category</button>
                @endcan
            </div>
        </div>
        <div class="card-body">
            <form method="GET" class="row mb-3 align-items-end">
                <div class="col-md-3 mb-2">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search name" value="{{ request('search') }}">
                </div>
                <div class="col-md-3 mb-2">
                    <select name="parent_id" class="form-control form-control-sm inv-select2">
                        <option value="">All Parents</option>
                        @foreach($parents as $parent)
                            <option value="{{ $parent->id }}" @selected(request('parent_id') == $parent->id)>{{ $parent->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 mb-2">
                    <select name="status" class="form-control form-control-sm inv-select2">
                        <option value="">All Status</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-md-3 mb-2 d-flex align-items-end flex-wrap gap-1">
                    <button type="submit" class="btn btn-sm ui-act ui-act-filter" title="Filter"><i class="fa-solid fa-filter"></i> Filter</button>
                    <a href="{{ route('inventory.item-categories.index') }}" class="btn btn-sm ui-act ui-act-reset" title="Reset"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Code</th>
                            <th>Item Code Series</th>
                            <th>Parent</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($categories as $category)
                            <tr>
                                <td>{{ $loop->iteration + $categories->firstItem() - 1 }}</td>
                                <td>{{ $category->name }}</td>
                                <td>{{ $category->code }}</td>
                                <td>{{ $category->item_code_prefix ? $category->item_code_prefix . str_pad((string) ($category->item_code_start ?: 1), max(3, strlen((string) ($category->item_code_start ?: 1))), '0', STR_PAD_LEFT) . ' …' : '—' }}</td>
                                <td>{{ $category->parent?->name ?? '—' }}</td>
                                <td>
                                    <span class="badge badge-{{ $category->is_active ? 'success' : 'secondary' }}">
                                        {{ $category->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="text-right">
                                    <button type="button" class="btn-custom ui-act ui-act-view" data-toggle="modal"
                                        data-target="#viewCategoryModal{{ $category->id }}" title="View"><i class="fa-solid fa-eye"></i></button>
                                    @can('inv_item_category.edit')
                                        <button type="button" class="btn-custom ui-act ui-act-edit" data-toggle="modal"
                                            data-target="#editCategoryModal{{ $category->id }}" title="Edit"><i class="fa-solid fa-pen-to-square"></i></button>
                                    @endcan
                                    @can('inv_item_category.delete')
                                        <button type="button" class="btn-custom ui-act ui-act-delete" data-toggle="modal"
                                            data-target="#deleteCategoryModal" data-action="{{ route('inventory.item-categories.destroy', $category) }}" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                    @endcan
                                </td>
                            </tr>

                            <div class="modal fade" id="viewCategoryModal{{ $category->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Category Details</h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                        </div>
                                        <div class="modal-body">
                                            <dl class="row mb-0">
                                                <dt class="col-sm-4">Name</dt><dd class="col-sm-8">{{ $category->name }}</dd>
                                                <dt class="col-sm-4">Code</dt><dd class="col-sm-8">{{ $category->code ?: '—' }}</dd>
                                                <dt class="col-sm-4">Item Code Prefix</dt><dd class="col-sm-8">{{ $category->item_code_prefix ?: '—' }}</dd>
                                                <dt class="col-sm-4">Start No</dt><dd class="col-sm-8">{{ $category->item_code_start ?: '—' }}</dd>
                                                <dt class="col-sm-4">Parent Category</dt><dd class="col-sm-8">{{ $category->parent?->name ?? '—' }}</dd>
                                                <dt class="col-sm-4">Status</dt>
                                                <dd class="col-sm-8">
                                                    <span class="badge badge-{{ $category->is_active ? 'success' : 'secondary' }}">
                                                        {{ $category->is_active ? 'Active' : 'Inactive' }}
                                                    </span>
                                                </dd>
                                            </dl>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-sm ui-act ui-act-cancel" data-dismiss="modal" title="Close"><i class="fa-solid fa-ban"></i> Close</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            @can('inv_item_category.edit')
                                <div class="modal fade" id="editCategoryModal{{ $category->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('inventory.item-categories.update', $category) }}">
                                                @csrf @method('PUT')
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Category</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                                </div>
                                                <div class="modal-body">
                                                    @include('sfl-inventory::admin.item-categories.partials.fields', ['category' => $category, 'parents' => $parents])
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-sm ui-act ui-act-cancel" data-dismiss="modal" title="Cancel"><i class="fa-solid fa-ban"></i> Cancel</button>
                                                    <button type="submit" class="btn btn-sm ui-act ui-act-save" title="Update"><i class="fa-solid fa-floppy-disk"></i> Update</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endcan
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">No categories found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $categories->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@can('inv_item_category.add')
    <div class="modal fade" id="createCategoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="{{ route('inventory.item-categories.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Add Category</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        @include('sfl-inventory::admin.item-categories.partials.fields', ['category' => null, 'parents' => $parents])
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm ui-act ui-act-cancel" data-dismiss="modal" title="Cancel"><i class="fa-solid fa-ban"></i> Cancel</button>
                        <button type="submit" class="btn btn-sm ui-act ui-act-save" title="Save"><i class="fa-solid fa-floppy-disk"></i> Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endcan

@include('sfl-inventory::admin.partials.delete-confirm-modal', ['modalId' => 'deleteCategoryModal', 'label' => 'category'])
@include('sfl-inventory::admin.partials.trash-modal', [
    'modalId' => 'categoryTrashModal',
    'label' => 'Item Category',
    'rows' => $trashedCategories,
    'restoreRoute' => 'inventory.item-categories.restore',
    'forceRoute' => 'inventory.item-categories.force-destroy',
    'canRestore' => auth()->user()->can('inv_item_category.delete'),
    'canForce' => auth()->user()->can('inv_item_category.force_delete'),
])
@include('sfl-inventory::admin.partials.select2-init')
@endsection
