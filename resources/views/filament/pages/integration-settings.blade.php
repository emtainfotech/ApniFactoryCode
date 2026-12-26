<x-filament::page>
    <style>
        .af-int-wrap {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .af-int-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
        }
        .af-int-main-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
            align-items: start;
        }
        .af-int-col {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .af-int-form-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }
        .af-int-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 18px 20px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        }
        .dark .af-int-card {
            background: #1f2937;
            border-color: #374151;
        }
        .af-stat-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 14px 16px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 8px;
        }
        .dark .af-stat-card {
            background: #1f2937;
            border-color: #374151;
        }
        .af-stat-title {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #6b7280;
        }
        .dark .af-stat-title { color: #9ca3af; }
        .af-stat-meta {
            font-size: 12px;
            color: #4b5563;
            word-break: break-all;
            line-height: 1.4;
        }
        .dark .af-stat-meta { color: #d1d5db; }
        .af-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.02em;
            width: fit-content;
        }
        .af-badge-green { background: #dcfce7; color: #166534; }
        .af-badge-amber { background: #fef3c7; color: #92400e; }
        .af-badge-blue  { background: #dbeafe; color: #1e40af; }
        .af-badge-gray  { background: #f3f4f6; color: #374151; }
        .af-badge-red   { background: #fee2e2; color: #991b1b; }
        .dark .af-badge-green { background: rgba(22, 163, 74, 0.22); color: #86efac; }
        .dark .af-badge-amber { background: rgba(217, 119, 6, 0.22); color: #fcd34d; }
        .dark .af-badge-blue  { background: rgba(37, 99, 235, 0.22); color: #93c5fd; }
        .dark .af-badge-gray  { background: #374151; color: #d1d5db; }
        .dark .af-badge-red   { background: rgba(220, 38, 38, 0.22); color: #fca5a5; }
        .af-card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 1px solid #f1f5f9;
        }
        .dark .af-card-head { border-bottom-color: #374151; }
        .af-card-title {
            font-size: 15px;
            font-weight: 700;
            color: #111827;
            margin: 0;
        }
        .dark .af-card-title { color: #f9fafb; }
        .af-card-sub {
            font-size: 12px;
            color: #6b7280;
            margin: 2px 0 0 0;
        }
        .dark .af-card-sub { color: #9ca3af; }
        .af-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 5px;
        }
        .dark .af-label { color: #d1d5db; }
        .af-hint-saved {
            font-size: 11px;
            font-weight: 600;
            color: #15803d;
        }
        .af-hint-missing {
            font-size: 11px;
            font-weight: 600;
            color: #b45309;
        }
        .af-input, .af-select, .af-textarea {
            width: 100%;
            border: 1px solid #d1d5db;
            border-radius: 9px;
            padding: 8px 11px;
            font-size: 13px;
            background: #ffffff;
            color: #111827;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .af-input:focus, .af-select:focus, .af-textarea:focus {
            outline: none;
            border-color: #d97706;
            box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.15);
        }
        .dark .af-input, .dark .af-select, .dark .af-textarea {
            background: #111827;
            border-color: #4b5563;
            color: #f9fafb;
        }
        .af-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 15px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 600;
            color: #ffffff;
            border: none;
            cursor: pointer;
            text-decoration: none;
            white-space: nowrap;
            transition: filter 0.15s, transform 0.05s;
        }
        .af-btn:hover { filter: brightness(0.95); }
        .af-btn:active { transform: translateY(1px); }
        .af-btn:disabled { opacity: 0.6; cursor: wait; }
        .af-btn-amber  { background: #d97706; }
        .af-btn-green  { background: #16a34a; }
        .af-btn-indigo { background: #4f46e5; }
        .af-btn-blue   { background: #2563eb; }
        .af-btn-dark   { background: #1f2937; }
        .af-btn-outline {
            background: #f8fafc;
            color: #1e293b;
            border: 1px solid #cbd5e1;
        }
        .dark .af-btn-outline {
            background: #374151;
            color: #f1f5f9;
            border-color: #4b5563;
        }
        .af-section-divider {
            border-top: 1px dashed #e5e7eb;
            margin: 16px 0;
            padding-top: 14px;
        }
        .dark .af-section-divider { border-top-color: #374151; }
        .af-inline-row {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .af-pre-box {
            margin-top: 10px;
            background: #0f172a;
            color: #e2e8f0;
            padding: 12px;
            border-radius: 10px;
            font-size: 11.5px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            overflow-x: auto;
            max-height: 220px;
            line-height: 1.45;
        }
        .af-alert-ok {
            margin-top: 10px;
            padding: 9px 12px;
            border-radius: 9px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            font-size: 12px;
            font-weight: 600;
        }
        .af-alert-err {
            margin-top: 10px;
            padding: 9px 12px;
            border-radius: 9px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            font-size: 12px;
            font-weight: 600;
        }
        .af-log-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            text-align: left;
        }
        .af-log-table th {
            padding: 9px 10px;
            background: #f8fafc;
            color: #475569;
            font-weight: 700;
            border-bottom: 1px solid #e2e8f0;
        }
        .dark .af-log-table th {
            background: #111827;
            color: #cbd5e1;
            border-bottom-color: #374151;
        }
        .af-log-table td {
            padding: 9px 10px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: top;
            color: #334155;
        }
        .dark .af-log-table td {
            border-bottom-color: #374151;
            color: #e2e8f0;
        }
        .af-truncate-cell {
            max-width: 280px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .af-log-details summary {
            cursor: pointer;
            font-weight: 600;
            color: #2563eb;
            list-style: none;
        }
        .af-log-details pre {
            margin-top: 6px;
            padding: 8px;
            border-radius: 8px;
            background: #0f172a;
            color: #e2e8f0;
            font-size: 11px;
            white-space: pre-wrap;
            word-break: break-all;
            max-width: 420px;
        }
        @media (max-width: 1024px) {
            .af-int-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .af-int-main-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 640px) {
            .af-int-stats, .af-int-form-2 { grid-template-columns: 1fr; }
            .af-inline-row { flex-direction: column; align-items: stretch; }
        }
    </style>

    <div class="af-int-wrap">
        {{-- Top Status Summary Cards --}}
        <div class="af-int-stats">
            <div class="af-stat-card">
                <div class="af-stat-title">WhatsApp Meta Cloud API</div>
                <div>
                    @if(empty($wa['enabled']))
                        <span class="af-badge af-badge-gray">DISABLED</span>
                    @elseif(!empty($wa['access_token']) && !empty($wa['phone_number_id']))
                        <span class="af-badge af-badge-green">CONFIGURED &amp; ACTIVE</span>
                    @else
                        <span class="af-badge af-badge-amber">NEEDS ACCESS TOKEN</span>
                    @endif
                </div>
                <div class="af-stat-meta">
                    Phone ID: <strong>{{ $wa['phone_number_id'] ?: 'Not set' }}</strong><br>
                    Graph API: {{ $wa['api_version'] ?? 'v22.0' }}
                </div>
            </div>

            <div class="af-stat-card">
                <div class="af-stat-title">Email OTP (Hostinger SMTP)</div>
                <div>
                    @if($mailReady)
                        <span class="af-badge af-badge-green">SMTP READY</span>
                    @else
                        <span class="af-badge af-badge-amber">NEEDS CREDENTIALS</span>
                    @endif
                </div>
                <div class="af-stat-meta">
                    {{ $mailHost }}:{{ $mail['port'] ?? 465 }} ({{ strtoupper((string)($mail['encryption'] ?? 'ssl')) }})<br>
                    From: <strong>{{ $mail['from_address'] ?: $mailUser }}</strong>
                </div>
            </div>

            <div class="af-stat-card">
                <div class="af-stat-title">GST Verification API</div>
                <div>
                    <span class="af-badge af-badge-blue">PROVIDER: {{ strtoupper((string)($gst['provider'] ?? 'auto')) }}</span>
                </div>
                <div class="af-stat-meta">
                    CRM API: <strong>{{ !empty($gst['crm_enabled']) ? 'Enabled' : 'Disabled' }}</strong><br>
                    SprintVerify: <strong>{{ !empty($gst['sprintverify_key']) ? 'Key Configured' : 'Not Set' }}</strong>
                </div>
            </div>

            <div class="af-stat-card">
                <div class="af-stat-title">PayU Payment Gateway</div>
                <div>
                    @if(!$payu['is_uat'])
                        @if(!empty($payu['credentials_ready']))
                            <span class="af-badge af-badge-green">LIVE / PRODUCTION (env=0)</span>
                        @else
                            <span class="af-badge af-badge-red">LIVE KEY / SALT MISSING</span>
                        @endif
                    @else
                        <span class="af-badge af-badge-amber">SANDBOX / UAT (env=1)</span>
                    @endif
                </div>
                <div class="af-stat-meta">
                    Key: <strong>{{ !empty($payu['key']) ? substr($payu['key'], 0, 4) . '***' : 'Not set' }}</strong> &bull;
                    Salt: <strong>{{ !empty($payu['salt']) ? 'Set' : 'Missing' }}</strong><br>
                    {{ $payu['checkout_url'] }}
                </div>
            </div>
        </div>

        {{-- Main 2-Column Configuration & Testing Grid --}}
        <div class="af-int-main-grid">
            {{-- LEFT COLUMN --}}
            <div class="af-int-col">
                {{-- Card 1: WhatsApp Business Cloud API & Live Tester --}}
                <div class="af-int-card">
                    <div class="af-card-head">
                        <div>
                            <h3 class="af-card-title">WhatsApp Business Cloud API</h3>
                            <p class="af-card-sub">Meta Cloud API credentials stored in database override <code>.env</code>.</p>
                        </div>
                        @if($templatesUrl)
                            <a href="{{ $templatesUrl }}" class="af-btn af-btn-outline">
                                Manage Templates
                            </a>
                        @endif
                    </div>

                    <div style="display:flex; flex-direction:column; gap:12px;">
                        <label style="display:flex; align-items:center; gap:8px; font-size:13px; font-weight:600; cursor:pointer;">
                            <input type="checkbox" wire:model.defer="whatsappEnabled" style="width:16px; height:16px; accent-color:#d97706;">
                            <span>Enable WhatsApp OTP &amp; Order Notifications</span>
                        </label>

                        <div class="af-int-form-2">
                            <div>
                                <label class="af-label"><span>Phone Number ID</span></label>
                                <input type="text" wire:model.defer="whatsappPhoneNumberId" class="af-input" placeholder="960010463853608">
                            </div>
                            <div>
                                <label class="af-label"><span>Meta API Version</span></label>
                                <input type="text" wire:model.defer="whatsappApiVersion" class="af-input" placeholder="v22.0">
                            </div>
                        </div>

                        <div>
                            <label class="af-label">
                                <span>Permanent Access Token</span>
                                @if(!empty($wa['access_token']))
                                    <span class="af-hint-saved">Saved ({{ substr($wa['access_token'], 0, 6) }}***)</span>
                                @else
                                    <span class="af-hint-missing">Not configured</span>
                                @endif
                            </label>
                            <input type="password" wire:model.defer="whatsappAccessToken" class="af-input" placeholder="Leave blank to keep existing token">
                        </div>

                        <div>
                            <button type="button" wire:click="saveWhatsappSettings" wire:loading.attr="disabled" class="af-btn af-btn-amber">
                                <span wire:loading.remove wire:target="saveWhatsappSettings">Save WhatsApp Settings</span>
                                <span wire:loading wire:target="saveWhatsappSettings">Saving...</span>
                            </button>
                        </div>
                    </div>

                    <div class="af-section-divider">
                        <h4 class="af-card-title" style="font-size:13.5px; margin-bottom:4px;">Send Test WhatsApp Message / Approved Template</h4>
                        <p class="af-card-sub" style="margin-bottom:10px;">Templates work anytime; free-form text requires an open 24h Meta customer window.</p>

                        <div style="display:flex; flex-direction:column; gap:10px;">
                            <div class="af-int-form-2">
                                <div>
                                    <label class="af-label"><span>Recipient Mobile</span></label>
                                    <input type="text" wire:model.defer="testWhatsappMobile" class="af-input" placeholder="e.g. 9876543210">
                                </div>
                                <div>
                                    <label class="af-label"><span>Message / Template Type</span></label>
                                    <select wire:model="testWhatsappType" class="af-select">
                                        @foreach($templates as $tpl)
                                            <option value="template:{{ $tpl['actionon'] }}">{{ $tpl['label'] }} ({{ $tpl['template'] }})</option>
                                        @endforeach
                                        <option value="text">Free-Form Text Message (24h window)</option>
                                    </select>
                                </div>
                            </div>

                            @if($testWhatsappType === 'text')
                                <textarea wire:model.defer="testWhatsappMessage" rows="2" class="af-textarea" placeholder="Enter test WhatsApp text"></textarea>
                            @endif

                            <div>
                                <button type="button" wire:click="sendTestWhatsapp" wire:loading.attr="disabled" class="af-btn af-btn-green">
                                    <span wire:loading.remove wire:target="sendTestWhatsapp">Dispatch Test WhatsApp</span>
                                    <span wire:loading wire:target="sendTestWhatsapp">Sending...</span>
                                </button>
                            </div>

                            @if($whatsappTestResult)
                                <div class="{{ !empty($whatsappTestResult['sent']) ? 'af-alert-ok' : 'af-alert-err' }}">
                                    {{ !empty($whatsappTestResult['sent']) ? 'Dispatched to WhatsApp Cloud API.' : ('Failed: ' . ($whatsappTestResult['error'] ?? 'Unknown error')) }}
                                </div>
                                <pre class="af-pre-box">{{ json_encode($whatsappTestResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Card 2: GST Verification API --}}
                <div class="af-int-card">
                    <div class="af-card-head">
                        <div>
                            <h3 class="af-card-title">GST Verification API</h3>
                            <p class="af-card-sub">Supports Paysprint SprintVerify and ApniFactory CRM GST Lookup.</p>
                        </div>
                    </div>

                    <div class="af-int-form-2" style="margin-bottom:12px;">
                        <div>
                            <label class="af-label"><span>Provider Mode</span></label>
                            <select wire:model.defer="gstProvider" class="af-select">
                                <option value="auto">Auto (SprintVerify &rarr; GSTINCheck &rarr; CRM)</option>
                                <option value="crm">CRM GST Check (crm.apnifactory.co.in)</option>
                                <option value="gstincheck">GSTINCheck (sheet.gstincheck.co.in)</option>
                                <option value="sprintverify">Paysprint SprintVerify Only</option>
                            </select>
                        </div>
                        <div>
                            <label class="af-label"><span>SprintVerify Partner ID</span></label>
                            <input type="text" wire:model.defer="sprintverifyPartner" class="af-input" placeholder="CORP00001">
                        </div>
                        <div>
                            <label class="af-label">
                                <span>SprintVerify Authorised Key</span>
                                <span class="{{ !empty($gst['sprintverify_key']) ? 'af-hint-saved' : 'af-hint-missing' }}">
                                    {{ !empty($gst['sprintverify_key']) ? 'Saved' : 'Not set' }}
                                </span>
                            </label>
                            <input type="password" wire:model.defer="sprintverifyKey" class="af-input" placeholder="Leave blank to keep">
                        </div>
                        <div>
                            <label class="af-label">
                                <span>SprintVerify JWT Secret</span>
                                <span class="{{ !empty($gst['sprintverify_secret']) ? 'af-hint-saved' : 'af-hint-missing' }}">
                                    {{ !empty($gst['sprintverify_secret']) ? 'Saved' : 'Not set' }}
                                </span>
                            </label>
                            <input type="password" wire:model.defer="sprintverifySecret" class="af-input" placeholder="Leave blank to keep">
                        </div>
                        <div style="grid-column: span 2;">
                            <label class="af-label">
                                <span>GSTINCheck API Key (Optional Fallback Provider)</span>
                                <span class="{{ !empty($gst['gstincheck_key']) ? 'af-hint-saved' : 'af-hint-missing' }}">
                                    {{ !empty($gst['gstincheck_key']) ? 'Saved' : 'Not set' }}
                                </span>
                            </label>
                            <input type="password" wire:model.defer="gstincheckKey" class="af-input" placeholder="Paste sheet.gstincheck.co.in API key (used automatically if SprintVerify/CRM fails)">
                        </div>
                    </div>

                    <button type="button" wire:click="saveGstSettings" wire:loading.attr="disabled" class="af-btn af-btn-amber">
                        <span wire:loading.remove wire:target="saveGstSettings">Save GST Settings</span>
                        <span wire:loading wire:target="saveGstSettings">Saving...</span>
                    </button>

                    <div class="af-section-divider">
                        <label class="af-label"><span>Live GSTIN / PAN Verification Test</span></label>
                        <div class="af-inline-row">
                            <input type="text" wire:model.defer="testGstin" class="af-input" style="flex:1; text-transform:uppercase;" placeholder="Enter 15-digit GSTIN or 10-char PAN">
                            <button type="button" wire:click="runTestGstLookup" wire:loading.attr="disabled" class="af-btn af-btn-blue">
                                <span wire:loading.remove wire:target="runTestGstLookup">Test Verify GSTIN</span>
                                <span wire:loading wire:target="runTestGstLookup">Checking...</span>
                            </button>
                        </div>

                        @if($gstResult)
                            <div class="{{ !empty($gstResult['status']) ? 'af-alert-ok' : 'af-alert-err' }}">
                                {{ !empty($gstResult['status']) ? 'GSTIN Verified' : 'Verification Failed' }}: {{ $gstResult['message'] ?? '' }}
                            </div>
                            <pre class="af-pre-box">{{ json_encode($gstResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                        @endif
                    </div>
                </div>
            </div>

            {{-- RIGHT COLUMN --}}
            <div class="af-int-col">
                {{-- Card 3: Email OTP & Hostinger SMTP --}}
                <div class="af-int-card">
                    <div class="af-card-head">
                        <div>
                            <h3 class="af-card-title">Email OTP &amp; Hostinger SMTP</h3>
                            <p class="af-card-sub">Hostinger settings (port 465 SSL or 587 TLS) saved here override <code>.env</code>.</p>
                        </div>
                    </div>

                    <div class="af-int-form-2" style="margin-bottom:12px;">
                        <div>
                            <label class="af-label"><span>SMTP Host</span></label>
                            <input type="text" wire:model.defer="mailHost" class="af-input" placeholder="smtp.hostinger.com">
                        </div>
                        <div class="af-int-form-2" style="gap:8px;">
                            <div>
                                <label class="af-label"><span>Port</span></label>
                                <input type="text" wire:model.defer="mailPort" class="af-input" placeholder="465">
                            </div>
                            <div>
                                <label class="af-label"><span>Encryption</span></label>
                                <select wire:model.defer="mailEncryption" class="af-select">
                                    <option value="ssl">SSL (465)</option>
                                    <option value="tls">TLS (587)</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="af-label"><span>SMTP Username</span></label>
                            <input type="text" wire:model.defer="mailUsername" class="af-input" placeholder="verify@apnifactory.co.in">
                        </div>
                        <div>
                            <label class="af-label">
                                <span>SMTP Password</span>
                                <span class="{{ !empty($mail['password']) ? 'af-hint-saved' : 'af-hint-missing' }}">
                                    {{ !empty($mail['password']) ? 'Saved' : 'Not set' }}
                                </span>
                            </label>
                            <input type="password" wire:model.defer="mailPassword" class="af-input" placeholder="Leave blank to keep existing">
                        </div>
                    </div>

                    <div style="margin-bottom:12px;">
                        <label class="af-label"><span>From Email Address</span></label>
                        <input type="email" wire:model.defer="mailFromAddress" class="af-input" placeholder="verify@apnifactory.co.in">
                    </div>

                    <button type="button" wire:click="saveMailSettings" wire:loading.attr="disabled" class="af-btn af-btn-amber">
                        <span wire:loading.remove wire:target="saveMailSettings">Save SMTP Settings</span>
                        <span wire:loading wire:target="saveMailSettings">Saving...</span>
                    </button>

                    <div class="af-section-divider">
                        <label class="af-label"><span>Send Test Email OTP</span></label>
                        <div class="af-inline-row">
                            <input type="email" wire:model.defer="testEmail" class="af-input" style="flex:1;" placeholder="recipient@gmail.com">
                            <button type="button" wire:click="sendTestGmailOtp" wire:loading.attr="disabled" class="af-btn af-btn-indigo">
                                <span wire:loading.remove wire:target="sendTestGmailOtp">Send Test OTP</span>
                                <span wire:loading wire:target="sendTestGmailOtp">Sending...</span>
                            </button>
                        </div>

                        @if($mailTestResult)
                            <div class="{{ !empty($mailTestResult['sent']) ? 'af-alert-ok' : 'af-alert-err' }}">
                                {{ $mailTestResult['message'] ?? '' }}
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Card 4: PayU Payment Gateway --}}
                <div class="af-int-card">
                    <div class="af-card-head">
                        <div>
                            <h3 class="af-card-title">PayU Payment Gateway</h3>
                            <p class="af-card-sub">Switch Production/UAT mode and manage live Merchant Key &amp; Salt.</p>
                        </div>
                    </div>

                    <div style="display:flex; flex-direction:column; gap:12px;">
                        <div>
                            <label class="af-label"><span>Environment Mode</span></label>
                            <select wire:model.defer="payuMode" class="af-select">
                                <option value="production">Live / Production (env=0 &bull; secure.payu.in)</option>
                                <option value="uat">Sandbox / UAT (env=1 &bull; test.payu.in)</option>
                                <option value="auto">Auto Detect (Production if valid key/salt present)</option>
                            </select>
                        </div>

                        <div class="af-int-form-2">
                            <div>
                                <label class="af-label">
                                    <span>Live Merchant Key</span>
                                    <span class="{{ !empty($payu['key']) ? 'af-hint-saved' : 'af-hint-missing' }}">
                                        {{ !empty($payu['key']) ? substr($payu['key'], 0, 4) . '***' : 'Not set' }}
                                    </span>
                                </label>
                                <input type="text" wire:model.defer="payuProdKey" class="af-input" placeholder="Live PayU Key">
                            </div>
                            <div>
                                <label class="af-label">
                                    <span>Live Merchant Salt</span>
                                    <span class="{{ !empty($payu['salt']) ? 'af-hint-saved' : 'af-hint-missing' }}">
                                        {{ !empty($payu['salt']) ? 'Saved' : 'Not set' }}
                                    </span>
                                </label>
                                <input type="password" wire:model.defer="payuProdSalt" class="af-input" placeholder="Leave blank to keep existing">
                            </div>
                        </div>

                        <div>
                            <button type="button" wire:click="savePayuSettings" wire:loading.attr="disabled" class="af-btn af-btn-amber">
                                <span wire:loading.remove wire:target="savePayuSettings">Save PayU Settings</span>
                                <span wire:loading wire:target="savePayuSettings">Saving...</span>
                            </button>
                        </div>
                    </div>

                    <div class="af-section-divider">
                        <label class="af-label"><span>PayU Server-to-Server (S2S) Verification Test</span></label>
                        <div class="af-inline-row">
                            <input type="text" wire:model.defer="testPayuTxnid" class="af-input" style="flex:1;" placeholder="Order No / PayU txnid (e.g. AF-...)">
                            <button type="button" wire:click="runTestPayuVerify" wire:loading.attr="disabled" class="af-btn af-btn-dark">
                                <span wire:loading.remove wire:target="runTestPayuVerify">Check PayU S2S</span>
                                <span wire:loading wire:target="runTestPayuVerify">Checking...</span>
                            </button>
                        </div>

                        @if($payuVerifyResult)
                            <div class="{{ !empty($payuVerifyResult['verified']) ? 'af-alert-ok' : 'af-alert-err' }}">
                                PayU Status: {{ $payuVerifyResult['status'] ?? ($payuVerifyResult['message'] ?? 'Unknown') }}
                            </div>
                            <pre class="af-pre-box">{{ json_encode($payuVerifyResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Full-Width Card: Image Contact Moderation & Seller Banner Policy --}}
        <div class="af-int-card">
            <div class="af-card-head">
                <div>
                    <h3 class="af-card-title">Image Contact Moderation &amp; Seller Banner Upload Policy</h3>
                    <p class="af-card-sub">Reject uploaded Company Logos (500 &times; 500 px) and Store Banners (1000 &times; 500 px) containing phone numbers, emails, or physical addresses, and control whether Sellers can upload Store Banners.</p>
                </div>
                <span class="af-badge {{ $allowSellerBannerUpload ? 'af-badge-green' : 'af-badge-amber' }}">
                    {{ $allowSellerBannerUpload ? 'Seller Banner Upload: Enabled' : 'Seller Banner Upload: Admin-Only' }}
                </span>
            </div>

            <div class="af-int-form-2" style="margin-bottom:12px;">
                <label class="af-toggle-row" style="margin:0;">
                    <input type="checkbox" wire:model.defer="allowSellerBannerUpload">
                    <span>Allow Sellers to Upload Store Banner (1000 &times; 500 px) from Seller Profile</span>
                </label>
                <label class="af-toggle-row" style="margin:0;">
                    <input type="checkbox" wire:model.defer="imageContactModerationEnabled">
                    <span>Reject Logos/Banners Containing Phone Numbers, Emails, or Addresses</span>
                </label>
            </div>

            <div class="af-int-form-2" style="margin-bottom:12px;">
                <div>
                    <label class="af-label"><span>Gemini Vision API Key (Optional OCR)</span></label>
                    <input type="password" wire:model.defer="geminiApiKey" class="af-input" placeholder="Leave blank to keep existing / use Browser + Server OCR">
                </div>
                <div>
                    <label class="af-label"><span>OCR.space API Key (Optional OCR)</span></label>
                    <input type="password" wire:model.defer="ocrSpaceApiKey" class="af-input" placeholder="Leave blank to keep existing">
                </div>
            </div>

            <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                <span class="af-stat-meta">Client-side OCR (when online) + server-side OCR &amp; metadata screening enforce clean images whenever contact moderation is enabled.</span>
                <button type="button" wire:click="saveImageModerationSettings" wire:loading.attr="disabled" class="af-btn af-btn-green">
                    <span wire:loading.remove wire:target="saveImageModerationSettings">Save Media &amp; Moderation Settings</span>
                    <span wire:loading wire:target="saveImageModerationSettings">Saving...</span>
                </button>
            </div>
        </div>

        {{-- Full-Width Card: Recent WhatsApp & API Delivery Logs --}}
        <div class="af-int-card">
            <div class="af-card-head">
                <div>
                    <h3 class="af-card-title">Recent WhatsApp &amp; API Delivery Logs</h3>
                    <p class="af-card-sub">Latest 15 API dispatches recorded via database or <code>storage/logs/api_delivery.jsonl</code>.</p>
                </div>
                <button type="button" wire:click="$refresh" class="af-btn af-btn-outline">
                    Refresh Logs
                </button>
            </div>

            <div style="overflow-x:auto;">
                <table class="af-log-table">
                    <thead>
                        <tr>
                            <th>Action</th>
                            <th>Request Payload</th>
                            <th>API Response</th>
                            <th>Timestamp</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            @php
                                $act = (string)($log->actionon ?? $log->pagename ?? '—');
                                $req = (string)($log->request ?? '—');
                                $rsp = (string)($log->response ?? '—');
                                $ts  = (string)($log->updateon ?? $log->created_at ?? '—');
                                $isWhatsapp = str_starts_with(strtolower($act), 'whatsapp');
                            @endphp
                            <tr>
                                <td style="white-space:nowrap;">
                                    <span class="af-badge {{ $isWhatsapp ? 'af-badge-green' : 'af-badge-gray' }}">
                                        {{ $act }}
                                    </span>
                                </td>
                                <td>
                                    @if(strlen($req) > 65)
                                        <details class="af-log-details">
                                            <summary>{{ \Illuminate\Support\Str::limit($req, 65) }}</summary>
                                            <pre>{{ $req }}</pre>
                                        </details>
                                    @else
                                        <span class="af-truncate-cell">{{ $req }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if(strlen($rsp) > 65)
                                        <details class="af-log-details">
                                            <summary>{{ \Illuminate\Support\Str::limit($rsp, 65) }}</summary>
                                            <pre>{{ $rsp }}</pre>
                                        </details>
                                    @else
                                        <span class="af-truncate-cell">{{ $rsp }}</span>
                                    @endif
                                </td>
                                <td style="white-space:nowrap; font-size:11.5px; color:#64748b;">{{ $ts }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="text-align:center; padding:24px; color:#94a3b8;">
                                    No API delivery logs recorded yet. Dispatch a test WhatsApp message above to see live logs here.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament::page>
