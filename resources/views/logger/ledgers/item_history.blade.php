@extends('layouts.logger')

@section('inner_content')
<div class="row mb-4 align-items-center">
    <div class="col-md-8">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('ledgers.index', ['warehouse_id' => $warehouse->id]) }}" class="btn btn-outline-secondary btn-sm me-1 rounded-circle" style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;">
                <i class="bi bi-arrow-left"></i>
            </a>
            @if($item->photo)
                <img src="{{ Storage::url($item->photo) }}" class="rounded shadow-sm border" style="width: 50px; height: 50px; object-fit: cover;" alt="{{ $item->name }}">
            @else
                <div class="bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: inline-flex; align-items: center; justify-content: center;">
                    <i class="bi bi-clock-history fs-3 text-primary"></i>
                </div>
            @endif
            <div>
                <h1 class="fw-bold mb-0 text-dark" style="font-size: 1.75rem;">{{ $item->name }}</h1>
                <div class="text-muted small text-uppercase fw-bold tracking-wider">
                    <i class="bi bi-building me-1"></i> {{ $warehouse->name }} • {{ $item->specification }}
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4 text-md-end">
        <a href="{{ route('logger.warehouse.dashboard', $warehouse->id) }}" class="btn btn-outline-primary shadow-sm mb-3">
            <i class="bi bi-speedometer2 me-1"></i> Dashboard
        </a>
        <div class="card border-0 shadow-sm bg-primary text-white">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="text-start">
                        <div class="small text-white-50 text-uppercase fw-bold">Stock on Hand</div>
                        <div class="h3 mb-0 fw-bold">{{ number_format($balance, 2) }} <span class="fs-6 fw-normal opacity-75">{{ $item->unit }}</span></div>
                    </div>
                    <i class="bi bi-stack fs-1 opacity-25"></i>
                </div>
            </div>
        </div>
    </div>
</div>

@if(isset($negativeBalanceDiagnostic) && $negativeBalanceDiagnostic)
<div class="alert alert-danger shadow-sm border-0 mb-4" role="alert">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center">
            <i class="bi bi-exclamation-triangle-fill fs-3 me-3 text-danger"></i>
            <div>
                <h5 class="alert-heading fw-bold mb-1">Negative Balance Anomaly Detected</h5>
                <p class="mb-0">
                    A diagnostic check detected that the balance became negative at a point in time. The first entry causing a negative balance is Entry <strong>#{{ $negativeBalanceDiagnostic['entry_id'] }}</strong> (Balance: <strong>{{ number_format($negativeBalanceDiagnostic['balance'], 2) }} {{ $item->unit }}</strong>).
                </p>
            </div>
        </div>
        <div>
            <a href="{{ route('ledgers.show', $negativeBalanceDiagnostic['entry_id']) }}" class="btn btn-outline-danger btn-sm shadow-sm">
                <i class="bi bi-box-arrow-up-right me-1"></i> View Entry #{{ $negativeBalanceDiagnostic['entry_id'] }}
            </a>
        </div>
    </div>
