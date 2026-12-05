<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Master Return Requests (RMA)
        if (!Schema::hasTable('return_requests')) {
            Schema::create('return_requests', function (Blueprint $table) {
                $table->id();
                $table->string('rma_number', 40)->unique(); // AF-RMA-YYYY-XXXXXX
                $table->unsignedBigInteger('order_id')->index();
                $table->unsignedBigInteger('parent_order_id')->nullable()->index();
                $table->string('orderno', 64)->index();
                $table->unsignedBigInteger('customer_id')->index();
                $table->unsignedBigInteger('seller_user_id')->index();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->unsignedBigInteger('fulfilment_id')->nullable()->index();

                $table->enum('return_type', ['refund', 'replacement'])->default('refund');
                $table->string('reason_code', 64)->index();
                $table->string('reason_label', 255);
                $table->string('responsibility_type', 48)->default('seller')->index(); // seller, logistics, platform, buyer
                $table->string('status', 48)->default('REQUESTED')->index();

                $table->text('buyer_remarks')->nullable();
                $table->text('admin_remarks')->nullable();
                $table->text('rejection_reason')->nullable();

                $table->boolean('is_policy_override')->default(false);
                $table->text('override_reason')->nullable();

                // Paint / B2B material metadata
                $table->string('batch_number', 80)->nullable();
                $table->string('mfg_date', 48)->nullable();
                $table->string('shade_code', 80)->nullable();
                $table->string('product_condition', 80)->nullable();

                $table->string('freight_payer', 32)->default('seller'); // seller, logistics, platform, buyer

                $table->datetime('requested_at')->nullable();
                $table->datetime('delivered_at_snapshot')->nullable();
                $table->datetime('return_window_ends_at')->nullable();
                $table->datetime('seller_response_deadline')->nullable();
                $table->datetime('approved_at')->nullable();
                $table->unsignedBigInteger('approved_by_user_id')->nullable();
                $table->datetime('closed_at')->nullable();

                $table->string('idempotency_key', 100)->nullable()->unique();

                $table->unsignedInteger('total_return_qty')->default(0);
                $table->decimal('total_tax_amount', 12, 2)->default(0);
                $table->decimal('total_return_amount', 12, 2)->default(0);

                $table->timestamps();

                $table->index(['order_id', 'status'], 'idx_rms_order_status');
                $table->index(['seller_user_id', 'status'], 'idx_rms_seller_status');
                $table->index(['customer_id', 'status'], 'idx_rms_customer_status');
            });
        }

        // 2. Return Line Items (Exact SKU / Pack Size / Color / Quantity)
        if (!Schema::hasTable('return_items')) {
            Schema::create('return_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('return_request_id')->index();
                $table->unsignedBigInteger('order_detail_id')->nullable()->index();
                $table->unsignedBigInteger('product_id')->nullable()->index();
                $table->unsignedBigInteger('product_attributes_id')->nullable()->index();
                $table->string('product_name', 255);
                $table->string('sku', 100)->nullable();
                $table->string('pack_size', 120)->default('Standard Pack');
                $table->string('color', 120)->default('Standard');
                $table->string('hsn_code', 32)->nullable();
                $table->unsignedInteger('ordered_qty')->default(1);
                $table->unsignedInteger('return_qty')->default(1);
                $table->decimal('unit_price', 12, 2)->default(0);
                $table->decimal('tax_rate', 5, 2)->default(0);
                $table->decimal('tax_amount', 12, 2)->default(0);
                $table->decimal('line_total', 12, 2)->default(0);
                $table->text('condition_notes')->nullable();
                $table->string('inspection_result', 32)->nullable(); // pending, passed, partial, failed
                $table->timestamps();
            });
        }

        // 3. Return Evidence (Images / Videos / Documents)
        if (!Schema::hasTable('return_evidence')) {
            Schema::create('return_evidence', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('return_request_id')->index();
                $table->unsignedBigInteger('return_item_id')->nullable()->index();
                $table->unsignedBigInteger('uploader_id')->nullable();
                $table->string('uploader_role', 32)->default('buyer'); // buyer, seller, admin, inspector
                $table->string('media_type', 32)->default('image'); // image, video, document
                $table->string('file_path', 500);
                $table->string('original_filename', 255)->nullable();
                $table->string('mime_type', 100)->nullable();
                $table->unsignedBigInteger('file_size')->default(0);
                $table->string('caption', 255)->nullable();
                $table->timestamps();
            });
        }

        // 4. Seller Responses (Accept, Dispute w/ mandatory reason+evidence, Offer Replacement, Request Info)
        if (!Schema::hasTable('return_seller_responses')) {
            Schema::create('return_seller_responses', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('return_request_id')->index();
                $table->unsignedBigInteger('seller_user_id')->index();
                $table->string('action', 48); // accept, dispute, offer_replacement, request_info
                $table->string('reason', 255)->nullable();
                $table->text('comments')->nullable();
                $table->string('evidence_path', 500)->nullable();
                $table->datetime('responded_at')->nullable();
                $table->timestamps();
            });
        }

        // 5. Return Status Audit Trail
        if (!Schema::hasTable('return_status_history')) {
            Schema::create('return_status_history', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('return_request_id')->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('actor_role', 32)->default('system'); // buyer, seller, admin, system, warehouse
                $table->string('actor_name', 120)->nullable();
                $table->string('from_status', 48)->nullable();
                $table->string('to_status', 48);
                $table->text('remarks')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        // 6. Physical Return Inspections
        if (!Schema::hasTable('return_inspections')) {
            Schema::create('return_inspections', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('return_request_id')->index();
                $table->unsignedBigInteger('inspector_user_id')->nullable();
                $table->string('inspector_name', 120)->nullable();
                $table->datetime('inspected_at')->nullable();
                $table->unsignedInteger('received_qty')->default(0);
                $table->unsignedInteger('passed_qty')->default(0);
                $table->unsignedInteger('failed_qty')->default(0);
                $table->string('condition_grade', 64)->default('damaged_packaging'); // sealed, damaged_packaging, leaked, wrong_item, opened_used, defective
                $table->string('result', 32)->default('passed'); // passed, partial, failed
                $table->text('remarks')->nullable();
                $table->string('evidence_path', 500)->nullable();
                $table->timestamps();
            });
        }

        // 7. Reverse Pickup / Return Shipments
        if (!Schema::hasTable('return_shipments')) {
            Schema::create('return_shipments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('return_request_id')->index();
                $table->string('shipment_direction', 24)->default('reverse'); // reverse, replacement
                $table->string('courier_name', 120)->nullable();
                $table->string('awb_lr_number', 120)->nullable();
                $table->text('pickup_address')->nullable();
                $table->text('drop_address')->nullable();
                $table->string('freight_payer', 32)->default('seller');
                $table->decimal('freight_amount', 10, 2)->default(0);
                $table->datetime('pickup_scheduled_at')->nullable();
                $table->datetime('dispatched_at')->nullable();
                $table->datetime('received_at')->nullable();
                $table->string('status', 32)->default('scheduled'); // scheduled, picked_up, in_transit, received, cancelled
                $table->string('tracking_url', 500)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 8. Return Refunds (Linked to PayU / original transaction, prevents double refunds)
        if (!Schema::hasTable('return_refunds')) {
            Schema::create('return_refunds', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('return_request_id')->unique(); // 1 refund record per RMA prevents duplicate refund
                $table->unsignedBigInteger('order_id')->index();
                $table->unsignedBigInteger('customer_id')->index();
                $table->unsignedBigInteger('transection_id')->nullable()->index();
                $table->string('refund_ref', 64)->unique();
                $table->string('original_txnid', 120)->nullable();
                $table->string('gateway_mihpayid', 120)->nullable();
                $table->string('gateway_refund_id', 120)->nullable();
                $table->string('refund_mode', 32)->default('payu'); // payu, bank_transfer, wallet, credit_note
                $table->decimal('refund_amount', 12, 2);
                $table->string('status', 32)->default('pending'); // pending, initiated, processed, failed, cancelled
                $table->unsignedBigInteger('initiated_by_user_id')->nullable();
                $table->datetime('initiated_at')->nullable();
                $table->datetime('processed_at')->nullable();
                $table->json('gateway_payload')->nullable();
                $table->text('failure_reason')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 9. Return Replacements
        if (!Schema::hasTable('return_replacements')) {
            Schema::create('return_replacements', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('return_request_id')->unique();
                $table->unsignedBigInteger('order_id')->index();
                $table->unsignedBigInteger('seller_user_id')->index();
                $table->unsignedBigInteger('customer_id')->index();
                $table->string('replacement_ref', 64)->unique();
                $table->string('transporter_name', 120)->nullable();
                $table->string('lr_awb_number', 120)->nullable();
                $table->string('status', 32)->default('pending'); // pending, dispatched, delivered, cancelled
                $table->datetime('dispatched_at')->nullable();
                $table->datetime('delivered_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 10. Separate Return Financial Ledger (Never edits original order invoice/PayU ledger)
        if (!Schema::hasTable('return_financial_ledger')) {
            Schema::create('return_financial_ledger', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('return_request_id')->index();
                $table->unsignedBigInteger('order_id')->index();
                $table->unsignedBigInteger('seller_user_id')->index();
                $table->unsignedBigInteger('settlement_id')->nullable()->index();
                $table->string('entry_ref', 64)->unique();
                $table->string('entry_type', 48)->index(); // buyer_refund, seller_debit_adjustment, commission_reversal, gst_credit_note, freight_recovery
                $table->enum('direction', ['credit', 'debit'])->index();
                $table->decimal('amount', 12, 2);
                $table->decimal('gst_amount', 12, 2)->default(0);
                $table->string('currency', 8)->default('INR');
                $table->string('credit_note_no', 64)->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by_user_id')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('return_financial_ledger');
        Schema::dropIfExists('return_replacements');
        Schema::dropIfExists('return_refunds');
        Schema::dropIfExists('return_shipments');
        Schema::dropIfExists('return_inspections');
        Schema::dropIfExists('return_status_history');
        Schema::dropIfExists('return_seller_responses');
        Schema::dropIfExists('return_evidence');
        Schema::dropIfExists('return_items');
        Schema::dropIfExists('return_requests');
    }
};
