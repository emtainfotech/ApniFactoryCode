<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Customer;
use App\Models\FieldAgent;
use App\Models\SellerRole;
use App\Models\SellerStaff;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UserProvisioningService
{
    public const ROLE_SELLER = 'seller';
    public const ROLE_BUYER = 'buyer';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_SELLER_STAFF = 'seller_staff';
    public const ROLE_FIELD_AGENT = 'field_agent';

    public static function roleOptions(): array
    {
        return [
            self::ROLE_SELLER       => 'Seller / Factory Owner (Creates Company)',
            self::ROLE_BUYER        => 'Buyer / Dealer (App Customer)',
            self::ROLE_ADMIN        => 'Administrator (Full Admin Access)',
            self::ROLE_SELLER_STAFF => 'Seller Staff Member (Links to Factory)',
            self::ROLE_FIELD_AGENT  => 'Field Sales Agent (Territory Team)',
        ];
    }

    /**
     * Separate `users` table fields from linked role fields (`seller_*`, `buyer_*`, `staff_*`, `agent_*`).
     *
     * @return array{role:string, user_data:array, role_data:array}
     */
    public function splitFormData(array $data): array
    {
        $role = strtolower(trim((string) ($data['role'] ?? self::ROLE_BUYER)));
        if (!array_key_exists($role, self::roleOptions())) {
            $role = self::ROLE_BUYER;
        }

        $mobile = trim((string) ($data['mobile'] ?? ''));
        $whatsapp = trim((string) ($data['whatsappno'] ?? ''));
        if ($whatsapp === '' && $mobile !== '') {
            $whatsapp = $mobile;
        }

        $userAttrs = [
            'name'       => trim((string) ($data['name'] ?? '')),
            'email'      => trim((string) ($data['email'] ?? '')),
            'mobile'     => $mobile !== '' ? $mobile : null,
            'whatsappno' => $whatsapp !== '' ? $whatsapp : null,
            'role'       => $role,
            'status'     => trim((string) ($data['status'] ?? 'active')) ?: 'active',
            'address'    => isset($data['address']) && trim((string) $data['address']) !== '' ? trim((string) $data['address']) : null,
            'city'       => isset($data['city']) && trim((string) $data['city']) !== '' ? trim((string) $data['city']) : null,
            'state'      => isset($data['state']) && trim((string) $data['state']) !== '' ? trim((string) $data['state']) : null,
            'pincode'    => isset($data['pincode']) && trim((string) $data['pincode']) !== '' ? trim((string) $data['pincode']) : null,
            'notes'      => isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null,
        ];

        if (!empty($data['password'])) {
            $userAttrs['password'] = $data['password'];
        }

        $roleData = [];
        foreach ($data as $key => $val) {
            if (
                str_starts_with((string) $key, 'seller_') ||
                str_starts_with((string) $key, 'buyer_') ||
                str_starts_with((string) $key, 'staff_') ||
                str_starts_with((string) $key, 'agent_')
            ) {
                $roleData[$key] = $val;
            }
        }

        return [
            'role'      => $role,
            'user_data' => $this->filterTableColumns('users', $userAttrs),
            'role_data' => $roleData,
        ];
    }

    /**
     * Hydrate EditUser form fields cleanly from User + linked Company / Customer / Staff / FieldAgent.
     */
    public function hydrateFormData(User $user, array $data): array
    {
        $this->ensureUsersProfileSchema();

        $role = $user->resolveAccountRole();
        $data['role'] = $role;
        $data['status'] = $user->status ?: 'active';
        unset($data['password']);

        $company = $user->company;
        $customer = $this->findLinkedCustomer($user);
        $staff = $user->sellerStaff;
        $agent = $user->fieldAgent;

        if (empty($data['mobile'])) {
            $data['mobile'] = $company?->mobile ?: ($customer?->mobile ?: ($agent?->mobile ?: ''));
        }
        if (empty($data['whatsappno'])) {
            $data['whatsappno'] = $customer?->whatsappno ?: $data['mobile'];
        }
        if (empty($data['address'])) {
            $data['address'] = $company?->address ?: ($customer?->gst_address ?? '');
        }
        if (empty($data['city'])) {
            $data['city'] = $company?->city ?: ($agent?->territory_city ?: '');
        }
        if (empty($data['state'])) {
            $data['state'] = $company?->state ?: ($agent?->territory_state ?: '');
        }
        if (empty($data['pincode'])) {
            $rawPin = $company?->getRawOriginal('pincode') ?? $company?->pincode ?? '';
            $data['pincode'] = !empty($rawPin) ? (string) $rawPin : '';
        }

        if ($company) {
            $data['seller_company_name'] = $company->name;
            $data['seller_maincategory_id'] = $company->maincategory_id;
            $data['seller_gst'] = $company->gst;
            $data['seller_crn'] = $company->crn ?? '0';
            $data['seller_minordervalue'] = $company->getRawOriginal('minordervalue') ?? $company->minordervalue ?? '9999';
            $data['seller_comission'] = $company->getRawOriginal('comission') ?? $company->comission ?? '0';
            $data['seller_status'] = in_array(strtolower(trim((string) $company->getRawOriginal('status'))), ['1', 'active', 'true'], true) ? '1' : '0';
            $data['seller_allow_purchase'] = $company->allow_purchase ?? false;
            $data['seller_gst_legal_name'] = $company->gst_legal_name;
            $data['seller_gst_trade_name'] = $company->gst_trade_name;
            $data['seller_gst_status'] = $company->gst_status;
            $data['seller_gst_taxpayer_type'] = $company->gst_taxpayer_type;
            $data['seller_gst_registration_date'] = $company->gst_registration_date;
        }

        if ($customer) {
            $data['buyer_gstorpan'] = $customer->gstorpan;
            $data['buyer_gst_verified'] = (bool) $customer->gst_verified;
            $data['buyer_gst_legal_name'] = $customer->gst_legal_name;
            $data['buyer_gst_trade_name'] = $customer->gst_trade_name;
            $data['buyer_gst_status'] = $customer->gst_status;
            $data['buyer_type'] = $customer->type ?: 'user';
        }

        if ($staff) {
            $data['staff_company_id'] = $staff->company_id;
            $data['staff_seller_role_id'] = $staff->seller_role_id;
            $data['staff_is_active'] = (bool) $staff->is_active;
        }

        if ($agent) {
            $data['agent_code'] = $agent->agent_code;
            $data['agent_alternate_mobile'] = $agent->alternate_mobile;
            $data['agent_territory'] = $agent->territory;
            $data['agent_joining_date'] = $agent->joining_date?->format('Y-m-d');
            $data['agent_supervisor_user_id'] = $agent->supervisor_user_id;
            $data['agent_kyc_status'] = $agent->kyc_status;
        }

        return $data;
    }

    /**
     * Persist User + linked role entity inside a single transaction.
     */
    public function createWithRole(array $formData): User
    {
        User::ensureProfileColumnsExist();
        $parsed = $this->splitFormData($formData);

        return DB::transaction(function () use ($parsed, $formData) {
            $user = User::create($parsed['user_data']);
            $this->provisionLinkedRole($user, $parsed['role'], $formData);
            return $user->fresh();
        });
    }

    /**
     * Update existing User + linked role entity inside a single transaction.
     */
    public function updateWithRole(User $user, array $formData): User
    {
        User::ensureProfileColumnsExist();
        $parsed = $this->splitFormData($formData);

        return DB::transaction(function () use ($user, $parsed, $formData) {
            $user->fill($parsed['user_data']);
            $user->save();
            $this->provisionLinkedRole($user, $parsed['role'], $formData);
            return $user->fresh();
        });
    }

    public function provisionLinkedRole(User $user, string $role, array $formData): void
    {
        $mobile = trim((string) ($formData['mobile'] ?? $user->mobile ?? ''));
        $whatsapp = trim((string) ($formData['whatsappno'] ?? $user->whatsappno ?? $mobile));
        $address = trim((string) ($formData['address'] ?? $user->address ?? ''));
        $city = trim((string) ($formData['city'] ?? $user->city ?? ''));
        $state = trim((string) ($formData['state'] ?? $user->state ?? ''));
        $pincode = preg_replace('/\D+/', '', (string) ($formData['pincode'] ?? $user->pincode ?? ''));

        if ($role === self::ROLE_SELLER) {
            $existingCompany = Company::where('user_id', $user->id)->first();
            $defaultStatus = $existingCompany
                ? (in_array(strtolower(trim((string) $existingCompany->getRawOriginal('status'))), ['1', 'active', 'true'], true) ? '1' : '0')
                : '0';
            $defaultAllowPurchase = $existingCompany ? (bool) ($existingCompany->allow_purchase ?? false) : false;

            $companyAttrs = [
                'user_id'         => $user->id,
                'name'            => trim((string) ($formData['seller_company_name'] ?? '')) ?: $user->name,
                'email'           => $user->email,
                'mobile'          => $mobile,
                'maincategory_id' => !empty($formData['seller_maincategory_id']) ? (int) $formData['seller_maincategory_id'] : null,
                'gst'             => strtoupper(trim((string) ($formData['seller_gst'] ?? ''))),
                'crn'             => trim((string) ($formData['seller_crn'] ?? '0')) ?: '0',
                'minordervalue'   => is_numeric($formData['seller_minordervalue'] ?? null) ? $formData['seller_minordervalue'] : 9999,
                'comission'       => is_numeric($formData['seller_comission'] ?? null) ? $formData['seller_comission'] : 0,
                'status'          => $formData['seller_status'] ?? $defaultStatus,
                'allow_purchase'  => array_key_exists('seller_allow_purchase', $formData) ? (bool) $formData['seller_allow_purchase'] : $defaultAllowPurchase,
                'city'            => $city !== '' ? $city : null,
                'state'           => $state !== '' ? $state : null,
                'pincode'         => $pincode !== '' ? $pincode : '0',
                'address'         => $address !== '' ? $address : null,
                'gst_legal_name'  => trim((string) ($formData['seller_gst_legal_name'] ?? '')) ?: null,
                'gst_trade_name'  => trim((string) ($formData['seller_gst_trade_name'] ?? '')) ?: null,
                'gst_status'      => trim((string) ($formData['seller_gst_status'] ?? '')) ?: null,
                'gst_taxpayer_type'     => trim((string) ($formData['seller_gst_taxpayer_type'] ?? '')) ?: null,
                'gst_registration_date' => trim((string) ($formData['seller_gst_registration_date'] ?? '')) ?: null,
            ];

            $filtered = $this->filterTableColumns('companies', $companyAttrs);
            Company::updateOrCreate(['user_id' => $user->id], $filtered);
            return;
        }

        if ($role === self::ROLE_BUYER) {
            $existingCustomer = $this->findLinkedCustomer($user, $mobile);
            $gst = strtoupper(trim((string) ($formData['buyer_gstorpan'] ?? '')));
            $gstVerified = !empty($formData['buyer_gst_verified'])
                && preg_match(GstVerificationService::GST_REGEX, $gst);

            $locationStr = implode(', ', array_filter([$city, $state])) ?: ($existingCustomer?->location ?? '');
            $customerAttrs = [
                'name'              => $user->name,
                'email'             => $user->email,
                'mobile'            => $mobile !== '' ? $mobile : ($existingCustomer?->mobile ?? null),
                'whatsappno'        => $whatsapp !== '' ? $whatsapp : ($mobile !== '' ? $mobile : ($existingCustomer?->whatsappno ?? null)),
                'password'          => $user->password,
                'type'              => in_array(($formData['buyer_type'] ?? 'user'), ['user', 'vendor'], true) ? $formData['buyer_type'] : 'user',
                'status'            => (($user->status ?? 'active') === 'inactive') ? 'deactive' : 'active',
                'location'          => $locationStr,
                'gstorpan'          => $gst !== '' ? $gst : ($existingCustomer?->gstorpan ?? null),
                'gst_verified'      => $gstVerified,
                'gst_verified_at'   => $gstVerified ? ($existingCustomer?->gst_verified_at ?: now()) : null,
                'gst_legal_name'    => trim((string) ($formData['buyer_gst_legal_name'] ?? '')) ?: ($existingCustomer?->gst_legal_name ?? null),
                'gst_trade_name'    => trim((string) ($formData['buyer_gst_trade_name'] ?? '')) ?: ($existingCustomer?->gst_trade_name ?? null),
                'gst_status'        => trim((string) ($formData['buyer_gst_status'] ?? '')) ?: ($existingCustomer?->gst_status ?? null),
                'gst_address'       => $address !== '' ? $address : ($existingCustomer?->gst_address ?? null),
                'regby'             => $existingCustomer?->regby ?: 'admin',
            ];

            $filtered = $this->filterTableColumns('customers', $customerAttrs);
            if ($existingCustomer) {
                $existingCustomer->fill($filtered);
                $existingCustomer->save();
            } else {
                Customer::create($filtered);
            }
            return;
        }

        if ($role === self::ROLE_SELLER_STAFF) {
            if (!Schema::hasTable('seller_staff')) {
                return;
            }
            $companyId = !empty($formData['staff_company_id']) ? (int) $formData['staff_company_id'] : Company::query()->value('id');
            $roleId = !empty($formData['staff_seller_role_id']) ? (int) $formData['staff_seller_role_id'] : SellerRole::query()->value('id');
            if (!$companyId || !$roleId) {
                return;
            }
            $isActive = array_key_exists('staff_is_active', $formData) ? (bool) $formData['staff_is_active'] : true;
            $inviterId = auth()->id() ?: User::query()->where('id', '!=', $user->id)->value('id');

            $staffAttrs = $this->filterTableColumns('seller_staff', [
                'company_id'     => $companyId,
                'user_id'        => $user->id,
                'seller_role_id' => $roleId,
                'invited_by'     => $inviterId,
                'is_active'      => $isActive,
                'activated_at'   => $isActive ? now() : null,
                'deactivated_at' => $isActive ? null : now(),
            ]);
            SellerStaff::updateOrCreate(['user_id' => $user->id], $staffAttrs);
            return;
        }

        if ($role === self::ROLE_FIELD_AGENT) {
            if (!Schema::hasTable('field_agents')) {
                return;
            }
            $existingAgent = FieldAgent::where('user_id', $user->id)->first();
            $agentCode = strtoupper(trim((string) ($formData['agent_code'] ?? $existingAgent?->agent_code ?? '')));
            if ($agentCode === '') {
                $agentCode = 'FSA-' . date('Y') . '-' . str_pad((string) $user->id, 4, '0', STR_PAD_LEFT);
            }
            $supervisorId = !empty($formData['agent_supervisor_user_id']) ? (int) $formData['agent_supervisor_user_id'] : null;
            $supervisorName = $supervisorId ? User::where('id', $supervisorId)->value('name') : null;

            $agentAttrs = $this->filterTableColumns('field_agents', [
                'user_id'            => $user->id,
                'agent_code'         => $agentCode,
                'name'               => $user->name,
                'email'              => $user->email,
                'mobile'             => $mobile !== '' ? $mobile : ($existingAgent?->mobile ?? (string) $user->id),
                'alternate_mobile'   => trim((string) ($formData['agent_alternate_mobile'] ?? '')) ?: null,
                'territory'          => trim((string) ($formData['agent_territory'] ?? '')) ?: ($city ?: 'General'),
                'territory_city'     => $city !== '' ? $city : null,
                'territory_state'    => $state !== '' ? $state : null,
                'status'             => (($user->status ?? 'active') === 'inactive') ? FieldAgent::STATUS_INACTIVE : FieldAgent::STATUS_ACTIVE,
                'joining_date'       => !empty($formData['agent_joining_date']) ? $formData['agent_joining_date'] : now()->toDateString(),
                'supervisor_user_id' => $supervisorId,
                'supervisor_name'    => $supervisorName,
                'kyc_status'         => trim((string) ($formData['agent_kyc_status'] ?? FieldAgent::KYC_NOT_SUBMITTED)),
                'notes'              => $user->notes,
                'created_by_user_id' => $existingAgent?->created_by_user_id ?: auth()->id(),
                'updated_by_user_id' => auth()->id(),
            ]);

            if ($existingAgent) {
                $existingAgent->fill($agentAttrs);
                $existingAgent->save();
            } else {
                FieldAgent::create($agentAttrs);
            }
        }
    }

    private function findLinkedCustomer(User $user, string $mobile = ''): ?Customer
    {
        try {
            if (!Schema::hasTable('customers')) {
                return null;
            }
            $mob = $mobile !== '' ? $mobile : trim((string) ($user->mobile ?? ''));
            return Customer::query()
                ->where('email', $user->email)
                ->when($mob !== '', fn ($q) => $q->orWhere('mobile', $mob))
                ->first();
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function ensureUsersProfileSchema(): void
    {
        User::ensureProfileColumnsExist();
    }

    protected function getTableColumns(string $table): array
    {
        if ($table === 'users') {
            $this->ensureUsersProfileSchema();
        }
        if (!Schema::hasTable($table)) {
            return [];
        }
        return Schema::getColumnListing($table);
    }

    private function filterTableColumns(string $table, array $attrs): array
    {
        try {
            $list = $this->getTableColumns($table);
            if (empty($list)) {
                return $attrs;
            }
            $cols = array_flip($list);
            return array_intersect_key($attrs, $cols);
        } catch (\Throwable $e) {
            return $attrs;
        }
    }
}