</div>
@else
<div class="alert alert-success alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
    <div class="d-flex align-items-center">
        <i class="bi bi-check-circle-fill fs-4 me-3 text-success"></i>
        <div>
            <h6 class="alert-heading fw-bold mb-0">Diagnostic Check Passed</h6>
            <div class="small">No discrepancy was found in this ledger history. Stock balance remained consistent and non-negative throughout all recorded entries.</div>
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-4">
        <form action="{{ route('ledgers.item_history', ['warehouse' => $warehouse->id, 'item' => $item->id]) }}" method="GET" class="row g-3 align-items-end">
            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted text-uppercase">Start Date</label>
                <input type="text" class="form-control date-mask" placeholder="MM/DD/YYYY" value="{{ request('start_date') ? \Carbon\Carbon::parse(request('start_date'))->format('m/d/Y') : '' }}">
                <input type="hidden" name="start_date" value="{{ request('start_date') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted text-uppercase">End Date</label>
                <input type="text" class="form-control date-mask" placeholder="MM/DD/YYYY" value="{{ request('end_date') ? \Carbon\Carbon::parse(request('end_date'))->format('m/d/Y') : '' }}">
                <input type="hidden" name="end_date" value="{{ request('end_date') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted text-uppercase">Entry Type</label>
                <select name="type" class="form-select">
                    <option value="">All Types</option>
                    <option value="IN" {{ request('type') === 'IN' ? 'selected' : '' }}>IN</option>
                    <option value="OUT" {{ request('type') === 'OUT' ? 'selected' : '' }}>OUT</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted text-uppercase">Action</label>
                <select name="action" class="form-select">
                    <option value="">All Actions</option>
                    <option value="TRANSFER" {{ request('action') === 'TRANSFER' ? 'selected' : '' }}>Transfer</option>
                    <option value="DELIVERY" {{ request('action') === 'DELIVERY' ? 'selected' : '' }}>Delivery</option>
                    <option value="RETURN_ASSET" {{ request('action') === 'RETURN_ASSET' ? 'selected' : '' }}>Return Asset</option>
                    <option value="RETURN_ALLOCATION" {{ request('action') === 'RETURN_ALLOCATION' ? 'selected' : '' }}>Return Allocation</option>
                    <option value="ALLOCATE" {{ request('action') === 'ALLOCATE' ? 'selected' : '' }}>Allocate</option>
                    <option value="DISPOSE" {{ request('action') === 'DISPOSE' ? 'selected' : '' }}>Dispose</option>
                    <option value="UTILIZE" {{ request('action') === 'UTILIZE' ? 'selected' : '' }}>Utilize</option>
                    <option value="LOST" {{ request('action') === 'LOST' ? 'selected' : '' }}>Lost</option>
                    <option value="REJECT" {{ request('action') === 'REJECT' ? 'selected' : '' }}>Reject</option>
                    <option value="MAINTENANCE" {{ request('action') === 'MAINTENANCE' ? 'selected' : '' }}>Maintenance</option>
                    <option value="CORRECTION" {{ request('action') === 'CORRECTION' ? 'selected' : '' }}>Correction</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted text-uppercase">Allocation</label>
                <select name="allocation_id" class="form-select">
                    <option value="">All Allocations</option>
                    @foreach($allocations as $alloc)
                        <option value="{{ $alloc->id }}" {{ request('allocation_id') == $alloc->id ? 'selected' : '' }}>
                            {{ $alloc->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="bi bi-filter"></i> Filter
                </button>
                <a href="{{ route('ledgers.item_history', ['warehouse' => $warehouse->id, 'item' => $item->id]) }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="fw-bold text-secondary text-uppercase mb-0 fs-6">
            <i class="bi bi-list-ul me-1"></i> Movement History
        </h5>
        <div class="d-flex gap-2">
            <a href="{{ route('ledgers.item_history.print', ['warehouse' => $warehouse->id, 'item' => $item->id] + request()->query()) }}" 
               target="_blank" class="btn btn-outline-dark btn-sm shadow-sm">
                <i class="bi bi-printer me-1"></i> Print Ledger
            </a>
            @unless(Auth::user()->isViewer() || ($isViewOnly ?? false))
            <a href="{{ route('ledgers.create', ['warehouse_id' => $warehouse->id, 'item_id' => $item->id]) }}" class="btn btn-primary btn-sm shadow-sm">
                <i class="bi bi-plus-circle me-1"></i> Add Entry
            </a>
            @endunless
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">Date</th>
                        <th>ID</th>
                        <th>Type</th>
                        <th>Action</th>
                        <th>Allocation</th>
                        <th class="text-end">IN</th>
                        <th class="text-end">OUT</th>
                        <th>Running Balance</th>
                        <th>Reference Nos.</th>
                        <th class="pe-4">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @php $runningBal = $openingBalance; @endphp
                    @forelse($ledgers as $ledger)
                    @php
                        $displayBal = $ledger->running_balance ?? $runningBal;
                        if ($ledger->type === 'IN') {
                            $runningBal -= $ledger->quantity;
                        } else {
                            $runningBal += $ledger->quantity;
                        }
                    @endphp
                    <tr onclick="window.location='{{ route('ledgers.show', $ledger) }}'" style="cursor: pointer;" class="hover-bg-light">
                        <td class="ps-4">
                            <div class="fw-bold">{{ $ledger->entry_date ? $ledger->entry_date->format('M d, Y') : 'N/A' }}</div>
                        </td>
                        <td class="small text-muted">
                            #{{ $ledger->id }}
                        </td>
                        <td>
                            <span class="badge {{ $ledger->type === 'IN' ? 'bg-success' : 'bg-danger' }} rounded-pill px-3">
                                {{ $ledger->type }}
                            </span>
                        </td>
                        <td>
                            <span class="small fw-bold text-uppercase px-2 py-1 bg-light rounded border">{{ $ledger->action }}</span>
                        </td>
                        <td class="small">
                            {{ $ledger->allocation->name ?? 'N/A' }}
                        </td>
                        <td class="fw-bold text-end">
                            @if($ledger->type === 'IN')
                                {{ $ledger->quantity }} <small class="text-muted fw-normal">{{ $item->unit }}</small>
                            @else
                                -
                            @endif
                        </td>
                        <td class="fw-bold text-end">
                            @if($ledger->type === 'OUT')
                                {{ $ledger->quantity }} <small class="text-muted fw-normal">{{ $item->unit }}</small>
                            @else
                                -
                            @endif
                        </td>
                        <td class="fw-bold {{ $displayBal < 0 ? 'text-danger' : 'text-primary' }}">
                            {{ number_format($displayBal, 2) }} <small class="text-muted fw-normal">{{ $item->unit }}</small>
                        </td>
                        <td>
                            @if($ledger->po_number)
                                <div class="small"><span class="text-muted">PO:</span> <span class="fw-bold">{{ $ledger->po_number }}</span></div>
                            @endif
                            @if($ledger->delivery_receipt)
                                <div class="small"><span class="text-muted">DR:</span> <span class="fw-bold">{{ $ledger->delivery_receipt }}</span></div>
                            @endif
                            @if($ledger->offical_receipt)
                                <div class="small"><span class="text-muted">OR:</span> <span class="fw-bold">{{ $ledger->offical_receipt }}</span></div>
                            @endif
                        </td>
                        <td class="pe-4 small text-muted">
                            <div class="text-truncate" style="max-width: 150px;" title="{{ $ledger->remarks }}">
                                {{ $ledger->remarks ?? 'N/A' }}
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center py-5 text-muted">
                            <i class="bi bi-search fs-2 d-block mb-3"></i>
                            No movements found for this item in this warehouse.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                @if($ledgers->isNotEmpty())
                <tfoot>
                    <tr class="fw-bold">
                        <td colspan="5" class="text-end pe-3">Total:</td>
                        <td class="text-end">{{ number_format($totalIn, 2) }} <small class="text-muted fw-normal">{{ $item->unit }}</small></td>
                        <td class="text-end">{{ number_format($totalOut, 2) }} <small class="text-muted fw-normal">{{ $item->unit }}</small></td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
    @if($ledgers->hasPages())
    <div class="card-footer bg-white py-3">
        {{ $ledgers->appends(request()->query())->links() }}
    </div>
    @endif
</div>

@if(isset($lowStockAlert) && $lowStockAlert)
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1080;">
    <div class="toast align-items-center text-dark bg-warning border-0" role="alert" aria-live="assertive" aria-atomic="true" id="toast-low-stock" data-bs-delay="10000">
        <div class="d-flex">
            <div class="toast-body">
                <strong class="text-dark"><i class="bi bi-exclamation-triangle-fill me-1 text-danger"></i> Low Stock Alert!</strong><br>
                <span>The stock of <strong>{{ $lowStockAlert['item_name'] }}</strong> in <strong>{{ $lowStockAlert['warehouse_name'] }}</strong> is currently at <strong>{{ number_format($lowStockAlert['current_stock'], 2) }} {{ $lowStockAlert['unit'] }}</strong>, which is below the threshold of <strong>{{ number_format($lowStockAlert['threshold'], 2) }} {{ $lowStockAlert['unit'] }}</strong>.</span>
            </div>
            <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toastEl = document.getElementById('toast-low-stock');
        if (toastEl) {
            const toast = new bootstrap.Toast(toastEl);
            toast.show();
        }
    });
</script>
@endif
@endsection
