<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Customer extends Model
{
  

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'mobile',
        'whatsappno',
        'gstorpan',
        'gst_verified',
        'gst_legal_name',
        'gst_trade_name',
        'gst_status',
        'gst_taxpayer_type',
        'gst_registration_date',
        'gst_constitution',
        'gst_nature_of_business',
        'gst_state_jurisdiction',
        'gst_central_jurisdiction',
        'gst_einvoice_status',
        'gst_address',
        'gst_address_details',
        'gst_verified_at',
        'gst_provider',
        'lastlogin',
        'type',
        'status',
        'deviceid',
        'firebaseid',
        'fcm_token',
        'location',
        'followers',
        'followings',
        'image',
        'otp',
        'regby'
    ];

    protected $casts = [
        'gst_verified' => 'boolean',
        'gst_address_details' => 'array',
        'gst_verified_at' => 'datetime',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'otp',
    ];

    /**
     * Mandatory B2B purchase check: buyer must have a valid 15-digit GSTIN verified on record.
     */
    public function isGstVerified(): bool
    {
        $gst = strtoupper(trim((string) ($this->gstorpan ?? '')));
        if (!preg_match(\App\Services\GstVerificationService::GST_REGEX, $gst)) {
            return false;
        }

        return (bool) $this->gst_verified || !empty($this->gst_verified_at);
    }

    public function attributions()
    {
        return $this->hasMany(BuyerAgentAttribution::class, 'customer_id')->orderBy('id', 'desc');
    }

    public function activeAttribution()
    {
        return $this->hasOne(BuyerAgentAttribution::class, 'customer_id')
            ->whereNotNull('active_customer_lock')
            ->latestOfMany();
    }

    public function attributionHistory()
    {
        return $this->hasMany(BuyerAttributionHistory::class, 'customer_id')->orderBy('id', 'desc');
    }

    public function addresses()
    {
        return $this->hasMany(CustomerAddress::class, 'customer_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    public function eligibleOrders()
    {
        return $this->hasMany(AgentEligibleOrder::class, 'customer_id')->orderBy('id', 'asc');
    }

    public function incentiveLedgers()
    {
        return $this->hasMany(AgentIncentiveLedger::class, 'customer_id')->orderBy('id', 'desc');
    }

}

