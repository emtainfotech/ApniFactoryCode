<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Seller Payout Window Configuration (Days from Factory / Seller Dispatch)
    |--------------------------------------------------------------------------
    */
    'seller_payout_window_days' => (int) env('SELLER_PAYOUT_WINDOW_DAYS', 21),

    /*
    |--------------------------------------------------------------------------
    | Buyer Cancellation Window (Hours from Order Placement)
    |--------------------------------------------------------------------------
    */
    'cancel_window_hours' => (int) env('ORDER_CANCEL_WINDOW_HOURS', 24),
    'cancel_reasons' => [
        'ordered_by_mistake' => [
            'label'               => 'Ordered by mistake / duplicate order',
            'requires_other_text' => false,
        ],
        'wrong_item_or_size' => [
            'label'               => 'Wrong product, shade, or pack size selected',
            'requires_other_text' => false,
        ],
        'found_better_price' => [
            'label'               => 'Found a better price / changed mind',
            'requires_other_text' => false,
        ],
        'dispatch_delay' => [
            'label'               => 'Need urgent delivery / delayed dispatch',
            'requires_other_text' => false,
        ],
        'wrong_address_gst' => [
            'label'               => 'Wrong delivery address or GST details',
            'requires_other_text' => false,
        ],
        'quantity_or_payment' => [
            'label'               => 'Need to change quantity or payment method',
            'requires_other_text' => false,
        ],
        'other' => [
            'label'               => 'Other reason',
            'requires_other_text' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Buyer Return & Exchange Window Configuration (Days from Delivery)
    |--------------------------------------------------------------------------
    */
    'return_window_days' => (int) env('RETURN_POLICY_WINDOW_DAYS', 21),
    'seller_response_sla_hours' => 48,
    'max_evidence_images' => 5,
    'max_evidence_file_size_kb' => 10240, // 10MB for video/photo

    /*
    |--------------------------------------------------------------------------
    | Return Reason Matrix & Platform Policy Responsibility
    |--------------------------------------------------------------------------
    */
    'reasons' => [
        'wrong_product' => [
            'label'          => 'Wrong product / SKU delivered',
            'eligible'       => true,
            'responsibility' => 'seller',
            'default_freight_payer' => 'seller',
            'description'    => 'Received a different product or SKU than ordered.',
        ],
        'wrong_shade' => [
            'label'          => 'Wrong shade delivered',
            'eligible'       => true,
            'responsibility' => 'seller',
            'default_freight_payer' => 'seller',
            'description'    => 'Paint or coating shade code does not match invoice/order.',
        ],
        'quantity_mismatch' => [
            'label'          => 'Quantity mismatch / short supply',
            'eligible'       => true,
            'responsibility' => 'seller',
            'default_freight_payer' => 'seller',
            'description'    => 'Delivered boxes or pack units are less than invoiced quantity.',
        ],
        'expired_product' => [
            'label'          => 'Expired or near-expiry product',
            'eligible'       => true,
            'responsibility' => 'seller',
            'default_freight_payer' => 'seller',
            'description'    => 'Product shelf life expired at the time of delivery.',
        ],
        'transit_damage' => [
            'label'          => 'Major leakage or transit damage',
            'eligible'       => true,
            'responsibility' => 'logistics',
            'default_freight_payer' => 'logistics',
            'description'    => 'Severe breakage, dented/burst drums, or liquid leakage during transport.',
        ],
        'leakage_damaged_packaging' => [
            'label'          => 'Damaged box / torn packaging / leakage',
            'eligible'       => true,
            'responsibility' => 'seller',
            'default_freight_payer' => 'seller',
            'description'    => 'Damaged outer carton, broken seal, or product leakage upon arrival.',
        ],
        'manufacturing_defect' => [
            'label'          => 'Manufacturing defect / curdled / contaminated',
            'eligible'       => true,
            'responsibility' => 'seller',
            'default_freight_payer' => 'seller',
            'description'    => 'Product quality defect verified against manufacturing batch.',
        ],
        'minor_cosmetic' => [
            'label'          => 'Minor cosmetic scratches on outer tin/bucket',
            'eligible'       => false,
            'responsibility' => 'buyer',
            'default_freight_payer' => 'buyer',
            'description'    => 'Not eligible unless sealed lid/contents are damaged or leaking.',
        ],
        'lighting_shade_diff' => [
            'label'          => 'Shade variation due to screen/lighting',
            'eligible'       => false,
            'responsibility' => 'buyer',
            'default_freight_payer' => 'buyer',
            'description'    => 'Digital screen vs room lighting variation is not eligible unless wrong shade code was supplied.',
        ],
        'buyer_ordered_wrong' => [
            'label'          => 'Buyer ordered wrong item or size',
            'eligible'       => false,
            'responsibility' => 'buyer',
            'default_freight_payer' => 'buyer',
            'description'    => 'Standard B2B orders cannot be returned for buyer ordering mistakes unless approved by admin override.',
        ],
        'opened_used' => [
            'label'          => 'Opened, tinted, or partially used material',
            'eligible'       => false,
            'responsibility' => 'buyer',
            'default_freight_payer' => 'buyer',
            'description'    => 'Opened or used containers are not eligible for return.',
        ],
        'change_of_mind' => [
            'label'          => 'Slow-moving stock / change of mind',
            'eligible'       => false,
            'responsibility' => 'buyer',
            'default_freight_payer' => 'buyer',
            'description'    => 'Not eligible unless specifically approved via admin policy override.',
        ],
    ],
];
