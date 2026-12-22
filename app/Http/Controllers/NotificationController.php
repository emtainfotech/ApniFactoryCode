<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class NotificationController extends Controller
{
    public const NON_CUSTOMER_TYPES = [
        'seller',
        'admin',
        'agent',
        'claim_lodged',
        'approval_granted',
        'submission_confirmed',
        'resubmission_confirmed',
        'rejection_notified',
        'corrections_requested',
        'catalogue_approval',
        'seller_payout',
        'price_revision',
        'commission_update',
        'seller_order',
    ];

    public const CUSTOMER_BROADCAST_TYPES = [
        'broadcast',
        'promo',
        'brand_registered',
        'new_coupon',
        'custom',
        'offer',
        'announcement',
    ];

    protected function resolvePublicMediaUrl(?string $raw): ?string
    {
        $path = trim((string) ($raw ?? ''));
        if ($path === '' || in_array(strtolower($path), ['null', 'na', 'n/a'], true)) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        $normalized = ltrim($path, '/');
        if (str_starts_with($normalized, 'storage/')) {
            return url($normalized);
        }
        if (str_starts_with($normalized, 'public/')) {
            return url('storage/' . substr($normalized, 7));
        }
        if (str_starts_with($normalized, 'app/public/')) {
            return url('storage/' . substr($normalized, 11));
        }
        return url('storage/' . $normalized);
    }

    protected function resolveCustomerTargetUrl(?string $deepLink, ?string $screen, ?string $screenId): ?string
    {
        $raw = trim((string) ($deepLink ?? ''));
        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
            return $raw;
        }

        $cleanScreen = strtolower(trim((string) ($screen ?? '')));
        $cleanId = trim((string) ($screenId ?? ''));
        if ($cleanScreen === '' || $cleanScreen === 'none') {
            return null;
        }

        if (in_array($cleanScreen, ['web', 'url'], true) && str_starts_with($cleanId, 'http')) {
            return $cleanId;
        }

        $params = ['screen' => $cleanScreen];
        if ($cleanId !== '') {
            $params['screenid'] = $cleanId;
        }
        return url('/app?' . http_build_query($params));
    }

    protected function applySellerNotificationScope($query, int $userId)
    {
        return $query->where(function ($q) use ($userId) {
            $q->where(function ($s) use ($userId) {
                $s->where('user_id', $userId)
                  ->where(function ($t) {
                      $t->whereNull('type')
                        ->orWhereNotIn('type', ['admin', 'agent']);
                  });
            })->orWhere(function ($sub) use ($userId) {
                $sub->where('customer_id', $userId)
                    ->where('type', 'seller');
            });
        });
    }

    /**
     * Get live notifications data for the Seller Top Header Bell dropdown.
     */
    public function getSellerHeaderData()
    {
        if (!Auth::check()) {
            return response()->json(['count' => 0, 'notifications' => []]);
        }

        $authUser = Auth::user();
        $userId = ($authUser && method_exists($authUser, 'resolveSellerUserId'))
            ? $authUser->resolveSellerUserId()
            : (int) $authUser->id;
        session_write_close(); // Release session file lock immediately so other tabs don't stall!

        // Fetch unread count
        $unreadCount = $this->applySellerNotificationScope(DB::table('notifications'), $userId)
            ->where('msgread', 0)
            ->count();

        // Fetch latest 10 notifications
        $notifications = $this->applySellerNotificationScope(DB::table('notifications'), $userId)
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get();

        $formatted = $notifications->map(function ($item) {
            $created = !empty($item->created_at) ? Carbon::parse($item->created_at) : now();

            // Determine icon and color scheme based on title/msg
            $icon = 'bx bx-bell';
            $bgClass = 'bg-light-primary text-primary';
            $targetUrl = !empty($item->deep_link) && (str_starts_with($item->deep_link, 'http') || str_starts_with($item->deep_link, '/'))
                ? $item->deep_link
                : route('order.list');

            $titleLower = strtolower($item->title ?? '');
            $msgLower = strtolower($item->msg ?? '');

            if (str_contains($titleLower, 'order') || str_contains($msgLower, 'order')) {
                $icon = 'bx bx-cart-alt';
                $bgClass = 'bg-light-danger text-danger';

                // Extract order number if present
                preg_match('/#([A-Za-z0-9\-]+)/', ($item->title . ' ' . $item->msg), $matches);
                if (!empty($matches[1]) && empty($item->deep_link)) {
                    $targetUrl = route('order.detail', $matches[1]);
                }
            } elseif (str_contains($titleLower, 'brand')) {
                $icon = 'bx bx-badge-check';
                $bgClass = 'bg-light-success text-success';
                if (empty($item->deep_link)) {
                    $targetUrl = url('/seller/brand');
                }
            } elseif (str_contains($titleLower, 'product') || str_contains($titleLower, 'catalogue')) {
                $icon = 'bx bx-package';
                $bgClass = str_contains($titleLower, 'reject') || str_contains($titleLower, 'correction')
                    ? 'bg-light-warning text-warning'
                    : 'bg-light-success text-success';
                if (empty($item->deep_link)) {
                    $targetUrl = !empty($item->screenid)
                        ? url('/seller/product/edit/' . $item->screenid)
                        : url('/seller/product');
                }
            } elseif (str_contains($titleLower, 'expired') || str_contains($titleLower, 'reject')) {
                $icon = 'bx bx-error-circle';
                $bgClass = 'bg-light-warning text-warning';
            } elseif (str_contains($titleLower, 'price') || str_contains($titleLower, 'paint')) {
                $icon = 'bx bx-paint';
                $bgClass = 'bg-light-info text-info';
                if (empty($item->deep_link)) {
                    $targetUrl = route('seller.paint-pricing.index');
                }
            } elseif (str_contains($titleLower, 'success') || str_contains($titleLower, 'complete') || str_contains($titleLower, 'accept') || str_contains($titleLower, 'approved')) {
                $icon = 'bx bx-check-shield';
                $bgClass = 'bg-light-success text-success';
            }

            return [
                'id'         => $item->id,
                'title'      => $item->title ?? 'Notification',
                'msg'        => $item->msg ?? ($item->body ?? ''),
                'msgread'    => (int) $item->msgread,
                'time_ago'   => $created->diffForHumans(),
                'icon'       => $icon,
                'bg_class'   => $bgClass,
                'target_url' => $targetUrl,
            ];
        });

        return response()->json([
            'count'         => $unreadCount,
            'notifications' => $formatted,
        ]);
    }

    /**
     * View all notifications full-page for Seller.
     */
    public function indexSeller(Request $request)
    {
        $authUser = Auth::user();
        $userId = ($authUser && method_exists($authUser, 'resolveSellerUserId'))
            ? $authUser->resolveSellerUserId()
            : (int) $authUser->id;

        $query = $this->applySellerNotificationScope(DB::table('notifications'), $userId);

        // Filter by unread
        if ($request->get('filter') === 'unread') {
            $query->where('msgread', 0);
        }

        // Search query
        if ($request->filled('q')) {
            $search = $request->get('q');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('msg', 'like', "%{$search}%");
            });
        }

        $notifications = $query->orderBy('id', 'desc')->paginate(15);
        $unreadCount = $this->applySellerNotificationScope(DB::table('notifications'), $userId)
            ->where('msgread', 0)
            ->count();

        return view('seller.notifications', compact('notifications', 'unreadCount'));
    }

    /**
     * Mark a specific notification as read for Seller.
     */
    public function markSellerAsRead($id)
    {
        $authUser = Auth::user();
        $userId = ($authUser && method_exists($authUser, 'resolveSellerUserId'))
            ? $authUser->resolveSellerUserId()
            : (int) $authUser->id;

        $this->applySellerNotificationScope(DB::table('notifications')->where('id', $id), $userId)
            ->update(['msgread' => 1, 'updated_at' => now()]);

        return response()->json(['status' => true, 'message' => 'Notification marked as read']);
    }

    /**
     * Mark all notifications as read for Seller.
     */
    public function markAllSellerAsRead()
    {
        $authUser = Auth::user();
        $userId = ($authUser && method_exists($authUser, 'resolveSellerUserId'))
            ? $authUser->resolveSellerUserId()
            : (int) $authUser->id;

        $this->applySellerNotificationScope(DB::table('notifications'), $userId)
            ->update(['msgread' => 1, 'updated_at' => now()]);

        return response()->json(['status' => true, 'message' => 'All notifications marked as read']);
    }

    /**
     * API for Customer mobile app & iOS web app to fetch notification feed.
     * Strictly isolated from Seller, Admin, and Field Agent notifications.
     */
    public function customerNotificationList(Request $request)
    {
        $customerId = $request->get('customer_id') ?? $request->get('userid');

        if (!$customerId) {
            return response()->json([
                'status' => false,
                'code'   => 400,
                'msg'    => 'customer_id or userid parameter is required',
                'data'   => []
            ], 400);
        }

        $customerIdInt = (int) $customerId;

        $notifications = DB::table('notifications')
            // Strictly exclude notifications targeted to Seller / Admin / Agent users
            ->where(function ($u) {
                $u->whereNull('user_id')
                  ->orWhere('user_id', '<=', 0);
            })
            // Strictly exclude seller/admin/internal notification types
            ->where(function ($sub) {
                $sub->whereNull('type')
                    ->orWhereNotIn('type', self::NON_CUSTOMER_TYPES);
            })
            // Match ONLY personal notifications for this customer OR explicit customer broadcasts
            ->where(function ($q) use ($customerIdInt) {
                $q->where('customer_id', $customerIdInt)
                  ->orWhere(function ($b) {
                      $b->where(function ($nullOrZero) {
                          $nullOrZero->whereNull('customer_id')
                                     ->orWhere('customer_id', '<=', 0);
                      })->whereIn('type', self::CUSTOMER_BROADCAST_TYPES);
                  });
            })
            ->orderBy('id', 'desc')
            ->limit(50)
            ->get();

        $unreadCount = $notifications->where('msgread', 0)->count();

        $formatted = $notifications->map(function ($item) {
            $created = !empty($item->created_at) ? Carbon::parse($item->created_at) : now();
            $img = $this->resolvePublicMediaUrl($item->image ?? null);
            $bodyText = trim((string) ($item->msg ?? '')) !== ''
                ? (string) $item->msg
                : (string) ($item->body ?? '');
            $targetUrl = $this->resolveCustomerTargetUrl(
                $item->deep_link ?? null,
                $item->screen ?? null,
                $item->screenid ?? null
            );

            return [
                'id'          => $item->id,
                'customer_id' => $item->customer_id,
                'title'       => $item->title ?? 'Order Update',
                'body'        => $bodyText,
                'msg'         => $bodyText,
                'type'        => $item->type ?? 'system',
                'image'       => $img,
                'deep_link'   => $targetUrl ?: ($item->deep_link ?: null),
                'target_url'  => $targetUrl,
                'screen'      => $item->screen,
                'screenid'    => $item->screenid,
                'msgread'     => (int) $item->msgread,
                'created_at'  => $created->format('Y-m-d H:i:s'),
                'time_ago'    => $created->diffForHumans(),
            ];
        });

        return response()->json([
            'status'       => true,
            'code'         => 100,
            'msg'          => 'Notifications retrieved successfully',
            'unread_count' => $unreadCount,
            'data'         => $formatted,
        ]);
    }

    /**
     * API for Customer mobile app to mark notification(s) as read.
     */
    public function customerMarkAsRead(Request $request)
    {
        $id = $request->get('id') ?? $request->get('notification_id');
        $customerId = $request->get('customer_id') ?? $request->get('userid');
        $all = $request->get('all') ?? false;

        if ($all && $customerId) {
            $customerIdInt = (int) $customerId;
            DB::table('notifications')
                ->where('customer_id', $customerIdInt)
                ->where(function ($u) {
                    $u->whereNull('user_id')->orWhere('user_id', '<=', 0);
                })
                ->where(function ($sub) {
                    $sub->whereNull('type')->orWhereNotIn('type', self::NON_CUSTOMER_TYPES);
                })
                ->update(['msgread' => 1, 'updated_at' => now()]);

            return response()->json(['status' => true, 'code' => 100, 'msg' => 'All notifications marked as read']);
        }

        if ($id) {
            $query = DB::table('notifications')
                ->where('id', $id)
                ->where(function ($u) {
                    $u->whereNull('user_id')->orWhere('user_id', '<=', 0);
                })
                ->where(function ($sub) {
                    $sub->whereNull('type')->orWhereNotIn('type', self::NON_CUSTOMER_TYPES);
                });

            if ($customerId) {
                $customerIdInt = (int) $customerId;
                $query->where(function ($q) use ($customerIdInt) {
                    $q->where('customer_id', $customerIdInt)
                      ->orWhereNull('customer_id');
                });
            }

            $query->update(['msgread' => 1, 'updated_at' => now()]);

            return response()->json(['status' => true, 'code' => 100, 'msg' => 'Notification marked as read']);
        }

        return response()->json(['status' => false, 'code' => 400, 'msg' => 'id or all=true parameter is required'], 400);
    }
}
