<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class MobileWebAppController extends Controller
{
    /**
     * Serve the iOS / Mobile Flutter Web Application at /app.
     */
    public function index()
    {
        $flutterIndex = public_path('ios-app/index.html');
        if (file_exists($flutterIndex)) {
            return response()->file($flutterIndex, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
            ]);
        }

        return view('mobile-app.index');
    }

    /**
     * Serve Web App Manifest for iOS / Android home-screen installation.
     */
    public function manifest()
    {
        return response()->json([
            'name' => 'Apni Factory',
            'short_name' => 'Apni Factory',
            'description' => "India's Factory-Direct Paint & Hardware B2B Marketplace",
            'start_url' => '/app',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#FFFFFF',
            'theme_color' => '#C81E1E',
            'icons' => [
                [
                    'src' => asset('ios-app/icons/Icon-192.png'),
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => asset('ios-app/icons/Icon-512.png'),
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => asset('ios-app/icons/Icon-maskable-192.png'),
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
                [
                    'src' => asset('ios-app/icons/Icon-maskable-512.png'),
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
            ],
        ])->header('Content-Type', 'application/manifest+json');
    }

    /**
     * Serve lightweight Service Worker that caches shell assets without touching APIs or PayU callbacks.
     */
    public function serviceWorker()
    {
        $v = 'af-ios-pwa-v1';
        $appUrl = url('/app');
        $cssUrl = asset('mobile-app/app.css');
        $apiUrl = asset('mobile-app/api.js');
        $viewsUrl = asset('mobile-app/views.js');

        $js = <<<JS
const CACHE_NAME = '{$v}';
const SHELL_ASSETS = ['{$appUrl}', '{$cssUrl}', '{$apiUrl}', '{$viewsUrl}'];

self.addEventListener('install', (event) => {
  self.skipWaiting();
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(SHELL_ASSETS)).catch(() => {})
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
    )
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.pathname.startsWith('/api/') || url.pathname.startsWith('/app/payu')) return;
  if (url.origin !== self.location.origin) return;

  if (url.pathname.startsWith('/mobile-app/')) {
    event.respondWith(
      fetch(req)
        .then((res) => {
          const copy = res.clone();
          caches.open(CACHE_NAME).then((c) => c.put(req, copy)).catch(() => {});
          return res;
        })
        .catch(() => caches.match(req))
    );
  }
});
JS;

        return response($js, 200, [
            'Content-Type' => 'application/javascript',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Resolve a safe return target URL (defaults to /app, supports trusted *.apnifactory.co.in & localhost).
     */
    private function resolveReturnTarget(Request $request): string
    {
        $raw = trim((string) ($request->query('return_to') ?? $request->input('return_to') ?? ''));
        if ($raw !== '' && (
            preg_match('#^https?://([a-z0-9-]+\.)?apnifactory\.co\.in(/|$)#i', $raw) ||
            preg_match('#^http://(localhost|127\.0\.0\.1)(:\d+)?(/|$)#i', $raw)
        )) {
            return rtrim($raw, '/');
        }
        return url('/app');
    }

    /**
     * Handle PayU Hosted Web Checkout success callback & redirect cleanly back to the iOS Web App.
     */
    public function payuSuccess(Request $request)
    {
        $orderNo = (string) ($request->input('txnid') ?? '');
        $target = $this->resolveReturnTarget($request);
        $sep = str_contains($target, '?') ? '&' : '?';
        try {
            $resp = app(OrderController::class)->transectionsucess_app($request);
            $data = method_exists($resp, 'getData') ? $resp->getData(true) : [];
            if (!empty($data['status'])) {
                $finalOrder = (string) ($data['orderno'] ?? $orderNo);
                return redirect()->to($target . $sep . 'pay_status=success&orderno=' . urlencode($finalOrder));
            }
            $msg = (string) ($data['message'] ?? 'Payment verification could not be confirmed.');
            return redirect()->to($target . $sep . 'pay_status=failed&orderno=' . urlencode($orderNo) . '&msg=' . urlencode($msg));
        } catch (\Throwable $e) {
            return redirect()->to($target . $sep . 'pay_status=failed&orderno=' . urlencode($orderNo) . '&msg=' . urlencode('Unable to confirm payment right now.'));
        }
    }

    /**
     * Handle PayU Hosted Web Checkout failure/cancel callback & redirect cleanly back to the iOS Web App.
     */
    public function payuFailure(Request $request)
    {
        $orderNo = (string) ($request->input('txnid') ?? '');
        $target = $this->resolveReturnTarget($request);
        $sep = str_contains($target, '?') ? '&' : '?';
        $msg = (string) ($request->input('error_Message') ?? $request->input('errorMsg') ?? 'Payment failed or cancelled.');
        try {
            $resp = app(OrderController::class)->transectionfailed_app($request);
            $data = method_exists($resp, 'getData') ? $resp->getData(true) : [];
            if (!empty($data['message'])) {
                $msg = (string) $data['message'];
            }
        } catch (\Throwable $e) {
        }

        return redirect()->to($target . $sep . 'pay_status=failed&orderno=' . urlencode($orderNo) . '&msg=' . urlencode($msg));
    }
}
