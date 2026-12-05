@extends('layout')
@section('title', 'Inspect Return ' . $rma->rma_number)
@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h4 class="mb-0 fw-bold text-danger">{{ $rma->rma_number }}
                    <span class="badge bg-{{ $rma->status_badge_color }} ms-2">{{ \App\Models\ReturnRequest::statusLabel($rma->status) }}</span>
                </h4>
                <small class="text-muted">Order #{{ $rma->orderno }} • Requested {{ $rma->requested_at?->format('d M Y, h:i A') }} • Type: {{ strtoupper($rma->return_type) }}</small>
            </div>
            <a href="{{ route('admin.returns.index') }}" class="btn btn-outline-secondary btn-sm">Back to Return Queue</a>
        </div>

        @if(session('success'))
            <div class="alert alert-success border-0 bg-success text-white py-2">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger border-0 py-2">{{ $errors->first() }}</div>
        @endif

        <div class="row g-3">
            <!-- Left Column: Items, Evidence, Timeline -->
            <div class="col-lg-7">
                <!-- Returned Line Items -->
                <div class="card mb-3">
                    <div class="card-header bg-light fw-bold">Returned Items, Pack Sizes &amp; Valuation</div>
                    <div class="card-body table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Pack Size / Shade</th>
                                    <th>Ordered</th>
                                    <th>Return Qty</th>
                                    <th>Unit Price</th>
                                    <th>Return Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rma->items as $item)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $item->product_name }}</div>
                                            <small class="text-muted">HSN: {{ $item->hsn_code ?? '-' }}</small>
                                        </td>
                                        <td><span class="badge bg-light text-dark">{{ $item->pack_size }}</span> <small>{{ $item->color }}</small></td>
                                        <td>{{ $item->ordered_qty }}</td>
                                        <td class="fw-bold text-danger">{{ $item->return_qty }}</td>
                                        <td>₹{{ number_format($item->unit_price, 2) }}</td>
                                        <td class="fw-bold">₹{{ number_format($item->line_total, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="table-light">
                                    <th colspan="3">Totals</th>
                                    <th>{{ $rma->total_return_qty }}</th>
                                    <th>Tax: ₹{{ number_format($rma->total_tax_amount, 2) }}</th>
                                    <th class="text-danger">₹{{ number_format($rma->total_return_amount, 2) }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Policy, Metadata & Evidence -->
                <div class="card mb-3">
                    <div class="card-header bg-light fw-bold">Claim Details, Metadata &amp; Evidence</div>
                    <div class="card-body">
                        <p class="mb-1"><strong>Reason:</strong> {{ $rma->reason_label }} (<code>{{ $rma->reason_code }}</code>)</p>
                        <p class="mb-1"><strong>Responsibility:</strong> {{ ucfirst($rma->responsibility_type) }} | <strong>Freight Payer:</strong> {{ ucfirst($rma->freight_payer) }}</p>
                        <p class="mb-1"><strong>Buyer Remarks:</strong> {{ $rma->buyer_remarks ?: 'None' }}</p>
                        @if($rma->batch_number || $rma->mfg_date || $rma->shade_code)
                            <div class="p-2 bg-light rounded my-2 small">
                                <strong>Material Batch Info:</strong>
                                Batch: {{ $rma->batch_number ?? '-' }} | Mfg: {{ $rma->mfg_date ?? '-' }} | Shade: {{ $rma->shade_code ?? '-' }} | Condition: {{ $rma->product_condition ?? '-' }}
                            </div>
                        @endif

                        <h6 class="mt-3 fw-bold">Uploaded Evidence ({{ $rma->evidence->count() }})</h6>
                        <div class="d-flex flex-wrap gap-2">
                            @forelse($rma->evidence as $ev)
                                <a href="{{ asset('storage/' . $ev->file_path) }}" target="_blank" class="border rounded p-2 text-decoration-none text-dark" style="min-width: 140px;">
                                    <div class="small fw-bold">{{ strtoupper($ev->uploader_role) }} • {{ strtoupper($ev->media_type) }}</div>
                                    <div class="small text-truncate" style="max-width: 150px;">{{ $ev->original_filename ?? basename($ev->file_path) }}</div>
                                </a>
                            @empty
                                <span class="text-muted small">No files attached.</span>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Seller Responses -->
                <div class="card mb-3">
                    <div class="card-header bg-light fw-bold">Seller Responses &amp; Counter-Evidence</div>
                    <div class="card-body">
                        @forelse($rma->sellerResponses as $resp)
                            <div class="border rounded p-2 mb-2">
                                <div class="d-flex justify-content-between">
                                    <span class="badge bg-info text-dark">{{ strtoupper(str_replace('_', ' ', $resp->action)) }}</span>
                                    <small class="text-muted">{{ $resp->responded_at?->format('d M Y H:i') }}</small>
                                </div>
                                <div class="mt-1 fw-semibold">{{ $resp->reason }}</div>
                                <div class="small text-muted">{{ $resp->comments }}</div>
                                @if($resp->evidence_path)
                                    <a href="{{ asset('storage/' . $resp->evidence_path) }}" target="_blank" class="small">View Seller Evidence</a>
                                @endif
                            </div>
                        @empty
                            <p class="text-muted small mb-0">Seller has not responded yet (SLA deadline: {{ $rma->seller_response_deadline?->format('d M Y H:i') ?? 'N/A' }}).</p>
                        @endforelse
                    </div>
                </div>

                <!-- Return Financial Ledger -->
                <div class="card mb-3">
                    <div class="card-header bg-light fw-bold">Return Financial Ledger &amp; Credit Notes (Original Invoice Preserved)</div>
                    <div class="card-body table-responsive">
                        <table class="table table-sm mb-0">
                            <thead>
                                <tr><th>Entry Ref</th><th>Type</th><th>Direction</th><th>Amount</th><th>Credit Note</th><th>Notes</th></tr>
                            </thead>
                            <tbody>
                                @forelse($rma->ledgerEntries as $le)
                                    <tr>
                                        <td class="font-monospace small">{{ $le->entry_ref }}</td>
                                        <td>{{ str_replace('_', ' ', $le->entry_type) }}</td>
                                        <td><span class="badge bg-{{ $le->direction === 'credit' ? 'success' : 'danger' }}">{{ strtoupper($le->direction) }}</span></td>
                                        <td class="fw-bold">₹{{ number_format($le->amount, 2) }}</td>
                                        <td>{{ $le->credit_note_no ?? '-' }}</td>
                                        <td class="small">{{ $le->notes }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-muted small text-center">No financial adjustments posted yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Immutable Audit Trail -->
                <div class="card">
                    <div class="card-header bg-light fw-bold">Immutable Status Timeline</div>
                    <div class="card-body">
                        @foreach($rma->statusHistory as $h)
                            <div class="border-start border-3 border-primary ps-3 pb-2 mb-2">
                                <div class="fw-bold small">{{ \App\Models\ReturnRequest::statusLabel($h->to_status) }}
                                    <span class="text-muted fw-normal">by {{ $h->actor_name }} ({{ $h->actor_role }}) • {{ $h->created_at?->format('d M Y H:i') }}</span>
                                </div>
                                <div class="small text-muted">{{ $h->remarks }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Right Column: Admin Control Console -->
            <div class="col-lg-5">
                <!-- 1. Adjudication & Review -->
                <div class="card mb-3 border-primary">
                    <div class="card-header bg-primary text-white fw-bold">1. Admin Verification &amp; Adjudication</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.returns.review', $rma->id) }}">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label fw-bold small">Action</label>
                                <select name="decision" class="form-select form-select-sm" required>
                                    <option value="under_review">Move to Under Review</option>
                                    <option value="request_seller">Request Seller Response (+48h SLA)</option>
                                    <option value="approve">Approve Return Request</option>
                                    <option value="override_dispute">Approve via Admin Policy / Dispute Override</option>
                                    <option value="reject">Reject Return Request</option>
                                    <option value="close">Close Return Request</option>
                                </select>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label small fw-bold">Freight Payer</label>
                                    <select name="freight_payer" class="form-select form-select-sm">
                                        @foreach(['seller', 'logistics', 'platform', 'buyer'] as $fp)
                                            <option value="{{ $fp }}" {{ $rma->freight_payer === $fp ? 'selected' : '' }}>{{ ucfirst($fp) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-bold">Resolution Type</label>
                                    <select name="return_type" class="form-select form-select-sm">
                                        <option value="refund" {{ $rma->return_type === 'refund' ? 'selected' : '' }}>Refund</option>
                                        <option value="replacement" {{ $rma->return_type === 'replacement' ? 'selected' : '' }}>Replacement</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Admin Remarks / Rejection Reason</label>
                                <textarea name="remarks" class="form-control form-control-sm no-nicedit" rows="2" placeholder="Enter adjudication notes or rejection rationale..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm w-100">Apply Admin Decision</button>
                        </form>
                    </div>
                </div>

                <!-- 2. Reverse Pickup Scheduling -->
                <div class="card mb-3">
                    <div class="card-header bg-light fw-bold">2. Reverse Pickup &amp; Logistics</div>
                    <div class="card-body">
                        @foreach($rma->shipments as $sh)
                            <div class="border rounded p-2 mb-2 small">
                                <div><strong>{{ $sh->courier_name }}</strong> • LR/AWB: {{ $sh->awb_lr_number ?? 'Pending' }} ({{ strtoupper($sh->status) }})</div>
                                <form method="POST" action="{{ route('admin.returns.shipment.update', [$rma->id, $sh->id]) }}" class="d-flex gap-1 mt-2">
                                    @csrf
                                    <input type="text" name="awb_lr_number" class="form-control form-control-sm" placeholder="AWB/LR" value="{{ $sh->awb_lr_number }}">
                                    <select name="stage" class="form-select form-select-sm">
                                        <option value="picked_up">Picked Up</option>
                                        <option value="in_transit">In Transit</option>
                                        <option value="received">Received at Warehouse/Factory</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-outline-dark">Update</button>
                                </form>
                            </div>
                        @endforeach

                        <form method="POST" action="{{ route('admin.returns.pickup', $rma->id) }}" class="mt-2">
                            @csrf
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <input type="text" name="courier_name" class="form-control form-control-sm" placeholder="Courier / Transporter" required>
                                </div>
                                <div class="col-6">
                                    <input type="text" name="awb_lr_number" class="form-control form-control-sm" placeholder="LR / AWB No (Optional)">
                                </div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <select name="freight_payer" class="form-select form-select-sm">
                                        @foreach(['seller', 'logistics', 'platform', 'buyer'] as $fp)
                                            <option value="{{ $fp }}" {{ $rma->freight_payer === $fp ? 'selected' : '' }}>Freight: {{ ucfirst($fp) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6">
                                    <input type="number" step="0.01" name="freight_amount" class="form-control form-control-sm" placeholder="Freight ₹ (Optional)">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-outline-primary btn-sm w-100">Assign Reverse Pickup</button>
                        </form>
                    </div>
                </div>

                <!-- 3. Physical Inspection -->
                <div class="card mb-3">
                    <div class="card-header bg-light fw-bold">3. Factory / Warehouse QC Inspection</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.returns.inspection', $rma->id) }}" enctype="multipart/form-data">
                            @csrf
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="small fw-bold">Received Qty</label>
                                    <input type="number" name="received_qty" class="form-control form-control-sm" value="{{ $rma->total_return_qty }}" required>
                                </div>
                                <div class="col-6">
                                    <label class="small fw-bold">Passed Qty</label>
                                    <input type="number" name="passed_qty" class="form-control form-control-sm" value="{{ $rma->total_return_qty }}" required>
                                </div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <select name="condition_grade" class="form-select form-select-sm">
                                        <option value="damaged_packaging">Damaged Packaging / Box</option>
                                        <option value="leaked">Leaked / Broken</option>
                                        <option value="wrong_item">Wrong Item Verified</option>
                                        <option value="defective">Manufacturing Defect</option>
                                        <option value="sealed">Sealed Intact</option>
                                        <option value="opened_used">Opened / Used</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <select name="result" class="form-select form-select-sm">
                                        <option value="passed">QC Passed (Approve)</option>
                                        <option value="partial">QC Partial Pass</option>
                                        <option value="failed">QC Failed (Reject)</option>
                                    </select>
                                </div>
                            </div>
                            <textarea name="remarks" class="form-control form-control-sm mb-2" rows="2" placeholder="Inspection notes..."></textarea>
                            <input type="file" name="evidence" class="form-control form-control-sm mb-2">
                            <button type="submit" class="btn btn-outline-warning btn-sm w-100">Submit QC Inspection</button>
                        </form>
                    </div>
                </div>

                <!-- 4. Refund / Replacement Settlement -->
                <div class="card border-success">
                    <div class="card-header bg-success text-white fw-bold">4. Refund / Replacement Finalization</div>
                    <div class="card-body">
                        @if($rma->refund)
                            <div class="alert alert-success py-2 small mb-2">
                                <strong>Refund {{ strtoupper($rma->refund->status) }}:</strong> {{ $rma->refund->refund_ref }}
                                • ₹{{ number_format($rma->refund->refund_amount, 2) }} via {{ strtoupper($rma->refund->refund_mode) }}
                                ({{ $rma->refund->gateway_refund_id }})
                            </div>
                        @elseif($rma->return_type === 'refund')
                            <form method="POST" action="{{ route('admin.returns.refund', $rma->id) }}">
                                @csrf
                                <div class="row g-2 mb-2">
                                    <div class="col-6">
                                        <label class="small fw-bold">Refund Amount (₹)</label>
                                        <input type="number" step="0.01" name="refund_amount" class="form-control form-control-sm" value="{{ $rma->total_return_amount }}" max="{{ $rma->total_return_amount }}" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="small fw-bold">Mode</label>
                                        <select name="refund_mode" class="form-select form-select-sm">
                                            <option value="payu">PayU Original Payment</option>
                                            <option value="bank_transfer">NEFT / IMPS Bank</option>
                                            <option value="wallet">Buyer Wallet</option>
                                            <option value="credit_note">Credit Note</option>
                                        </select>
                                    </div>
                                </div>
                                <input type="text" name="gateway_refund_id" class="form-control form-control-sm mb-2" placeholder="PayU Refund ID / UTR (Optional)">
                                <input type="text" name="notes" class="form-control form-control-sm mb-2" placeholder="Refund notes">
                                <button type="submit" class="btn btn-success btn-sm w-100">Process Refund &amp; Adjust Settlement</button>
                            </form>
                        @endif

                        @if($rma->return_type === 'replacement' || $rma->replacement)
                            <hr>
                            <form method="POST" action="{{ route('admin.returns.replacement', $rma->id) }}">
                                @csrf
                                <div class="row g-2 mb-2">
                                    <div class="col-6">
                                        <input type="text" name="transporter_name" class="form-control form-control-sm" placeholder="Replacement Transporter" value="{{ $rma->replacement?->transporter_name }}">
                                    </div>
                                    <div class="col-6">
                                        <input type="text" name="lr_awb_number" class="form-control form-control-sm" placeholder="LR / AWB #" value="{{ $rma->replacement?->lr_awb_number }}">
                                    </div>
                                </div>
                                <select name="status" class="form-select form-select-sm mb-2">
                                    <option value="pending" {{ ($rma->replacement?->status ?? '') === 'pending' ? 'selected' : '' }}>Pending Dispatch</option>
                                    <option value="dispatched" {{ ($rma->replacement?->status ?? '') === 'dispatched' ? 'selected' : '' }}>Replacement Dispatched</option>
                                    <option value="delivered" {{ ($rma->replacement?->status ?? '') === 'delivered' ? 'selected' : '' }}>Replacement Delivered (Completed)</option>
                                </select>
                                <button type="submit" class="btn btn-info btn-sm w-100 text-dark fw-bold">Update Replacement Shipment</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
