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
                if (!Schema::hasColumn('seller_settlements', 'dispatched_at')) {
                    $table->datetime('dispatched_at')->nullable()->after('hold_until');
                }
                if (!Schema::hasColumn('seller_settlements', 'payout_due_at')) {
                    $table->datetime('payout_due_at')->nullable()->after('dispatched_at');
                }
                if (!Schema::hasColumn('seller_settlements', 'payout_mode')) {
                    $table->string('payout_mode', 48)->nullable()->after('payout_reference');
                }
                if (!Schema::hasColumn('seller_settlements', 'disputed_hold_amount')) {
                    $table->decimal('disputed_hold_amount', 12, 2)->default(0)->after('net_seller_payable');
                }
                if (!Schema::hasColumn('seller_settlements', 'approved_return_deduction')) {
                    $table->decimal('approved_return_deduction', 12, 2)->default(0)->after('disputed_hold_amount');
                }
                if (!Schema::hasColumn('seller_settlements', 'payable_after_returns')) {
                    $table->decimal('payable_after_returns', 12, 2)->nullable()->after('approved_return_deduction');
                }
                if (!Schema::hasColumn('seller_settlements', 'has_active_return')) {
                    $table->boolean('has_active_return')->default(false)->after('payable_after_returns');
                }
                if (!Schema::hasColumn('seller_settlements', 'bank_snapshot_json')) {
                    $table->json('bank_snapshot_json')->nullable()->after('notes');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('seller_settlements')) {
            Schema::table('seller_settlements', function (Blueprint $table) {
                $cols = [
                    'dispatched_at',
                    'payout_due_at',
                    'payout_mode',
                    'disputed_hold_amount',
                    'approved_return_deduction',
                    'payable_after_returns',
                    'has_active_return',
                    'bank_snapshot_json',
                ];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('seller_settlements', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
