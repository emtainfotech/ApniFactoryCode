@extends('layout')
@section('title', 'Seller Return Review ' . $rma->rma_number)
@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h4 class="mb-0 fw-bold text-danger">{{ $rma->rma_number }}
                    <span class="badge bg-{{ $rma->status_badge_color }} ms-2">{{ \App\Models\ReturnRequest::statusLabel($rma->status) }}</span>
                </h4>
                <small class="text-muted">Order #{{ $rma->orderno }} • Buyer: {{ $rma->customer?->name ?? 'Buyer' }} • SLA Deadline: {{ $rma->seller_response_deadline?->format('d M Y H:i') ?? '-' }}</small>
            </div>
            <a href="{{ route('seller.returns.index') }}" class="btn btn-outline-secondary btn-sm">Back to Return Queue</a>
        </div>

        @if(session('success'))
            <div class="alert alert-success border-0 bg-success text-white py-2">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger border-0 py-2">{{ $errors->first() }}</div>
        @endif

        <div class="row g-3">
            <div class="col-lg-7">
                <div class="card mb-3">
                    <div class="card-header bg-light fw-bold">Returned Items &amp; Specific Pack Sizes</div>
                    <div class="card-body table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr><th>Product</th><th>Pack Size</th><th>Shade</th><th>Ordered</th><th>Return Qty</th><th>Amount</th></tr>
                            </thead>
                            <tbody>
                                @foreach($rma->items as $item)
                                    <tr>
                                        <td class="fw-semibold">{{ $item->product_name }}</td>
                                        <td><span class="badge bg-light text-dark">{{ $item->pack_size }}</span></td>
                                        <td>{{ $item->color }}</td>
                                        <td>{{ $item->ordered_qty }}</td>
                                        <td class="fw-bold text-danger">{{ $item->return_qty }}</td>
                                        <td class="fw-bold">₹{{ number_format($item->line_total, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header bg-light fw-bold">Buyer Claim &amp; Evidence</div>
                    <div class="card-body">
                        <p class="mb-1"><strong>Reason:</strong> {{ $rma->reason_label }}</p>
                        <p class="mb-1"><strong>Preferred Resolution:</strong> {{ strtoupper($rma->return_type) }}</p>
                        <p class="mb-2"><strong>Buyer Remarks:</strong> {{ $rma->buyer_remarks ?: 'None' }}</p>
                        @if($rma->batch_number || $rma->mfg_date || $rma->shade_code)
                            <div class="p-2 bg-light rounded small mb-2">
                                Batch: {{ $rma->batch_number ?? '-' }} | Mfg: {{ $rma->mfg_date ?? '-' }} | Shade: {{ $rma->shade_code ?? '-' }}
                            </div>
                        @endif
                        <div class="d-flex flex-wrap gap-2">
                            @forelse($rma->evidence as $ev)
                                <a href="{{ asset('storage/' . $ev->file_path) }}" target="_blank" class="border rounded p-2 text-decoration-none text-dark">
                                    <div class="small fw-bold">{{ strtoupper($ev->media_type) }} ({{ $ev->uploader_role }})</div>
                                    <small>{{ $ev->original_filename ?? basename($ev->file_path) }}</small>
                                </a>
                            @empty
                                <span class="text-muted small">No attachments uploaded.</span>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header bg-light fw-bold">Status History</div>
                    <div class="card-body">
                        @foreach($rma->statusHistory as $h)
                            <div class="border-start border-3 border-secondary ps-3 pb-2 mb-2">
                                <div class="fw-bold small">{{ \App\Models\ReturnRequest::statusLabel($h->to_status) }} <small class="text-muted">({{ $h->created_at?->format('d M Y H:i') }})</small></div>
                                <div class="small text-muted">{{ $h->remarks }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-warning">
                    <div class="card-header bg-warning text-dark fw-bold">Seller Response Actions (48h SLA)</div>
                    <div class="card-body">
                        @if($rma->isTerminal())
                            <div class="alert alert-secondary mb-0">
                                This return request is finalized (<strong>{{ $rma->status }}</strong>).
                            </div>
                        @else
                            <div class="alert alert-info small py-2 mb-3">
                                Note: Final approval, reverse pickup &amp; financial refund adjustments are controlled by Apni Factory Admin. If disputing a claim, a valid reason &amp; supporting evidence upload are mandatory.
                            </div>
                            <form method="POST" action="{{ route('seller.returns.respond', $rma->id) }}" enctype="multipart/form-data">
                                @csrf
                                <div class="mb-2">
                                    <label class="form-label small fw-bold">Choose Action</label>
                                    <select name="action" class="form-select form-select-sm" required>
                                        <option value="accept">Accept Return Request</option>
                                        <option value="offer_replacement">Offer Direct Replacement</option>
                                        <option value="dispute">Dispute Return (Requires Reason &amp; Evidence)</option>
                                        <option value="request_info">Request Additional Buyer Photos/Info</option>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-bold">Reason / Summary</label>
                                    <input type="text" name="reason" class="form-control form-control-sm" placeholder="Mandatory if disputing...">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small fw-bold">Detailed Response Notes</label>
                                    <textarea name="comments" class="form-control form-control-sm no-nicedit" rows="3" placeholder="Provide batch QC notes, packing details, or replacement schedule..."></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold">Dispatch / Packing Evidence (Mandatory for Dispute)</label>
                                    <input type="file" name="evidence" class="form-control form-control-sm">
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm w-100">Submit Seller Response</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
