<?php
namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class HomeController extends Controller
{
  /**
   * Display the role-scoped monthly sales report dashboard.
   */
  public function index(Request $request)
  {
    /** @var User $user */
    $user               = Auth::user();
    $is_global_scope    = $user->hasRole('admin');
    $owned_store_ids    = [];
    $scope_label        = 'All Stores';
    $has_assigned_store = true;

    if (! $is_global_scope) {
      $owned_store_ids = $user->hasRole('staff')
        ? $user->staffs()->where('is_active', true)->pluck('store_id')->filter()->unique()->values()->all()
        : $user->owners()->pluck('store_id')->filter()->unique()->values()->all();

      sort($owned_store_ids);
      $has_assigned_store = ! empty($owned_store_ids);

      if (! $has_assigned_store) {
        $scope_label = 'No Assigned Store';
      } elseif (count($owned_store_ids) === 1) {
        $scope_label = Store::where('id_store', $owned_store_ids[0])->value('name') ?? 'My Store';
      } else {
        $scope_label = count($owned_store_ids) . ' Stores';
      }
    }

    $force_refresh = $request->boolean('refresh');
    $years_key     = 'dashboard.monthly_report.available_years';

    if ($force_refresh) {
      Cache::forget($years_key);
    }

    // Ambil rentang tahun dari tabel checkouts (cached 10 menit)
    $available_years = Cache::remember($years_key, 600, function () {
      $current_year = (int) date('Y');
      $bounds       = DB::table('checkouts')
        ->whereNull('deleted_at')
        ->selectRaw('MIN(created_at) AS min_date, MAX(created_at) AS max_date')
        ->first();

      if ($bounds && $bounds->min_date && $bounds->max_date) {
        $min_year = min($current_year, (int) date('Y', strtotime($bounds->min_date)));
        $max_year = max($current_year, (int) date('Y', strtotime($bounds->max_date)));

        return range($max_year, $min_year);
      }

      return [$current_year];
    });

    $requested_year = (int) $request->input('year', 0);
    $selected_year  = in_array($requested_year, $available_years, true)
      ? $requested_year
      : $available_years[0];

    $scope_key = $is_global_scope
      ? 'global'
      : 'stores_' . md5(implode(',', $owned_store_ids));
    $cache_key = "dashboard.monthly_report.{$scope_key}.{$selected_year}";

    if ($force_refresh) {
      Cache::forget($cache_key);
    }

    $report = Cache::remember($cache_key, 300, function () use (
      $is_global_scope,
      $owned_store_ids,
      $has_assigned_store,
      $selected_year
    ) {
      return $this->build_monthly_report(
        $selected_year,
        $is_global_scope,
        $owned_store_ids,
        $has_assigned_store
      );
    });

    return Inertia::render('Dashboard/index', [
      'selectedYear'     => $selected_year,
      'availableYears'   => $available_years,
      'scopeLabel'       => $scope_label,
      'hasAssignedStore' => $has_assigned_store,
      'summary'          => $report['summary'],
      'monthlyReport'    => $report['monthly_report'],
      'statusBreakdown'  => $report['status_breakdown'],
      'paymentBreakdown' => $report['payment_breakdown'],
      'generatedAt'      => $report['generated_at'],
    ]);
  }

  /**
   * Build the 12-month sales report payload for the given year and role scope.
   *
   * @param array<int, string> $owned_store_ids
   * @return array<string, mixed>
   */
  private function build_monthly_report(
    int $year,
    bool $is_global_scope,
    array $owned_store_ids,
    bool $has_assigned_store
  ): array {
    $all_statuses   = ['new', 'processing', 'shipped', 'delivered', 'canceled'];
    $valid_statuses = ['new', 'processing', 'shipped', 'delivered'];

    $status_meta = [
      'delivered'  => ['label' => 'Delivered', 'color' => '#059669'],
      'shipped'    => ['label' => 'Shipped', 'color' => '#2563eb'],
      'processing' => ['label' => 'Processing', 'color' => '#d97706'],
      'new'        => ['label' => 'New', 'color' => '#6b7280'],
      'canceled'   => ['label' => 'Canceled', 'color' => '#e11d48'],
    ];

    $payment_meta = [
      'ewallet'       => ['label' => 'E-Wallet', 'color' => '#111827'],
      'bank_transfer' => ['label' => 'Bank Transfer', 'color' => '#4b5563'],
      'card'          => ['label' => 'Card', 'color' => '#9ca3af'],
    ];

    $month_names = [
      1  => ['short' => 'Jan', 'full' => 'January'],
      2  => ['short' => 'Feb', 'full' => 'February'],
      3  => ['short' => 'Mar', 'full' => 'March'],
      4  => ['short' => 'Apr', 'full' => 'April'],
      5  => ['short' => 'May', 'full' => 'May'],
      6  => ['short' => 'Jun', 'full' => 'June'],
      7  => ['short' => 'Jul', 'full' => 'July'],
      8  => ['short' => 'Aug', 'full' => 'August'],
      9  => ['short' => 'Sep', 'full' => 'September'],
      10 => ['short' => 'Oct', 'full' => 'October'],
      11 => ['short' => 'Nov', 'full' => 'November'],
      12 => ['short' => 'Dec', 'full' => 'December'],
    ];

    $months = [];
    foreach ($month_names as $month_num => $month_info) {
      $months[$month_num] = [
        'month'             => $month_num,
        'shortLabel'        => $month_info['short'],
        'label'             => $month_info['full'],
        'orders'            => 0,
        'validOrders'       => 0,
        'itemsSold'         => 0,
        'revenue'           => 0.0,
        'averageOrderValue' => 0.0,
        'deliveredOrders'   => 0,
        'canceledOrders'    => 0,
      ];
    }

    $status_totals  = [];
    $payment_totals = [];
    foreach ($status_meta as $status_key => $meta) {
      $status_totals[$status_key] = [
        'key'        => $status_key,
        'label'      => $meta['label'],
        'color'      => $meta['color'],
        'count'      => 0,
        'revenue'    => 0.0,
        'percentage' => 0.0,
      ];
    }
    foreach ($payment_meta as $payment_key => $meta) {
      $payment_totals[$payment_key] = [
        'key'        => $payment_key,
        'label'      => $meta['label'],
        'color'      => $meta['color'],
        'count'      => 0,
        'revenue'    => 0.0,
        'percentage' => 0.0,
      ];
    }

    if ($is_global_scope || $has_assigned_store) {
      $start_date = sprintf('%04d-01-01 00:00:00', $year);
      $end_date   = sprintf('%04d-01-01 00:00:00', $year + 1);
      $is_sqlite  = DB::connection()->getDriverName() === 'sqlite';

      if ($is_global_scope) {
        $month_col = $is_sqlite ? "CAST(strftime('%m', created_at) AS INTEGER)" : 'MONTH(created_at)';

        // Agregasi order & revenue bulanan global
        $monthly_orders = DB::table('checkouts')
          ->selectRaw("{$month_col} AS month_number")
          ->selectRaw('COUNT(*) AS total_orders')
          ->selectRaw("SUM(CASE WHEN status <> 'canceled' THEN 1 ELSE 0 END) AS valid_orders")
          ->selectRaw("COALESCE(SUM(CASE WHEN status <> 'canceled' THEN total_price ELSE 0 END), 0) AS revenue")
          ->selectRaw("SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) AS delivered_orders")
          ->selectRaw("SUM(CASE WHEN status = 'canceled' THEN 1 ELSE 0 END) AS canceled_orders")
          ->whereNull('deleted_at')
          ->whereIn('status', $all_statuses)
          ->where('created_at', '>=', $start_date)
          ->where('created_at', '<', $end_date)
          ->groupByRaw($month_col)
          ->get();

        foreach ($monthly_orders as $row) {
          $month_num = (int) $row->month_number;
          if (! isset($months[$month_num])) {
            continue;
          }

          $months[$month_num]['orders']          = (int) $row->total_orders;
          $months[$month_num]['validOrders']     = (int) $row->valid_orders;
          $months[$month_num]['revenue']         = round((float) $row->revenue, 2);
          $months[$month_num]['deliveredOrders'] = (int) $row->delivered_orders;
          $months[$month_num]['canceledOrders']  = (int) $row->canceled_orders;
        }

        // Agregasi jumlah item terjual bulanan global (non-canceled)
        $joined_month_col = $is_sqlite ? "CAST(strftime('%m', c.created_at) AS INTEGER)" : 'MONTH(c.created_at)';
        $monthly_items    = DB::table('checkouts AS c')
          ->join('checkout_items AS ci', function ($join) {
            $join->on('ci.checkout_id', '=', 'c.id_checkout')
              ->whereNull('ci.deleted_at');
          })
          ->selectRaw("{$joined_month_col} AS month_number")
          ->selectRaw('COALESCE(SUM(ci.qty), 0) AS items_sold')
          ->whereNull('c.deleted_at')
          ->whereIn('c.status', $valid_statuses)
          ->where('c.created_at', '>=', $start_date)
          ->where('c.created_at', '<', $end_date)
          ->groupByRaw($joined_month_col)
          ->get();

        foreach ($monthly_items as $row) {
          $month_num = (int) $row->month_number;
          if (isset($months[$month_num])) {
            $months[$month_num]['itemsSold'] = (int) $row->items_sold;
          }
        }

        // Distribusi status & metode pembayaran
        $breakdown_rows = DB::table('checkouts')
          ->select('status', 'payment_method')
          ->selectRaw('COUNT(*) AS total_orders')
          ->selectRaw("COALESCE(SUM(CASE WHEN status <> 'canceled' THEN total_price ELSE 0 END), 0) AS revenue")
          ->whereNull('deleted_at')
          ->whereIn('status', $all_statuses)
          ->where('created_at', '>=', $start_date)
          ->where('created_at', '<', $end_date)
          ->groupBy('status', 'payment_method')
          ->get();
      } else {
        $joined_month_col = $is_sqlite ? "CAST(strftime('%m', c.created_at) AS INTEGER)" : 'MONTH(c.created_at)';

        // Agregasi bulanan khusus toko milik owner/staff
        $monthly_rows = DB::table('checkout_items AS ci')
          ->join('checkouts AS c', function ($join) {
            $join->on('c.id_checkout', '=', 'ci.checkout_id')
              ->whereNull('c.deleted_at');
          })
          ->selectRaw("{$joined_month_col} AS month_number")
          ->selectRaw('COUNT(DISTINCT ci.checkout_id) AS total_orders')
          ->selectRaw("COUNT(DISTINCT CASE WHEN c.status <> 'canceled' THEN ci.checkout_id END) AS valid_orders")
          ->selectRaw("COALESCE(SUM(CASE WHEN c.status <> 'canceled' THEN ci.qty ELSE 0 END), 0) AS items_sold")
          ->selectRaw("COALESCE(SUM(CASE WHEN c.status <> 'canceled' THEN ci.subtotal ELSE 0 END), 0) AS revenue")
          ->selectRaw("COUNT(DISTINCT CASE WHEN c.status = 'delivered' THEN ci.checkout_id END) AS delivered_orders")
          ->selectRaw("COUNT(DISTINCT CASE WHEN c.status = 'canceled' THEN ci.checkout_id END) AS canceled_orders")
          ->whereNull('ci.deleted_at')
          ->whereIn('ci.store_id', $owned_store_ids)
          ->where('c.created_at', '>=', $start_date)
          ->where('c.created_at', '<', $end_date)
          ->groupByRaw($joined_month_col)
          ->get();

        foreach ($monthly_rows as $row) {
          $month_num = (int) $row->month_number;
          if (! isset($months[$month_num])) {
            continue;
          }

          $months[$month_num]['orders']          = (int) $row->total_orders;
          $months[$month_num]['validOrders']     = (int) $row->valid_orders;
          $months[$month_num]['itemsSold']       = (int) $row->items_sold;
          $months[$month_num]['revenue']         = round((float) $row->revenue, 2);
          $months[$month_num]['deliveredOrders'] = (int) $row->delivered_orders;
          $months[$month_num]['canceledOrders']  = (int) $row->canceled_orders;
        }

        // Distribusi status & metode pembayaran khusus toko
        $breakdown_rows = DB::table('checkout_items AS ci')
          ->join('checkouts AS c', function ($join) {
            $join->on('c.id_checkout', '=', 'ci.checkout_id')
              ->whereNull('c.deleted_at');
          })
          ->select('c.status', 'c.payment_method')
          ->selectRaw('COUNT(DISTINCT ci.checkout_id) AS total_orders')
          ->selectRaw("COALESCE(SUM(CASE WHEN c.status <> 'canceled' THEN ci.subtotal ELSE 0 END), 0) AS revenue")
          ->whereNull('ci.deleted_at')
          ->whereIn('ci.store_id', $owned_store_ids)
          ->where('c.created_at', '>=', $start_date)
          ->where('c.created_at', '<', $end_date)
          ->groupBy('c.status', 'c.payment_method')
          ->get();
      }

      foreach ($breakdown_rows as $row) {
        $status_key  = (string) $row->status;
        $payment_key = (string) $row->payment_method;
        $row_count   = (int) $row->total_orders;
        $row_revenue = (float) $row->revenue;

        if (isset($status_totals[$status_key])) {
          $status_totals[$status_key]['count']   += $row_count;
          $status_totals[$status_key]['revenue']  = round($status_totals[$status_key]['revenue'] + $row_revenue, 2);
        }

        if (! isset($payment_totals[$payment_key])) {
          $payment_totals[$payment_key] = [
            'key'        => $payment_key,
            'label'      => ucwords(str_replace('_', ' ', $payment_key)),
            'color'      => '#6b7280',
            'count'      => 0,
            'revenue'    => 0.0,
            'percentage' => 0.0,
          ];
        }

        $payment_totals[$payment_key]['count']   += $row_count;
        $payment_totals[$payment_key]['revenue']  = round($payment_totals[$payment_key]['revenue'] + $row_revenue, 2);
      }
    }

    // Hitung AOV bulanan, total tahunan, bulan puncak, dan pertumbuhan MoM terakhir
    $total_revenue          = 0.0;
    $total_orders           = 0;
    $total_valid_orders     = 0;
    $total_items_sold       = 0;
    $total_delivered_orders = 0;
    $total_canceled_orders  = 0;
    $peak_month_label       = null;
    $peak_month_revenue     = 0.0;
    $latest_active_month    = null;

    foreach ($months as $month_num => &$month_item) {
      $month_item['averageOrderValue'] = $month_item['validOrders'] > 0
        ? round($month_item['revenue'] / $month_item['validOrders'], 2)
        : 0.0;

      $total_revenue          += $month_item['revenue'];
      $total_orders           += $month_item['orders'];
      $total_valid_orders     += $month_item['validOrders'];
      $total_items_sold       += $month_item['itemsSold'];
      $total_delivered_orders += $month_item['deliveredOrders'];
      $total_canceled_orders  += $month_item['canceledOrders'];

      if ($month_item['revenue'] > $peak_month_revenue) {
        $peak_month_revenue = $month_item['revenue'];
        $peak_month_label   = $month_item['shortLabel'];
      }

      if ($month_item['orders'] > 0) {
        $latest_active_month = $month_num;
      }
    }
    unset($month_item);

    $latest_month_growth = null;
    $latest_month_label  = null;
    $prev_month_label    = null;

    if ($latest_active_month !== null && $latest_active_month > 1) {
      $latest_rev = $months[$latest_active_month]['revenue'];
      $prev_rev   = $months[$latest_active_month - 1]['revenue'];
      if ($prev_rev > 0) {
        $latest_month_growth = round((($latest_rev - $prev_rev) / $prev_rev) * 100, 1);
        $latest_month_label  = $months[$latest_active_month]['shortLabel'];
        $prev_month_label    = $months[$latest_active_month - 1]['shortLabel'];
      }
    }

    $status_list = array_values($status_totals);
    usort($status_list, fn (array $a, array $b) => $b['count'] <=> $a['count']);
    foreach ($status_list as &$status_entry) {
      $status_entry['percentage'] = $total_orders > 0
        ? round(($status_entry['count'] / $total_orders) * 100, 1)
        : 0.0;
    }
    unset($status_entry);

    $payment_list = array_values($payment_totals);
    usort($payment_list, fn (array $a, array $b) => $b['count'] <=> $a['count']);
    foreach ($payment_list as &$payment_entry) {
      $payment_entry['percentage'] = $total_orders > 0
        ? round(($payment_entry['count'] / $total_orders) * 100, 1)
        : 0.0;
    }
    unset($payment_entry);

    return [
      'summary' => [
        'revenue'              => round($total_revenue, 2),
        'totalOrders'          => $total_orders,
        'validOrders'          => $total_valid_orders,
        'itemsSold'            => $total_items_sold,
        'averageOrderValue'    => $total_valid_orders > 0 ? round($total_revenue / $total_valid_orders, 2) : 0.0,
        'averageItemsPerOrder' => $total_valid_orders > 0 ? round($total_items_sold / $total_valid_orders, 1) : 0.0,
        'deliveredOrders'      => $total_delivered_orders,
        'canceledOrders'       => $total_canceled_orders,
        'peakMonthLabel'       => $peak_month_label,
        'peakMonthRevenue'     => round($peak_month_revenue, 2),
        'latestMonthGrowth'    => $latest_month_growth,
        'latestMonthLabel'     => $latest_month_label,
        'previousMonthLabel'   => $prev_month_label,
      ],
      'monthly_report'    => array_values($months),
      'status_breakdown'  => $status_list,
      'payment_breakdown' => $payment_list,
      'generated_at'      => now()->format('M d, Y H:i'),
    ];
  }
}
