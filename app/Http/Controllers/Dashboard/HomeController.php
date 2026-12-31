<?php
namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class HomeController extends Controller
{
  private const CACHE_TTL = 86400; // 1 hari

  private const ALL_STATUSES = ['new', 'processing', 'shipped', 'delivered', 'canceled'];

  private const MONTH_LABELS = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
    5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Aug',
    9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec',
  ];

  /**
   * Load monthly revenue data (excludes canceled orders).
   */
  public function revenue_chart(Request $request): JsonResponse
  {
    /** @var User $user */
    $user     = Auth::user();
    $is_admin = $user->hasRole('admin');

    if ($is_admin) {
      $scope = [
        'is_admin'  => true,
        'store_ids' => [],
        'key'       => 'global',
        'label'     => 'All Stores',
        'has_store' => true,
      ];
    } else {
      $store_ids = $user->hasRole('staff')
        ? $user->staffs()->where('is_active', true)->pluck('store_id')->filter()->unique()->values()->all()
        : $user->owners()->pluck('store_id')->filter()->unique()->values()->all();

      sort($store_ids);
      $has_store = ! empty($store_ids);

      if (! $has_store) {
        $label = 'No Assigned Store';
      } elseif (count($store_ids) === 1) {
        $label = Store::where('id_store', $store_ids[0])->value('name') ?? 'My Store';
      } else {
        $label = count($store_ids) . ' Stores';
      }

      $scope = [
        'is_admin'  => false,
        'store_ids' => $store_ids,
        'key'       => 'stores_' . md5(implode(',', $store_ids)),
        'label'     => $label,
        'has_store' => $has_store,
      ];
    }

    $force_refresh = $request->boolean('refresh');
    if ($force_refresh) {
      Cache::forget('dashboard.monthly_report.available_years');
    }

    $years = Cache::remember('dashboard.monthly_report.available_years', self::CACHE_TTL, function () {
      $current_year = (int) date('Y');
      $min_year     = $current_year;
      $max_year     = $current_year;

      foreach (self::ALL_STATUSES as $status) {
        $first = DB::table('checkouts')
          ->whereNull('deleted_at')
          ->where('status', $status)
          ->orderBy('created_at', 'asc')
          ->value('created_at');

        $last = DB::table('checkouts')
          ->whereNull('deleted_at')
          ->where('status', $status)
          ->orderBy('created_at', 'desc')
          ->value('created_at');

        if ($first) {
          $min_year = min($min_year, (int) date('Y', strtotime($first)));
        }
        if ($last) {
          $max_year = max($max_year, (int) date('Y', strtotime($last)));
        }
      }

      return range($max_year, $min_year);
    });

    $requested_year = (int) $request->input('year', 0);
    $year           = in_array($requested_year, $years, true) ? $requested_year : $years[0];
    $range_date     = [
      Carbon::create($year, 1, 1)->startOfDay(),
      Carbon::create($year, 12, 31)->endOfDay(),
    ];
    $cache_key = "dashboard.chart.revenue.{$scope['key']}.{$year}";

    if ($force_refresh) {
      Cache::forget($cache_key);
    }

    $data = Cache::remember($cache_key, self::CACHE_TTL, function () use ($scope, $range_date, $year) {
      $monthly_revenue      = array_fill(1, 12, 0.0);
      $monthly_valid_orders = array_fill(1, 12, 0);

      if ($scope['has_store']) {
        if ($scope['is_admin']) {
          $rows = DB::table('checkouts')
            ->select(
              DB::raw('MONTH(created_at) as month_number'),
              DB::raw('COUNT(*) as valid_orders'),
              DB::raw('SUM(total_price) as revenue')
            )
            ->whereBetween('created_at', $range_date)
            ->where('status', '!=', 'canceled')
            ->whereNull('deleted_at')
            ->groupBy(DB::raw('MONTH(created_at)'))
            ->get();
        } else {
          $rows = DB::table('checkout_items as ci')
            ->join('checkouts as c', 'c.id_checkout', '=', 'ci.checkout_id')
            ->select(
              DB::raw('MONTH(c.created_at) as month_number'),
              DB::raw('COUNT(DISTINCT ci.checkout_id) as valid_orders'),
              DB::raw('SUM(ci.subtotal) as revenue')
            )
            ->whereBetween('c.created_at', $range_date)
            ->where('c.status', '!=', 'canceled')
            ->whereIn('ci.store_id', $scope['store_ids'])
            ->whereNull('c.deleted_at')
            ->whereNull('ci.deleted_at')
            ->groupBy(DB::raw('MONTH(c.created_at)'))
            ->get();
        }

        foreach ($rows as $row) {
          $month                        = (int) $row->month_number;
          $monthly_revenue[$month]      = round((float) $row->revenue, 2);
          $monthly_valid_orders[$month] = (int) $row->valid_orders;
        }
      }

      $peak_month_revenue  = 0.0;
      $peak_month_label    = null;
      $latest_active_month = null;

      foreach ($monthly_revenue as $month => $revenue) {
        if ($revenue > $peak_month_revenue) {
          $peak_month_revenue = $revenue;
          $peak_month_label   = self::MONTH_LABELS[$month];
        }
        if ($monthly_valid_orders[$month] > 0) {
          $latest_active_month = $month;
        }
      }

      $latest_month_growth = null;
      $latest_month_label  = null;
      $prev_month_label    = null;

      if ($latest_active_month !== null && $latest_active_month > 1) {
        $prev_revenue = $monthly_revenue[$latest_active_month - 1];
        if ($prev_revenue > 0) {
          $latest_month_growth = round((($monthly_revenue[$latest_active_month] - $prev_revenue) / $prev_revenue) * 100, 1);
          $latest_month_label  = self::MONTH_LABELS[$latest_active_month];
          $prev_month_label    = self::MONTH_LABELS[$latest_active_month - 1];
        }
      }

      return [
        'selectedYear'       => $year,
        'totalRevenue'       => round(array_sum($monthly_revenue), 2),
        'validOrders'        => array_sum($monthly_valid_orders),
        'monthlyRevenue'     => $monthly_revenue,
        'monthlyValidOrders' => $monthly_valid_orders,
        'peakMonthLabel'     => $peak_month_label,
        'peakMonthRevenue'   => round($peak_month_revenue, 2),
        'latestMonthGrowth'  => $latest_month_growth,
        'latestMonthLabel'   => $latest_month_label,
        'previousMonthLabel' => $prev_month_label,
        'generatedAt'        => now()->format('M d, Y H:i'),
      ];
    });

    return response()->json(array_merge($data, [
      'availableYears' => $years,
    ]));
  }

  /**
   * Load monthly order counts and status breakdown.
   */
  public function order_chart(Request $request): JsonResponse
  {
    /** @var User $user */
    $user     = Auth::user();
    $is_admin = $user->hasRole('admin');

    if ($is_admin) {
      $scope = [
        'is_admin'  => true,
        'store_ids' => [],
        'key'       => 'global',
        'label'     => 'All Stores',
        'has_store' => true,
      ];
    } else {
      $store_ids = $user->hasRole('staff')
        ? $user->staffs()->where('is_active', true)->pluck('store_id')->filter()->unique()->values()->all()
        : $user->owners()->pluck('store_id')->filter()->unique()->values()->all();

      sort($store_ids);
      $has_store = ! empty($store_ids);

      if (! $has_store) {
        $label = 'No Assigned Store';
      } elseif (count($store_ids) === 1) {
        $label = Store::where('id_store', $store_ids[0])->value('name') ?? 'My Store';
      } else {
        $label = count($store_ids) . ' Stores';
      }

      $scope = [
        'is_admin'  => false,
        'store_ids' => $store_ids,
        'key'       => 'stores_' . md5(implode(',', $store_ids)),
        'label'     => $label,
        'has_store' => $has_store,
      ];
    }

    $force_refresh = $request->boolean('refresh');
    $years         = Cache::remember('dashboard.monthly_report.available_years', self::CACHE_TTL, function () {
      $current_year = (int) date('Y');
      $min_year     = $current_year;
      $max_year     = $current_year;

      foreach (self::ALL_STATUSES as $status) {
        $first = DB::table('checkouts')
          ->whereNull('deleted_at')
          ->where('status', $status)
          ->orderBy('created_at', 'asc')
          ->value('created_at');

        $last = DB::table('checkouts')
          ->whereNull('deleted_at')
          ->where('status', $status)
          ->orderBy('created_at', 'desc')
          ->value('created_at');

        if ($first) {
          $min_year = min($min_year, (int) date('Y', strtotime($first)));
        }
        if ($last) {
          $max_year = max($max_year, (int) date('Y', strtotime($last)));
        }
      }

      return range($max_year, $min_year);
    });

    $requested_year = (int) $request->input('year', 0);
    $year           = in_array($requested_year, $years, true) ? $requested_year : $years[0];
    $range_date     = [
      Carbon::create($year, 1, 1)->startOfDay(),
      Carbon::create($year, 12, 31)->endOfDay(),
    ];
    $cache_key = "dashboard.chart.orders.{$scope['key']}.{$year}";

    if ($force_refresh) {
      Cache::forget($cache_key);
    }

    $data = Cache::remember($cache_key, self::CACHE_TTL, function () use ($scope, $range_date, $year) {
      $status_meta = [
        'delivered'  => ['label' => 'Delivered', 'color' => '#059669'],
        'shipped'    => ['label' => 'Shipped', 'color' => '#2563eb'],
        'processing' => ['label' => 'Processing', 'color' => '#d97706'],
        'new'        => ['label' => 'New', 'color' => '#6b7280'],
        'canceled'   => ['label' => 'Canceled', 'color' => '#e11d48'],
      ];

      $monthly_orders    = array_fill(1, 12, 0);
      $monthly_delivered = array_fill(1, 12, 0);
      $monthly_canceled  = array_fill(1, 12, 0);
      $status_counts     = array_fill_keys(array_keys($status_meta), 0);

      if ($scope['has_store']) {
        if ($scope['is_admin']) {
          $rows = DB::table('checkouts')
            ->select(
              DB::raw('MONTH(created_at) as month_number'),
              'status',
              DB::raw('COUNT(*) as total_orders')
            )
            ->whereBetween('created_at', $range_date)
            ->whereIn('status', self::ALL_STATUSES)
            ->whereNull('deleted_at')
            ->groupBy(DB::raw('MONTH(created_at)'), 'status')
            ->get();
        } else {
          $rows = DB::table('checkout_items as ci')
            ->join('checkouts as c', 'c.id_checkout', '=', 'ci.checkout_id')
            ->select(
              DB::raw('MONTH(c.created_at) as month_number'),
              'c.status',
              DB::raw('COUNT(DISTINCT ci.checkout_id) as total_orders')
            )
            ->whereBetween('c.created_at', $range_date)
            ->whereIn('c.status', self::ALL_STATUSES)
            ->whereIn('ci.store_id', $scope['store_ids'])
            ->whereNull('c.deleted_at')
            ->whereNull('ci.deleted_at')
            ->groupBy(DB::raw('MONTH(c.created_at)'), 'c.status')
            ->get();
        }

        foreach ($rows as $row) {
          $month                  = (int) $row->month_number;
          $count                  = (int) $row->total_orders;
          $status                 = (string) $row->status;
          $monthly_orders[$month] += $count;

          if (isset($status_counts[$status])) {
            $status_counts[$status] += $count;
          }
          if ($status === 'delivered') {
            $monthly_delivered[$month] += $count;
          } elseif ($status === 'canceled') {
            $monthly_canceled[$month] += $count;
          }
        }
      }

      $total_orders     = array_sum($monthly_orders);
      $total_canceled   = array_sum($monthly_canceled);
      $status_breakdown = [];

      foreach ($status_meta as $key => $meta) {
        $count              = $status_counts[$key];
        $status_breakdown[] = [
          'key'        => $key,
          'label'      => $meta['label'],
          'color'      => $meta['color'],
          'count'      => $count,
          'percentage' => $total_orders > 0 ? round(($count / $total_orders) * 100, 1) : 0.0,
        ];
      }

      usort($status_breakdown, fn ($a, $b) => $b['count'] <=> $a['count']);

      return [
        'selectedYear'     => $year,
        'totalOrders'      => $total_orders,
        'validOrders'      => $total_orders - $total_canceled,
        'deliveredOrders'  => array_sum($monthly_delivered),
        'canceledOrders'   => $total_canceled,
        'monthlyOrders'    => $monthly_orders,
        'monthlyDelivered' => $monthly_delivered,
        'monthlyCanceled'  => $monthly_canceled,
        'statusBreakdown'  => $status_breakdown,
        'generatedAt'      => now()->format('M d, Y H:i'),
      ];
    });

    return response()->json($data);
  }

  /**
   * Load payment method breakdown for the selected year.
   */
  public function payment_chart(Request $request): JsonResponse
  {
    /** @var User $user */
    $user     = Auth::user();
    $is_admin = $user->hasRole('admin');

    if ($is_admin) {
      $scope = [
        'is_admin'  => true,
        'store_ids' => [],
        'key'       => 'global',
        'label'     => 'All Stores',
        'has_store' => true,
      ];
    } else {
      $store_ids = $user->hasRole('staff')
        ? $user->staffs()->where('is_active', true)->pluck('store_id')->filter()->unique()->values()->all()
        : $user->owners()->pluck('store_id')->filter()->unique()->values()->all();

      sort($store_ids);
      $has_store = ! empty($store_ids);

      if (! $has_store) {
        $label = 'No Assigned Store';
      } elseif (count($store_ids) === 1) {
        $label = Store::where('id_store', $store_ids[0])->value('name') ?? 'My Store';
      } else {
        $label = count($store_ids) . ' Stores';
      }

      $scope = [
        'is_admin'  => false,
        'store_ids' => $store_ids,
        'key'       => 'stores_' . md5(implode(',', $store_ids)),
        'label'     => $label,
        'has_store' => $has_store,
      ];
    }

    $force_refresh = $request->boolean('refresh');
    $years         = Cache::remember('dashboard.monthly_report.available_years', self::CACHE_TTL, function () {
      $current_year = (int) date('Y');
      $min_year     = $current_year;
      $max_year     = $current_year;

      foreach (self::ALL_STATUSES as $status) {
        $first = DB::table('checkouts')
          ->whereNull('deleted_at')
          ->where('status', $status)
          ->orderBy('created_at', 'asc')
          ->value('created_at');

        $last = DB::table('checkouts')
          ->whereNull('deleted_at')
          ->where('status', $status)
          ->orderBy('created_at', 'desc')
          ->value('created_at');

        if ($first) {
          $min_year = min($min_year, (int) date('Y', strtotime($first)));
        }
        if ($last) {
          $max_year = max($max_year, (int) date('Y', strtotime($last)));
        }
      }

      return range($max_year, $min_year);
    });

    $requested_year = (int) $request->input('year', 0);
    $year           = in_array($requested_year, $years, true) ? $requested_year : $years[0];
    $range_date     = [
      Carbon::create($year, 1, 1)->startOfDay(),
      Carbon::create($year, 12, 31)->endOfDay(),
    ];
    $cache_key = "dashboard.chart.payments.{$scope['key']}.{$year}";

    if ($force_refresh) {
      Cache::forget($cache_key);
    }

    $data = Cache::remember($cache_key, self::CACHE_TTL, function () use ($scope, $range_date, $year) {
      $payment_meta = [
        'ewallet'       => ['label' => 'E-Wallet', 'color' => '#111827'],
        'bank_transfer' => ['label' => 'Bank Transfer', 'color' => '#4b5563'],
        'card'          => ['label' => 'Card', 'color' => '#9ca3af'],
      ];

      $payment_totals = [];
      foreach ($payment_meta as $key => $meta) {
        $payment_totals[$key] = [
          'key'        => $key,
          'label'      => $meta['label'],
          'color'      => $meta['color'],
          'count'      => 0,
          'revenue'    => 0.0,
          'percentage' => 0.0,
        ];
      }

      if ($scope['has_store']) {
        if ($scope['is_admin']) {
          $rows = DB::table('checkouts')
            ->select(
              'payment_method',
              DB::raw('COUNT(*) as total_orders'),
              DB::raw("COALESCE(SUM(CASE WHEN status != 'canceled' THEN total_price ELSE 0 END), 0) as revenue")
            )
            ->whereBetween('created_at', $range_date)
            ->whereIn('status', self::ALL_STATUSES)
            ->whereNull('deleted_at')
            ->groupBy('payment_method')
            ->get();
        } else {
          $rows = DB::table('checkout_items as ci')
            ->join('checkouts as c', 'c.id_checkout', '=', 'ci.checkout_id')
            ->select(
              'c.payment_method',
              DB::raw('COUNT(DISTINCT ci.checkout_id) as total_orders'),
              DB::raw("COALESCE(SUM(CASE WHEN c.status != 'canceled' THEN ci.subtotal ELSE 0 END), 0) as revenue")
            )
            ->whereBetween('c.created_at', $range_date)
            ->whereIn('c.status', self::ALL_STATUSES)
            ->whereIn('ci.store_id', $scope['store_ids'])
            ->whereNull('c.deleted_at')
            ->whereNull('ci.deleted_at')
            ->groupBy('c.payment_method')
            ->get();
        }

        foreach ($rows as $row) {
          $method = (string) $row->payment_method;
          if (! isset($payment_totals[$method])) {
            $payment_totals[$method] = [
              'key'        => $method,
              'label'      => ucwords(str_replace('_', ' ', $method)),
              'color'      => '#6b7280',
              'count'      => 0,
              'revenue'    => 0.0,
              'percentage' => 0.0,
            ];
          }

          $payment_totals[$method]['count']   = (int) $row->total_orders;
          $payment_totals[$method]['revenue'] = round((float) $row->revenue, 2);
        }
      }

      $payment_breakdown = array_values($payment_totals);
      $total_orders      = array_sum(array_column($payment_breakdown, 'count'));

      foreach ($payment_breakdown as &$entry) {
        $entry['percentage'] = $total_orders > 0
          ? round(($entry['count'] / $total_orders) * 100, 1)
          : 0.0;
      }
      unset($entry);

      usort($payment_breakdown, fn ($a, $b) => $b['count'] <=> $a['count']);

      return [
        'selectedYear'     => $year,
        'totalOrders'      => $total_orders,
        'paymentBreakdown' => $payment_breakdown,
        'generatedAt'      => now()->format('M d, Y H:i'),
      ];
    });

    return response()->json($data);
  }

  /**
   * Load monthly items sold (excludes canceled orders).
   */
  public function item_sold_chart(Request $request): JsonResponse
  {
    /** @var User $user */
    $user     = Auth::user();
    $is_admin = $user->hasRole('admin');

    if ($is_admin) {
      $scope = [
        'is_admin'  => true,
        'store_ids' => [],
        'key'       => 'global',
        'label'     => 'All Stores',
        'has_store' => true,
      ];
    } else {
      $store_ids = $user->hasRole('staff')
        ? $user->staffs()->where('is_active', true)->pluck('store_id')->filter()->unique()->values()->all()
        : $user->owners()->pluck('store_id')->filter()->unique()->values()->all();

      sort($store_ids);
      $has_store = ! empty($store_ids);

      if (! $has_store) {
        $label = 'No Assigned Store';
      } elseif (count($store_ids) === 1) {
        $label = Store::where('id_store', $store_ids[0])->value('name') ?? 'My Store';
      } else {
        $label = count($store_ids) . ' Stores';
      }

      $scope = [
        'is_admin'  => false,
        'store_ids' => $store_ids,
        'key'       => 'stores_' . md5(implode(',', $store_ids)),
        'label'     => $label,
        'has_store' => $has_store,
      ];
    }

    $force_refresh = $request->boolean('refresh');
    $years         = Cache::remember('dashboard.monthly_report.available_years', self::CACHE_TTL, function () {
      $current_year = (int) date('Y');
      $min_year     = $current_year;
      $max_year     = $current_year;

      foreach (self::ALL_STATUSES as $status) {
        $first = DB::table('checkouts')
          ->whereNull('deleted_at')
          ->where('status', $status)
          ->orderBy('created_at', 'asc')
          ->value('created_at');

        $last = DB::table('checkouts')
          ->whereNull('deleted_at')
          ->where('status', $status)
          ->orderBy('created_at', 'desc')
          ->value('created_at');

        if ($first) {
          $min_year = min($min_year, (int) date('Y', strtotime($first)));
        }
        if ($last) {
          $max_year = max($max_year, (int) date('Y', strtotime($last)));
        }
      }

      return range($max_year, $min_year);
    });

    $requested_year = (int) $request->input('year', 0);
    $year           = in_array($requested_year, $years, true) ? $requested_year : $years[0];
    $range_date     = [
      Carbon::create($year, 1, 1)->startOfDay(),
      Carbon::create($year, 12, 31)->endOfDay(),
    ];
    $cache_key = "dashboard.chart.items_sold.{$scope['key']}.{$year}";

    if ($force_refresh) {
      Cache::forget($cache_key);
    }

    $data = Cache::remember($cache_key, self::CACHE_TTL, function () use ($scope, $range_date, $year) {
      $monthly_items_sold = array_fill(1, 12, 0);

      if ($scope['has_store']) {
        $query = DB::table('checkout_items as ci')
          ->join('checkouts as c', 'c.id_checkout', '=', 'ci.checkout_id')
          ->select(
            DB::raw('MONTH(c.created_at) as month_number'),
            DB::raw('SUM(ci.qty) as items_sold')
          )
          ->whereBetween('c.created_at', $range_date)
          ->where('c.status', '!=', 'canceled')
          ->whereNull('c.deleted_at')
          ->whereNull('ci.deleted_at');

        if (! $scope['is_admin']) {
          $query->whereIn('ci.store_id', $scope['store_ids']);
        }

        $rows = $query->groupBy(DB::raw('MONTH(c.created_at)'))->get();

        foreach ($rows as $row) {
          $monthly_items_sold[(int) $row->month_number] = (int) $row->items_sold;
        }
      }

      return [
        'selectedYear'     => $year,
        'totalItemsSold'   => array_sum($monthly_items_sold),
        'monthlyItemsSold' => $monthly_items_sold,
        'generatedAt'      => now()->format('M d, Y H:i'),
      ];
    });

    return response()->json($data);
  }

  /**
   * Display the dashboard shell; charts load asynchronously after mount.
   */
  public function index(Request $request)
  {
    /** @var User $user */
    $user     = Auth::user();
    $is_admin = $user->hasRole('admin');

    if ($is_admin) {
      $scope = [
        'is_admin'  => true,
        'store_ids' => [],
        'key'       => 'global',
        'label'     => 'All Stores',
        'has_store' => true,
      ];
    } else {
      $store_ids = $user->hasRole('staff')
        ? $user->staffs()->where('is_active', true)->pluck('store_id')->filter()->unique()->values()->all()
        : $user->owners()->pluck('store_id')->filter()->unique()->values()->all();

      sort($store_ids);
      $has_store = ! empty($store_ids);

      if (! $has_store) {
        $label = 'No Assigned Store';
      } elseif (count($store_ids) === 1) {
        $label = Store::where('id_store', $store_ids[0])->value('name') ?? 'My Store';
      } else {
        $label = count($store_ids) . ' Stores';
      }

      $scope = [
        'is_admin'  => false,
        'store_ids' => $store_ids,
        'key'       => 'stores_' . md5(implode(',', $store_ids)),
        'label'     => $label,
        'has_store' => $has_store,
      ];
    }

    $available_years = Cache::remember('dashboard.monthly_report.available_years', self::CACHE_TTL, function () {
      $current_year = (int) date('Y');
      $min_year     = $current_year;
      $max_year     = $current_year;

      foreach (self::ALL_STATUSES as $status) {
        $first = DB::table('checkouts')
          ->whereNull('deleted_at')
          ->where('status', $status)
          ->orderBy('created_at', 'asc')
          ->value('created_at');

        $last = DB::table('checkouts')
          ->whereNull('deleted_at')
          ->where('status', $status)
          ->orderBy('created_at', 'desc')
          ->value('created_at');

        if ($first) {
          $min_year = min($min_year, (int) date('Y', strtotime($first)));
        }
        if ($last) {
          $max_year = max($max_year, (int) date('Y', strtotime($last)));
        }
      }

      return range($max_year, $min_year);
    });

    $requested_year = (int) $request->input('year', 0);
    $selected_year  = in_array($requested_year, $available_years, true) ? $requested_year : $available_years[0];

    return Inertia::render('Dashboard/index', [
      'selectedYear'     => $selected_year,
      'availableYears'   => $available_years,
      'scopeLabel'       => $scope['label'],
      'hasAssignedStore' => $scope['has_store'],
      'chartEndpoints'   => [
        'revenue'   => '/dashboard/charts/revenue',
        'orders'    => '/dashboard/charts/orders',
        'payments'  => '/dashboard/charts/payments',
        'itemsSold' => '/dashboard/charts/items-sold',
      ],
    ]);
  }
}
