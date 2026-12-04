<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ProcessSellerCreditNote extends Command
{
    // The name and signature used to call the command
    protected $signature = 'credit:process-notes';

    // Description
    protected $description = 'Process seller credit commissions 21 days after successful delivery';

    public function handle()
    {
        $result = self::processEligibleCreditNotes();
        $this->info($result['message'] ?? 'Credit note processing completed.');
        logger('Credit Processor: ' . ($result['message'] ?? 'Processed.'));
        return 0;
    }

    /**
     * Core processing logic: finds delivered orders awaiting settlement,
     * calculates commission, and writes credit notes into the wallet ledger.
     */
    public static function processEligibleCreditNotes(): array
    {
        $eligibleOrders = DB::table('order_status as os')
            ->join('transections as t', 'os.order_no', '=', 't.order_no')
            ->join('order_tracks as ot', 'os.order_no', '=', 'ot.orderno')
            ->join('orders as o', 'os.order_no', '=', 'o.orderno')
            ->select(
                'os.order_id',
                'os.order_no',
                'os.user_id as seller_id', 
                'o.grandtotal'
            )
            ->where('os.status', 'delivered')
            ->where('t.status', 'success')
            ->where('ot.status', '1')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                      ->from('wallet')
                      ->whereColumn('wallet.orderno', 'os.order_no');
            })
            ->get();

        if ($eligibleOrders->isEmpty()) {
            return [
                'success' => true,
                'count' => 0,
                'total_value' => 0.00,
                'total_credit' => 0.00,
                'orders' => [],
                'message' => 'No pending delivered orders found awaiting credit notes.'
            ];
        }

        $processedCount = 0;
        $totalOrderValue = 0.00;
        $totalCreditAmount = 0.00;
        $processedOrderNos = [];

        foreach ($eligibleOrders as $order) {
            $company = DB::table("companies")->where('user_id', $order->seller_id)->first('comission');
            $commissionPercentage = ($company && !empty($company->comission)) ? (float)$company->comission : 12.0;

            $grandTotal = (float) $order->grandtotal;
            $calculatedCommission = round(($grandTotal * $commissionPercentage) / 100, 2);
            $updatecomisamount = round($grandTotal - $calculatedCommission, 2);

            DB::transaction(function () use ($order, $calculatedCommission, $grandTotal, $updatecomisamount) {
                $lastCreditRecord = DB::table('wallet')
                    ->where('user_id', $order->seller_id)
                    ->orderBy('id', 'desc')
                    ->lockForUpdate()
                    ->first();

                $previousBalance = $lastCreditRecord ? (float) $lastCreditRecord->balance : 0.00;
                $newBalance = round($previousBalance + $updatecomisamount, 2);

                $insertcredit = [
                    'user_id'        => $order->seller_id,
                    'order_id'       => $order->order_id,
                    'orderno'        => $order->order_no,
                    'value'          => $grandTotal,
                    'commission'     => $calculatedCommission,
                    'refundtobuyer'  => 0.00,
                    'debit'          => 0.00,
                    'credit'         => $updatecomisamount,
                    'balance'        => $newBalance,
                    'addby'          => 'system',
                    'msg'            => "Commission Earned For Order #{$order->order_no}",
                    'created_at'     => Carbon::now(),
                    'updated_at'     => Carbon::now()
                ];

                DB::table('wallet')->insert($insertcredit);
            });

            $processedCount++;
            $totalOrderValue += $grandTotal;
            $totalCreditAmount += $updatecomisamount;
            $processedOrderNos[] = $order->order_no;

            try {
                $companyFull = DB::table('companies')->where('user_id', $order->seller_id)->first();
                if ($companyFull && !empty($companyFull->mobile)) {
                    \App\Traits\WhatsappTraits::sendCreditNoteWhatsappToSeller(
                        (string)$companyFull->mobile,
                        (string)($companyFull->name ?? 'Seller'),
                        (string)$order->order_no,
                        $updatecomisamount
                    );
                }
            } catch (\Throwable $e) {
            }
        }

        return [
            'success' => true,
            'count' => $processedCount,
            'total_value' => $totalOrderValue,
            'total_credit' => $totalCreditAmount,
            'orders' => $processedOrderNos,
            'message' => "Successfully generated {$processedCount} credit note(s) totaling ₹" . number_format($totalCreditAmount, 2) . " for delivered orders."
        ];
    }
}
