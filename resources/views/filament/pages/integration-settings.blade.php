<x-filament::page>
    <div class="space-y-6">
        {{-- Live Integration Status Matrix --}}
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="p-4 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
                <div class="text-xs font-semibold uppercase text-gray-500">WhatsApp Meta Cloud API</div>
                <div class="mt-2 flex items-center gap-2">
                    @if(!empty($wa['access_token']) && !empty($wa['phone_number_id']))
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-green-100 text-green-800">CONFIGURED</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">NEEDS TOKEN (.env)</span>
                    @endif
                </div>
                <div class="text-xs text-gray-500 mt-2">Phone ID: {{ $wa['phone_number_id'] ?: 'Not set' }} ({{ $wa['api_version'] }})</div>
            </div>

            <div class="p-4 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
                <div class="text-xs font-semibold uppercase text-gray-500">Email OTP (Hostinger SMTP)</div>
                <div class="mt-2 flex items-center gap-2">
                    @if($mailReady)
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-green-100 text-green-800">SMTP READY</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">NEEDS SMTP (.env)</span>
                    @endif
                </div>
                <div class="text-xs text-gray-500 mt-2">{{ $mailHost }} | {{ $mailUser }}</div>
            </div>

            <div class="p-4 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
                <div class="text-xs font-semibold uppercase text-gray-500">GST Verification API</div>
                <div class="mt-2 flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800">PROVIDER: {{ strtoupper($gst['provider']) }}</span>
                </div>
                <div class="text-xs text-gray-500 mt-2">
                    CRM: {{ $gst['crm_enabled'] ? 'Enabled' : 'Disabled' }} |
                    SprintVerify: {{ !empty($gst['sprintverify_key']) ? 'Key Set' : 'Not Set' }}
                </div>
            </div>

            <div class="p-4 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
                <div class="text-xs font-semibold uppercase text-gray-500">PayU Payment Gateway</div>
                <div class="mt-2 flex items-center gap-2">
                    @if(!$payu['is_uat'])
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-green-100 text-green-800">LIVE / PRODUCTION (env=0)</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">UAT / SANDBOX (env=1)</span>
                    @endif
                </div>
                <div class="text-xs text-gray-500 mt-2">
                    Key: {{ $payu['key'] ? substr($payu['key'], 0, 4) . '***' : 'Not set' }} | {{ $payu['checkout_url'] }}
                </div>
            </div>
        </div>

        {{-- Section 1: WhatsApp Cloud API Config & Test --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="p-5 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 space-y-4">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">WhatsApp Business Cloud API</h3>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Phone Number ID (DB Override / .env)</label>
                        <input type="text" wire:model.defer="whatsappPhoneNumberId" class="w-full rounded-lg border-gray-300 text-sm" placeholder="960010463853608">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Permanent Access Token (Leave blank to keep existing)</label>
                        <input type="password" wire:model.defer="whatsappAccessToken" class="w-full rounded-lg border-gray-300 text-sm" placeholder="EAATYG...">
                    </div>
                    <button type="button" wire:click="saveWhatsappSettings" class="px-4 py-2 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700">
                        Save WhatsApp Settings
                    </button>
                </div>

                <hr class="border-gray-200">
                <h4 class="text-sm font-bold text-gray-800 dark:text-gray-200">Send Test WhatsApp Message / OTP</h4>
                <div class="space-y-2">
                    <input type="text" wire:model.defer="testWhatsappMobile" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Mobile (e.g. 9876543210)">
                    <select wire:model="testWhatsappType" class="w-full rounded-lg border-gray-300 text-sm">
                        <option value="otp">Send Test OTP Template ({{ $wa['otp_template'] }})</option>
                        <option value="text">Send Free-Form Text Message</option>
                    </select>
                    @if($testWhatsappType === 'text')
                        <textarea wire:model.defer="testWhatsappMessage" rows="2" class="w-full rounded-lg border-gray-300 text-sm"></textarea>
                    @endif
                    <button type="button" wire:click="sendTestWhatsapp" class="px-4 py-2 bg-green-600 text-white text-sm font-semibold rounded-lg hover:bg-green-700">
                        Dispatch Test WhatsApp
                    </button>
                </div>
            </div>

            {{-- Section 2: Gmail OTP & PayU Live Settings --}}
            <div class="space-y-6">
                <div class="p-5 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 space-y-3">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Email OTP Verification Test (Hostinger SMTP)</h3>
                    <p class="text-xs text-gray-500">Configure <code>MAIL_HOST=smtp.hostinger.com</code>, <code>MAIL_PORT=465</code>, <code>MAIL_ENCRYPTION=ssl</code>, <code>MAIL_USERNAME</code>, and <code>MAIL_PASSWORD</code> in <code>.env</code>.</p>
                    <div class="flex gap-2">
                        <input type="email" wire:model.defer="testEmail" class="flex-1 rounded-lg border-gray-300 text-sm" placeholder="recipient@gmail.com">
                        <button type="button" wire:click="sendTestGmailOtp" class="px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-lg hover:bg-indigo-700">
                            Send Test OTP
                        </button>
                    </div>
                </div>

                <div class="p-5 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 space-y-3">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">PayU Payment Gateway (Live Environment)</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Environment Mode</label>
                            <select wire:model.defer="payuMode" class="w-full rounded-lg border-gray-300 text-sm">
                                <option value="production">Live / Production (env=0)</option>
                                <option value="uat">Sandbox / UAT (env=1)</option>
                                <option value="auto">Auto Detect</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Live Merchant Key</label>
                            <input type="text" wire:model.defer="payuProdKey" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Live PayU Key">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Live Merchant Salt</label>
                            <input type="password" wire:model.defer="payuProdSalt" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Leave blank to keep">
                        </div>
                    </div>
                    <button type="button" wire:click="savePayuSettings" class="px-4 py-2 bg-primary-600 text-white text-sm font-semibold rounded-lg hover:bg-primary-700">
                        Save PayU Settings
                    </button>

                    <div class="pt-3 border-t border-gray-200 flex gap-2">
                        <input type="text" wire:model.defer="testPayuTxnid" class="flex-1 rounded-lg border-gray-300 text-sm" placeholder="Order No / txnid to verify via PayU S2S">
                        <button type="button" wire:click="runTestPayuVerify" class="px-4 py-2 bg-gray-800 text-white text-sm font-semibold rounded-lg">
                            Check PayU S2S
                        </button>
                    </div>
                    @if($payuVerifyResult)
                        <pre class="text-xs bg-gray-900 text-green-300 p-3 rounded-lg overflow-x-auto">{{ json_encode($payuVerifyResult, JSON_PRETTY_PRINT) }}</pre>
                    @endif
                </div>
            </div>
        </div>

        {{-- Section 3: GST Verification Config & Live Tester --}}
        <div class="p-5 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 space-y-4">
            <h3 class="text-base font-bold text-gray-900 dark:text-white">GST Verification API (CRM + Paysprint SprintVerify)</h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Provider Mode</label>
                    <select wire:model.defer="gstProvider" class="w-full rounded-lg border-gray-300 text-sm">
                        <option value="auto">Auto (SprintVerify -> CRM)</option>
                        <option value="crm">CRM GST Check (crm.apnifactory.co.in)</option>
                        <option value="sprintverify">Paysprint SprintVerify</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">SprintVerify Partner ID</label>
                    <input type="text" wire:model.defer="sprintverifyPartner" class="w-full rounded-lg border-gray-300 text-sm" placeholder="CORP00001">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">SprintVerify Authorised Key</label>
                    <input type="password" wire:model.defer="sprintverifyKey" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Leave blank to keep">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">SprintVerify JWT Secret</label>
                    <input type="password" wire:model.defer="sprintverifySecret" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Leave blank to keep">
                </div>
            </div>
            <div class="flex flex-wrap gap-3 items-center">
                <button type="button" wire:click="saveGstSettings" class="px-4 py-2 bg-primary-600 text-white text-sm font-semibold rounded-lg">
                    Save GST Settings
                </button>
                <div class="flex gap-2 flex-1 max-w-md">
                    <input type="text" wire:model.defer="testGstin" class="flex-1 rounded-lg border-gray-300 text-sm uppercase" placeholder="Enter 15-digit GSTIN">
                    <button type="button" wire:click="runTestGstLookup" class="px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-lg">
                        Test Verify GSTIN
                    </button>
                </div>
            </div>
            @if($gstResult)
                <pre class="text-xs bg-gray-900 text-cyan-200 p-3 rounded-lg overflow-x-auto">{{ json_encode($gstResult, JSON_PRETTY_PRINT) }}</pre>
            @endif
        </div>

        {{-- Section 4: Recent WhatsApp Delivery Logs --}}
        <div class="p-5 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
            <h3 class="text-base font-bold text-gray-900 dark:text-white mb-3">Recent WhatsApp & API Delivery Logs</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200">
                        <tr>
                            <th class="p-2">Action</th>
                            <th class="p-2">Request</th>
                            <th class="p-2">Response</th>
                            <th class="p-2">Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr class="border-b border-gray-100 dark:border-gray-700">
                                <td class="p-2 font-semibold">{{ $log->actionon ?? $log->pagename ?? '—' }}</td>
                                <td class="p-2 max-w-xs truncate">{{ $log->request ?? '—' }}</td>
                                <td class="p-2 max-w-xs truncate">{{ $log->response ?? '—' }}</td>
                                <td class="p-2 whitespace-nowrap">{{ $log->updateon ?? $log->created_at ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="p-3 text-gray-400 text-center">No logs recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament::page>
