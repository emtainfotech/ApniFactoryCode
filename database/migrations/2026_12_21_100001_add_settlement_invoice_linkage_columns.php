<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('seller_settlements')) {
            Schema::table('seller_settlements', function (Blueprint $table) {
                if (!Schema::hasColumn('seller_settlements', 'seller_invoice_no')) {
                    $table->string('seller_invoice_no', 100)->nullable()->after('order_id');
                }
                if (!Schema::hasColumn('seller_settlements', 'tcs_amount')) {
                    $table->decimal('tcs_amount', 12, 2)->default(0)->after('commission_gst_amount');
                }
                if (!Schema::hasColumn('seller_settlements', 'commission_invoice_no')) {
                    $table->string('commission_invoice_no', 64)->nullable()->after('tcs_amount');
                }
                if (!Schema::hasColumn('seller_settlements', 'commission_invoice_id')) {
                    $table->unsignedBigInteger('commission_invoice_id')->nullable()->after('commission_invoice_no');
                }
                if (!Schema::hasColumn('seller_settlements', 'commission_invoice_sent_at')) {
                    $table->datetime('commission_invoice_sent_at')->nullable()->after('commission_invoice_id');
                }
                if (!Schema::hasColumn('seller_settlements', 'wallet_id')) {
                    $table->unsignedBigInteger('wallet_id')->nullable()->after('commission_invoice_sent_at');
                }
            });
        }

        if (Schema::hasTable('seller_fulfilments')) {
            Schema::table('seller_fulfilments', function (Blueprint $table) {
                if (!Schema::hasColumn('seller_fulfilments', 'seller_invoice_no')) {
                    $table->string('seller_invoice_no', 100)->nullable()->after('lr_number');
                }
                if (!Schema::hasColumn('seller_fulfilments', 'seller_invoice_path')) {
                    $table->string('seller_invoice_path', 255)->nullable()->after('seller_invoice_no');
                }
                if (!Schema::hasColumn('seller_fulfilments', 'seller_invoice_uploaded_at')) {
                    $table->datetime('seller_invoice_uploaded_at')->nullable()->after('seller_invoice_path');
                }
            });
        }

        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', function (Blueprint $table) {
                if (!Schema::hasColumn('invoices', 'linked_seller_invoice_no')) {
                    $table->string('linked_seller_invoice_no', 100)->nullable()->after('invoice_no');
                }
                if (!Schema::hasColumn('invoices', 'settlement_id')) {
                    $table->unsignedBigInteger('settlement_id')->nullable()->after('order_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('seller_settlements')) {
            Schema::table('seller_settlements', function (Blueprint $table) {
                foreach (['seller_invoice_no', 'tcs_amount', 'commission_invoice_no', 'commission_invoice_id', 'commission_invoice_sent_at', 'wallet_id'] as $col) {
                    if (Schema::hasColumn('seller_settlements', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('seller_fulfilments')) {
            Schema::table('seller_fulfilments', function (Blueprint $table) {
                foreach (['seller_invoice_no', 'seller_invoice_path', 'seller_invoice_uploaded_at'] as $col) {
                    if (Schema::hasColumn('seller_fulfilments', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', function (Blueprint $table) {
                foreach (['linked_seller_invoice_no', 'settlement_id'] as $col) {
                    if (Schema::hasColumn('invoices', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
