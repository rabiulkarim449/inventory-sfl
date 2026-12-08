@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Manual Challan Sizes') }}</title>
@endsection

@section('contents')
<div class="flex-grow-1 inv-module">
    @include('sfl-inventory::admin.partials.alerts')
    @include('sfl-inventory::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Manual Challan Sizes</h4>
            @can('inv_mc_size.add')
                <button type="button" class="btn btn-sm ui-act ui-act-create" data-toggle="modal" data-target="#createMcSizeModal" title="Add Size"><i class="fa-solid fa-plus"></i> Add Size</button>
            @endcan
        </div>
        <div class="card-body">
            <p class="small text-muted mb-3">
                The size columns of the <b>Shipment &amp; Sizeset</b> challan. Active sizes appear on the challan form in Sort Order (smallest first).
                A size already used on a challan cannot be renamed or deleted: make it Inactive to hide it from new challans.
            </p>

            <form method="GET" class="row mb-3 align-items-end">
                <div class="col-md-3 mb-2">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search name" value="{{ request('search') }}">
                </div>
                <div class="col-md-3 mb-2">
                    <select name="status" class="form-control form-control-sm">
                        <option value="">All Status</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-md-3 mb-2 d-flex align-items-end flex-wrap gap-1">
                    <button type="submit" class="btn btn-sm ui-act ui-act-filter" title="Filter"><i class="fa-solid fa-filter"></i> Filter</button>
                    <a href="{{ route('inventory.manual-challan-sizes.index') }}" class="btn btn-sm ui-act ui-act-reset" title="Reset"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle">
                    <thead>
                        <tr><th style="width:50px">#</th><th>Name</th><th>Sort Order</th><th>Status</th><th class="text-right">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($sizes as $size)
                            <tr>
                                <td>{{ $loop->iteration + $sizes->firstItem() - 1 }}</td>
                                <td><b>{{ $size->name }}</b></td>
                                <td>{{ $size->sort_order }}</td>
                                <td>
                                    <span class="badge badge-{{ $size->is_active ? 'success' : 'secondary' }}">{{ $size->is_active ? 'Active' : 'Inactive' }}</span>
                                </td>
                                <td class="text-right text-nowrap">
                                    @can('inv_mc_size.edit')
                                        <button type="button" class="btn-custom ui-act ui-act-edit" data-toggle="modal" data-target="#editMcSizeModal{{ $size->id }}" title="Edit"><i class="fa-solid fa-pen-to-square"></i></button>
                                    @endcan
                                    @can('inv_mc_size.delete')
                                        <form method="POST" action="{{ route('inventory.manual-challan-sizes.destroy', $size) }}" class="d-inline" onsubmit="return confirm('Delete size {{ $size->name }}?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn-custom ui-act ui-act-delete" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                            @can('inv_mc_size.edit')
                                <div class="modal fade" id="editMcSizeModal{{ $size->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('inventory.manual-challan-sizes.update', $size) }}">
                                                @csrf @method('PUT')
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Size</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                                </div>
                                                <div class="modal-body">
                                                    @include('sfl-inventory::admin.manual-challan-sizes.fields', ['size' => $size, 'suffix' => $size->id])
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
                            <tr><td colspan="5" class="text-center text-muted">No sizes found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $sizes->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

@can('inv_mc_size.add')
    <div class="modal fade" id="createMcSizeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('inventory.manual-challan-sizes.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Add Size</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        @include('sfl-inventory::admin.manual-challan-sizes.fields', ['size' => null, 'suffix' => 'New'])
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
@endsection
