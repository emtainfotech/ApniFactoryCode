<x-filament::page>
    <style>
        .af-upd-wrap {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .af-upd-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
        }
        .af-upd-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
            gap: 20px;
            align-items: start;
        }
        .af-upd-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        }
        .dark .af-upd-card {
            background: #1f2937;
            border-color: #374151;
        }
        .af-upd-stat {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 15px 18px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .dark .af-upd-stat {
            background: #1f2937;
            border-color: #374151;
        }
        .af-upd-stat-title {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #6b7280;
        }
        .dark .af-upd-stat-title { color: #9ca3af; }
        .af-upd-badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            width: fit-content;
        }
        .af-upd-green { background: #dcfce7; color: #166534; }
        .af-upd-gray  { background: #f3f4f6; color: #374151; }
        .af-upd-amber { background: #fef3c7; color: #92400e; }
        .af-upd-red   { background: #fee2e2; color: #991b1b; }
        .af-upd-blue  { background: #dbeafe; color: #1e40af; }
        .af-upd-form-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }
        .af-upd-label {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 5px;
        }
        .dark .af-upd-label { color: #e5e7eb; }
        .af-upd-input, .af-upd-textarea {
            width: 100%;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            padding: 9px 12px;
            font-size: 13px;
            background: #ffffff;
            color: #111827;
        }
        .dark .af-upd-input, .dark .af-upd-textarea {
            background: #111827;
            border-color: #4b5563;
            color: #f9fafb;
        }
        .af-upd-toggle-box {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            background: #f8fafc;
            cursor: pointer;
        }
        .dark .af-upd-toggle-box {
            background: #111827;
            border-color: #374151;
        }
        .af-upd-help {
            font-size: 11.5px;
            color: #6b7280;
            margin-top: 3px;
            line-height: 1.4;
        }
        .dark .af-upd-help { color: #9ca3af; }
        .af-upd-btn {
            background: #ea580c;
            color: #ffffff;
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
        }
        .af-upd-btn:hover { background: #c2410c; }
        .af-phone-mock {
            background: linear-gradient(145deg, #0f172a, #1e293b);
            border-radius: 26px;
            padding: 24px 16px;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .af-dialog-mock {
            background: #ffffff;
            border-radius: 20px;
            overflow: hidden;
            width: 100%;
            max-width: 320px;
            box-shadow: 0 20px 35px rgba(0, 0, 0, 0.3);
        }
        .af-dialog-hero {
            background: linear-gradient(135deg, #fff7ed, #ffedd5);
            padding: 20px 16px 14px;
            text-align: center;
            border-bottom: 1px solid #fed7aa;
        }
        .af-dialog-icon {
            width: 50px;
            height: 50px;
            margin: 0 auto 10px;
            border-radius: 15px;
            background: #ea580c;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 800;
        }
        @media (max-width: 960px) {
            .af-upd-stats, .af-upd-grid, .af-upd-form-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="af-upd-wrap">
        <div class="af-upd-stats">
            <div class="af-upd-stat">
                <div class="af-upd-stat-title">Update Popup Status</div>
                <div>
                    @if($updateEnabled)
                        <span class="af-upd-badge af-upd-green">ENABLED FOR OLD VERSIONS</span>
                    @else
                        <span class="af-upd-badge af-upd-gray">HIDDEN (DISABLED)</span>
                    @endif
                </div>
                <div class="af-upd-help">
                    Shown automatically when installed app <code>versionCode &lt; {{ $latestVersionCode }}</code> or <code>versionName &lt; {{ $latestVersionName }}</code>. Once updated, it hides automatically.
                </div>
            </div>

            <div class="af-upd-stat">
                <div class="af-upd-stat-title">Prompt Behaviour</div>
                <div>
                    @if($forceUpdate)
                        <span class="af-upd-badge af-upd-red">FORCE UPDATE (MANDATORY)</span>
                    @else
                        <span class="af-upd-badge af-upd-blue">OPTIONAL (WITH LATER BUTTON)</span>
                    @endif
                </div>
                <div class="af-upd-help">
                    {{ $forceUpdate ? 'Users cannot dismiss or skip until they update from Play Store.' : 'Users can tap "Later" once per session or update immediately.' }}
                </div>
            </div>

            <div class="af-upd-stat">
                <div class="af-upd-stat-title">Play Store Target Build</div>
                <div>
                    <span class="af-upd-badge af-upd-amber">v{{ $latestVersionName }} (Build {{ $latestVersionCode }})</span>
                </div>
                <div class="af-upd-help">
                    Package: <code>com.app.apnifactory</code>
                </div>
            </div>
        </div>

        <div class="af-upd-grid">
            <div class="af-upd-card">
                <h3 style="font-size:16px; font-weight:700; margin:0 0 4px;">Configure Play Store Update Popup</h3>
                <p class="af-upd-help" style="margin-bottom:16px;">
                    Control whether users on older Play Store versions see an update prompt, set the released Play Store version code, and customize the release message.
                </p>

                <div style="display:flex; flex-direction:column; gap:14px;">
                    <label class="af-upd-toggle-box">
                        <input type="checkbox" wire:model="updateEnabled" style="margin-top:3px; width:18px; height:18px; accent-color:#ea580c;">
                        <div>
                            <div style="font-weight:700; font-size:13.5px;">Show Update Application Popup</div>
                            <div class="af-upd-help">Turn ON after your new release goes live on Google Play Store. Turn OFF anytime to pause prompts for all users.</div>
                        </div>
                    </label>

                    <label class="af-upd-toggle-box">
                        <input type="checkbox" wire:model="forceUpdate" style="margin-top:3px; width:18px; height:18px; accent-color:#dc2626;">
                        <div>
                            <div style="font-weight:700; font-size:13.5px;">Force Update (Mandatory)</div>
                            <div class="af-upd-help">Hides the "Later" button and prevents dismissing until the user updates to build {{ $latestVersionCode }}+.</div>
                        </div>
                    </label>

                    <div class="af-upd-form-2">
                        <div>
                            <label class="af-upd-label">Latest Play Store Version Code</label>
                            <input type="number" min="1" wire:model="latestVersionCode" class="af-upd-input" placeholder="e.g. 2032">
                            <div class="af-upd-help">Must match Android <code>versionCode</code> (currently built at <code>2031</code> for <code>v14.0.11</code>). Set higher (e.g. <code>2032</code>) to prompt older installed builds.</div>
                        </div>
                        <div>
                            <label class="af-upd-label">Display Version Name</label>
                            <input type="text" wire:model="latestVersionName" class="af-upd-input" placeholder="e.g. 15.0.0">
                            <div class="af-upd-help">Shown cleanly to users inside the update badge.</div>
                        </div>
                    </div>

                    <div>
                        <label class="af-upd-label">Popup Headline</label>
                        <input type="text" wire:model="updateTitle" class="af-upd-input" placeholder="New Update Available!">
                    </div>

                    <div>
                        <label class="af-upd-label">Release Notes / Update Message</label>
                        <textarea rows="3" wire:model="updateMessage" class="af-upd-textarea" placeholder="Describe what's new in this update..."></textarea>
                    </div>

                    <div>
                        <label class="af-upd-label">Google Play Store App URL</label>
                        <input type="url" wire:model="playStoreUrl" class="af-upd-input" placeholder="https://play.google.com/store/apps/details?id=com.app.apnifactory">
                    </div>

                    <div style="padding-top:4px;">
                        <button type="button" wire:click="saveAppUpdateSettings" wire:loading.attr="disabled" class="af-upd-btn">
                            <span wire:loading.remove wire:target="saveAppUpdateSettings">Save App Update Settings</span>
                            <span wire:loading wire:target="saveAppUpdateSettings">Saving...</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="af-upd-card">
                <h3 style="font-size:15px; font-weight:700; margin:0 0 12px;">Live Mobile Popup Preview</h3>
                <div class="af-phone-mock">
                    <div class="af-dialog-mock">
                        <div class="af-dialog-hero">
                            <div class="af-dialog-icon">↑</div>
                            <span class="af-upd-badge af-upd-green" style="margin:0 auto 6px;">v{{ $latestVersionName }} Available</span>
                            <div style="font-size:15.5px; font-weight:800; color:#111827;">{{ $updateTitle ?: 'New Update Available!' }}</div>
                        </div>
                        <div style="padding:16px; text-align:center;">
                            <div style="display:inline-flex; align-items:center; gap:6px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:999px; padding:4px 10px; font-size:11px; font-weight:600; color:#334155; margin-bottom:10px;">
                                <span>Installed: v14.0.0</span>
                                <span style="color:#16a34a;">→</span>
                                <span style="color:#16a34a; font-weight:700;">Latest: v{{ $latestVersionName }}</span>
                            </div>
                            <p style="font-size:12px; color:#4b5563; line-height:1.5; margin:0 0 14px;">
                                {{ $updateMessage }}
                            </p>
                            <div style="background:#e11d48; color:#ffffff; font-weight:700; font-size:13px; padding:10px; border-radius:10px;">
                                Update on Play Store
                            </div>
                            @if(!$forceUpdate)
                                <div style="margin-top:9px; color:#6b7280; font-weight:600; font-size:12px;">
                                    Later
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-filament::page>
