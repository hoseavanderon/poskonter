<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class RiwayatController extends Controller
{
    public function index()
    {
        $today = Carbon::today()->format('Y-m-d');
        $data = $this->fetchDataByDate($today);

        $data['empty'] = (
            $data['categories']->isEmpty() &&
            $data['productTransactions']->isEmpty() &&
            $data['digitalTransactions']->isEmpty()
        );

        return view('riwayat.index', [
            'defaultData' => $data,
        ]);
    }

    public function getData(Request $request)
    {
        $tanggal = $request->query('tanggal', Carbon::today()->format('Y-m-d'));
        $data = $this->fetchDataByDate($tanggal);

        $data['empty'] = (
            $data['categories']->isEmpty() &&
            $data['productTransactions']->isEmpty() &&
            $data['digitalTransactions']->isEmpty()
        );

        return response()->json($data);
    }

    public function getAvailableYears()
    {
        $outletId = Auth::user()->outlet_id;

        $yearsProduct = DB::table('transactions')
            ->where('outlet_id', $outletId)
            ->whereNull('deleted_at')
            ->select(DB::raw('YEAR(created_at) as year'))
            ->groupBy('year');

        $yearsDigital = DB::table('digital_transactions')
            ->where('outlet_id', $outletId)
            ->whereNull('deleted_at')
            ->select(DB::raw('YEAR(created_at) as year'))
            ->groupBy('year');

        $years = $yearsProduct
            ->union($yearsDigital)
            ->pluck('year')
            ->unique()
            ->sortDesc()
            ->values();

        if ($years->isEmpty()) {
            $years = collect([now()->year]);
        }

        return response()->json($years);
    }

    private function fetchDataByDate($tanggal)
    {
        $outletId = Auth::user()->outlet_id;

        $transferProducts = [112, 114, 115, 119, 123, 124, 125, 127, 128, 129, 251, 203, 204, 205, 206, 207, 208, 209, 210, 211, 212, 213, 214, 215, 216, 217, 218, 219, 220, 221, 222, 223, 224, 225, 226, 227, 228, 229, 230, 231, 232, 233, 234, 235, 236, 237, 238, 239, 259];

        $tarikProducts = [
            113,
            116,
            120
        ];

        // --- CATEGORY SUMMARY
        $categorySummary = DB::table('detail_transaction')
            ->join('products', 'products.id', '=', 'detail_transaction.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->join('transactions', 'transactions.id', '=', 'detail_transaction.transaction_id')
            ->whereDate('transactions.created_at', $tanggal)
            ->whereNull('transactions.deleted_at')
            ->where('transactions.outlet_id', $outletId)
            ->select('categories.name', DB::raw('SUM(detail_transaction.qty) as total_pcs'))
            ->groupBy('categories.name')
            ->orderBy('categories.name')
            ->get();

        // --- PRODUCT TRANSACTIONS
        $productTransactions = DB::table('transactions')
            ->where('transactions.outlet_id', $outletId)
            ->leftJoin('detail_transaction', 'detail_transaction.transaction_id', '=', 'transactions.id')
            ->leftJoin('products', 'products.id', '=', 'detail_transaction.product_id')
            ->whereDate('transactions.created_at', $tanggal)
            ->whereNull('transactions.deleted_at')
            ->select([
                'transactions.id as transaction_id',
                'transactions.subtotal as total',
                'transactions.created_at',
                DB::raw("
                    GROUP_CONCAT(
                        CASE
                            WHEN detail_transaction.item_type = 'service'
                                THEN detail_transaction.manual_name
                            ELSE products.name
                        END
                        SEPARATOR '||'
                    ) as product_names
                "),
                DB::raw("GROUP_CONCAT(detail_transaction.qty SEPARATOR '||') as product_qtys"),
                DB::raw("GROUP_CONCAT(detail_transaction.subtotal SEPARATOR '||') as product_amounts"),
            ])
            ->groupBy('transactions.id', 'transactions.subtotal', 'transactions.created_at')
            ->orderByDesc('transactions.created_at')
            ->get()
            ->map(function ($t) {
                $names = explode('||', $t->product_names ?? '');
                $qtys = explode('||', $t->product_qtys ?? '');
                $amounts = explode('||', $t->product_amounts ?? '');

                $details = [];
                foreach ($names as $i => $name) {
                    if (!$name) continue;
                    $details[] = [
                        'name' => $name,
                        'qty' => $qtys[$i] ?? 0,
                        'amount' => $amounts[$i] ?? 0,
                        'created_at' => $t->created_at, // ⬅️ ikut timestamp transaksi
                    ];
                }

                return [
                    'transaction_id' => $t->transaction_id,
                    'total' => $t->total,
                    'datetime' => date('Y-m-d H:i:s', strtotime($t->created_at)), // ⬅️ WAJIB TAMBAH
                    'date' => date('Y-m-d', strtotime($t->created_at)),
                    'details' => $details,
                ];
            })
            ->values();

        // --- DIGITAL TRANSACTIONS
        $digitalTransactions = DB::table('digital_transactions')
            ->where('digital_transactions.outlet_id', $outletId)
            ->join('digital_products', 'digital_products.id', '=', 'digital_transactions.digital_product_id')
            ->join('apps', 'apps.id', '=', 'digital_transactions.app_id')
            ->join('devices', 'devices.id', '=', 'digital_transactions.device_id') // 🔥 ADD DEVICE
            ->whereNull('digital_transactions.deleted_at')
            ->whereDate('digital_transactions.created_at', $tanggal)
            ->select([
                'devices.id as device_id',
                'devices.name as device_name',
                'apps.id as app_id',
                'apps.name as app_name',
                'digital_products.name as product_name',
                'digital_products.digital_category_id',
                'digital_transactions.nominal as qty',
                'digital_transactions.subtotal as amount',
                DB::raw("DATE_FORMAT(digital_transactions.created_at, '%Y-%m-%d %H:%i') as datetime"),
            ])
            ->orderBy('devices.name')
            ->orderBy('apps.name')
            ->orderByDesc('digital_transactions.created_at')
            ->get()
            ->groupBy('device_name') // 🔥 LEVEL 1 → DEVICE
            ->map(function ($appsGroup) {
                return $appsGroup
                    ->groupBy('app_name') // 🔥 LEVEL 2 → APP
                    ->map(function ($transactions, $appName) {
                        $appId = $transactions->first()->app_id;
                        return [
                            'name' => $appName,
                            'app_id' => $appId,
                            'open' => false, // untuk dropdown
                            'transactions' => $transactions->map(function ($t) {
                                return [
                                    'name' => $t->product_name,
                                    'qty' => $t->qty,
                                    'amount' => $t->amount,
                                    'datetime' => $t->datetime,
                                    'category_id' => $t->digital_category_id,
                                ];
                            })->values(),
                            'total' => $transactions->sum('amount'),
                        ];
                    });
            });

        // --- TOTALS
        $barangTotal = DB::table('detail_transaction')
            ->join('transactions', 'transactions.id', '=', 'detail_transaction.transaction_id')
            ->where('transactions.outlet_id', $outletId)
            ->whereNull('transactions.deleted_at')
            ->whereDate('transactions.created_at', $tanggal)
            ->sum('detail_transaction.subtotal');

        $digitalPerApp = DB::table('digital_transactions')
            ->join('apps', 'apps.id', '=', 'digital_transactions.app_id')
            ->where('digital_transactions.outlet_id', $outletId)
            ->whereDate('digital_transactions.created_at', $tanggal)
            ->whereNotIn('digital_transactions.digital_product_id', array_merge($transferProducts, $tarikProducts))
            ->whereNull('digital_transactions.deleted_at')
            ->select('apps.name', DB::raw('SUM(digital_transactions.subtotal) as total'))
            ->groupBy('apps.name')
            ->orderByDesc('total')
            ->get();

        $tfTarikByApp = DB::table('digital_transactions')
            ->where('digital_transactions.outlet_id', $outletId)
            ->whereNull('digital_transactions.deleted_at')
            ->whereDate('digital_transactions.created_at', $tanggal)
            ->select(
                'app_id',
                DB::raw("SUM(CASE WHEN digital_product_id IN (" . implode(",", $transferProducts) . ") THEN subtotal ELSE 0 END) as total_tf"),
                DB::raw("SUM(CASE WHEN digital_product_id IN (" . implode(",", $tarikProducts) . ") THEN subtotal ELSE 0 END) as total_tarik")
            )
            ->groupBy('app_id')
            ->get()
            ->mapWithKeys(function ($row) {
                return [
                    $row->app_id => [
                        'tf' => (int) $row->total_tf,
                        'tarik' => (int) $row->total_tarik,
                    ]
                ];
            });

        // --- UTANG
        $utangFisik = DB::table('transactions')
            ->join('customers', 'customers.id', '=', 'transactions.customer_id')
            ->where('transactions.outlet_id', $outletId)
            ->whereDate('transactions.created_at', $tanggal)
            ->whereNotNull('transactions.customer_id')
            ->whereNull('transactions.paid_at')
            ->whereNull('transactions.deleted_at') // <- tambahkan ini
            ->select('customers.name', 'transactions.subtotal')
            ->get();

        $utangDigital = DB::table('digital_transactions')
            ->join('customers', 'customers.id', '=', 'digital_transactions.customer_id')
            ->where('digital_transactions.outlet_id', $outletId)
            ->whereDate('digital_transactions.created_at', $tanggal)
            ->whereNotNull('digital_transactions.customer_id')
            ->whereNull('digital_transactions.paid_at')
            ->whereNull('digital_transactions.deleted_at')
            ->select('customers.name', 'digital_transactions.subtotal')
            ->get();

        $utangList = $utangFisik->merge($utangDigital)
            ->groupBy('name')
            ->map(function ($items) {
                return [
                    'name' => $items->first()->name,
                    'subtotal' => $items->sum('subtotal'),
                ];
            })
            ->values();

        $pembayaranUtangFisik = DB::table('transactions')
            ->join('customers', 'customers.id', '=', 'transactions.customer_id')
            ->where('transactions.outlet_id', $outletId)
            ->whereNotNull('transactions.paid_at')
            ->whereBetween('transactions.paid_at', [
                Carbon::parse($tanggal)->startOfDay(),
                Carbon::parse($tanggal)->endOfDay()
            ])
            ->whereNull('transactions.deleted_at')
            ->whereRaw('DATE(transactions.created_at) <> DATE(transactions.paid_at)')
            ->select('customers.name', 'transactions.subtotal', 'transactions.created_at', 'transactions.paid_at')
            ->get();

        $pembayaranUtangDigital = DB::table('digital_transactions')
            ->join('customers', 'customers.id', '=', 'digital_transactions.customer_id')
            ->where('digital_transactions.outlet_id', $outletId)
            ->whereNotNull('digital_transactions.paid_at')
            ->whereBetween('digital_transactions.paid_at', [
                Carbon::parse($tanggal)->startOfDay(),
                Carbon::parse($tanggal)->endOfDay()
            ])
            ->whereNull('digital_transactions.deleted_at')
            ->whereRaw('DATE(digital_transactions.created_at) <> DATE(digital_transactions.paid_at)')
            ->select('customers.name', 'digital_transactions.subtotal', 'digital_transactions.created_at', 'digital_transactions.paid_at')
            ->get();

        $pembayaranUtang = $pembayaranUtangFisik
            ->merge($pembayaranUtangDigital)
            ->values();

        // --- TOTAL AKHIR
        $totalProduk = $productTransactions->sum('total');
        $totalDigital = $digitalTransactions->sum('total');
        $total = $totalProduk + $totalDigital;
        $extra = 0;

        $empty = (
            $categorySummary->isEmpty() &&
            $productTransactions->isEmpty() &&
            $digitalTransactions->isEmpty() &&
            $digitalPerApp->isEmpty() &&
            $utangList->isEmpty()
        );

        return [
            'categories' => $categorySummary,
            'productTransactions' => $productTransactions,
            'digitalTransactions' => $digitalTransactions,
            'total' => $total,
            'extra' => $extra,
            'barangTotal' => $barangTotal,
            'digitalPerApp' => $digitalPerApp,
            'utangList' => $utangList,
            'empty' => $empty,
            'tfTarikByApp' => $tfTarikByApp,
            'totalTransfer' => collect($tfTarikByApp)->sum('tf'),
            'totalTarik'    => collect($tfTarikByApp)->sum('tarik'),
            'pembayaranUtang' => $pembayaranUtang,
            'totalPembayaranUtang' => $pembayaranUtang->sum('subtotal'),
        ];
    }

    public function getDailySummaries(Request $request)
    {
        $from = Carbon::parse($request->query('from'))->startOfDay();
        $to = Carbon::parse($request->query('to'))->endOfDay();

        if ($to->lt($from)) {
            return response()->json(['message' => 'Rentang tanggal tidak valid.'], 422);
        }

        if ($from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) > 92) {
            return response()->json(['message' => 'Rentang tanggal terlalu panjang.'], 422);
        }

        $outletId = Auth::user()->outlet_id;

        $productDays = DB::table('transactions')
            ->where('outlet_id', $outletId)
            ->whereNull('deleted_at')
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('DATE(created_at) as day, COUNT(*) as jumlah_transaksi, SUM(subtotal) as total_penjualan')
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $qtyDays = DB::table('detail_transaction')
            ->join('transactions', 'transactions.id', '=', 'detail_transaction.transaction_id')
            ->where('transactions.outlet_id', $outletId)
            ->whereNull('transactions.deleted_at')
            ->whereBetween('transactions.created_at', [$from, $to])
            ->selectRaw('DATE(transactions.created_at) as day, SUM(detail_transaction.qty) as total_produk_terjual')
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $categoryRows = DB::table('detail_transaction')
            ->join('transactions', 'transactions.id', '=', 'detail_transaction.transaction_id')
            ->leftJoin('products', 'products.id', '=', 'detail_transaction.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->where('transactions.outlet_id', $outletId)
            ->whereNull('transactions.deleted_at')
            ->whereBetween('transactions.created_at', [$from, $to])
            ->selectRaw("DATE(transactions.created_at) as day, COALESCE(categories.name, 'Tanpa Kategori') as name, SUM(detail_transaction.qty) as pcs")
            ->groupBy('day', 'name')
            ->orderBy('name')
            ->get()
            ->groupBy('day');

        $transferProducts = [112, 114, 115, 119, 123, 124, 125, 127, 128, 129, 251, 203, 204, 205, 206, 207, 208, 209, 210, 211, 212, 213, 214, 215, 216, 217, 218, 219, 220, 221, 222, 223, 224, 225, 226, 227, 228, 229, 230, 231, 232, 233, 234, 235, 236, 237, 238, 239, 259];
        $tarikProducts = [113, 116, 120];
        $movementProducts = array_merge($transferProducts, $tarikProducts);

        $appRows = DB::table('digital_transactions')
            ->join('apps', 'apps.id', '=', 'digital_transactions.app_id')
            ->where('digital_transactions.outlet_id', $outletId)
            ->whereNull('digital_transactions.deleted_at')
            ->whereBetween('digital_transactions.created_at', [$from, $to])
            ->whereNotIn('digital_transactions.digital_product_id', $movementProducts)
            ->selectRaw('DATE(digital_transactions.created_at) as day, apps.id, apps.name, apps.logo, SUM(digital_transactions.subtotal) as total, COUNT(*) as count')
            ->groupBy('day', 'apps.id', 'apps.name', 'apps.logo')
            ->orderBy('apps.id')
            ->get()
            ->groupBy('day');

        $movementDays = DB::table('digital_transactions')
            ->where('outlet_id', $outletId)
            ->whereNull('deleted_at')
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw(
                'DATE(created_at) as day,
                SUM(CASE WHEN digital_product_id IN (' . implode(',', $transferProducts) . ') THEN subtotal ELSE 0 END) as total_tf,
                SUM(CASE WHEN digital_product_id IN (' . implode(',', $tarikProducts) . ') THEN subtotal ELSE 0 END) as total_tarik,
                SUM(CASE WHEN digital_product_id NOT IN (' . implode(',', $movementProducts) . ') THEN subtotal ELSE 0 END) as digital_total,
                SUM(CASE WHEN digital_product_id NOT IN (' . implode(',', $movementProducts) . ') THEN 1 ELSE 0 END) as digital_count'
            )
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $dates = $productDays->keys()
            ->merge($movementDays->keys())
            ->unique()
            ->sortDesc()
            ->values();

        $days = $dates->map(function ($day) use ($productDays, $qtyDays, $categoryRows, $appRows, $movementDays) {
            $product = $productDays->get($day);
            $qty = $qtyDays->get($day);
            $movement = $movementDays->get($day);

            return [
                'date' => $day,
                'total_penjualan' => (int) ($product->total_penjualan ?? 0),
                'jumlah_transaksi' => (int) ($product->jumlah_transaksi ?? 0),
                'total_produk_terjual' => (int) ($qty->total_produk_terjual ?? 0),
                'digital_total' => (int) ($movement->digital_total ?? 0),
                'digital_count' => (int) ($movement->digital_count ?? 0),
                'total_tf' => (int) ($movement->total_tf ?? 0),
                'total_tarik' => (int) ($movement->total_tarik ?? 0),
                'categories' => collect($categoryRows->get($day, []))->map(function ($row) {
                    return [
                        'name' => trim((string) $row->name),
                        'pcs' => (int) $row->pcs,
                    ];
                })->values(),
                'apps' => collect($appRows->get($day, []))->map(function ($row) {
                    return [
                        'id' => (int) $row->id,
                        'name' => $row->name,
                        'logo' => $row->logo,
                        'total' => (int) $row->total,
                        'count' => (int) $row->count,
                    ];
                })->values(),
            ];
        })->values();

        return response()->json(['days' => $days]);
    }

    public function getDataRange(Request $request)
    {
        $from = $request->query('from');
        $to = $request->query('to');

        $data = $this->fetchDataBetweenDates($from, $to);

        return response()->json($data);
    }

    private function fetchDataBetweenDates($from, $to)
    {
        $outletId = Auth::user()->outlet_id;
        $from = Carbon::parse($from)->startOfDay();
        $to   = Carbon::parse($to)->endOfDay();

        $transferProducts = [112, 114, 115, 119, 123, 124, 125, 127, 128, 129, 251, 203, 204, 205, 206, 207, 208, 209, 210, 211, 212, 213, 214, 215, 216, 217, 218, 219, 220, 221, 222, 223, 224, 225, 226, 227, 228, 229, 230, 231, 232, 233, 234, 235, 236, 237, 238, 239, 259];
        $tarikProducts    = [113, 116, 120];

        /**
         * ========== CATEGORY SUMMARY ==========
         */
        $categorySummary = DB::table('detail_transaction')
            ->join('products', 'products.id', '=', 'detail_transaction.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->join('transactions', 'transactions.id', '=', 'detail_transaction.transaction_id')
            ->where('transactions.outlet_id', $outletId)
            ->whereNull('transactions.deleted_at')
            ->whereBetween('transactions.created_at', [$from, $to])
            ->select('categories.name', DB::raw('SUM(detail_transaction.qty) as total_pcs'))
            ->groupBy('categories.name')
            ->orderBy('categories.name')
            ->get();

        /**
         * ========== PRODUCT TRANSACTIONS ==========
         */
        $productTransactions = DB::table('transactions')
            ->where('transactions.outlet_id', $outletId)
            ->leftJoin('detail_transaction', 'detail_transaction.transaction_id', '=', 'transactions.id')
            ->leftJoin('products', 'products.id', '=', 'detail_transaction.product_id')
            ->whereNull('transactions.deleted_at')
            ->whereBetween('transactions.created_at', [$from, $to])
            ->select([
                'transactions.id as transaction_id',
                'transactions.subtotal as total',
                'transactions.created_at',
                DB::raw("
                    GROUP_CONCAT(
                        CASE
                            WHEN detail_transaction.item_type = 'service'
                                THEN detail_transaction.manual_name
                            ELSE products.name
                        END
                        SEPARATOR '||'
                    ) as product_names
                "),
                DB::raw("GROUP_CONCAT(detail_transaction.qty SEPARATOR '||') as product_qtys"),
                DB::raw("GROUP_CONCAT(detail_transaction.subtotal SEPARATOR '||') as product_amounts"),
            ])
            ->groupBy('transactions.id', 'transactions.subtotal', 'transactions.created_at')
            ->orderByDesc('transactions.created_at')
            ->get()
            ->map(function ($t) {
                $names   = explode('||', $t->product_names ?? '');
                $qtys    = explode('||', $t->product_qtys ?? '');
                $amounts = explode('||', $t->product_amounts ?? '');

                $details = [];
                foreach ($names as $i => $name) {
                    if (!$name) continue;
                    $details[] = [
                        'name' => $name,
                        'qty'  => $qtys[$i] ?? 0,
                        'amount' => $amounts[$i] ?? 0,
                    ];
                }

                return [
                    'transaction_id' => $t->transaction_id,
                    'total' => $t->total,
                    'datetime' => date('Y-m-d H:i:s', strtotime($t->created_at)), // ✅ TAMBAH INI
                    'date' => date('Y-m-d', strtotime($t->created_at)),
                    'details' => $details,
                ];
            })
            ->values();

        /**
         * ========== DIGITAL TRANSACTIONS GROUPED ==========
         * Struktur sama dengan filter satu tanggal: perangkat -> aplikasi -> transaksi.
         */
        $digitalTransactions = DB::table('digital_transactions')
            ->where('digital_transactions.outlet_id', $outletId)
            ->join('digital_products', 'digital_products.id', '=', 'digital_transactions.digital_product_id')
            ->join('apps', 'apps.id', '=', 'digital_transactions.app_id')
            ->join('devices', 'devices.id', '=', 'digital_transactions.device_id')
            ->whereNull('digital_transactions.deleted_at')
            ->whereBetween('digital_transactions.created_at', [$from, $to])
            ->select([
                'devices.id as device_id',
                'devices.name as device_name',
                'apps.id as app_id',
                'apps.name as app_name',
                'digital_products.name as product_name',
                'digital_products.digital_category_id',
                'digital_transactions.nominal as qty',
                'digital_transactions.subtotal as amount',
                DB::raw("DATE_FORMAT(digital_transactions.created_at, '%Y-%m-%d %H:%i') as datetime"),
            ])
            ->orderBy('devices.name')
            ->orderBy('apps.name')
            ->orderByDesc('digital_transactions.created_at')
            ->get()
            ->groupBy('device_name')
            ->map(function ($appsGroup) {
                return $appsGroup
                    ->groupBy('app_name')
                    ->map(function ($transactions, $appName) {
                        $appId = $transactions->first()->app_id ?? null;
                        return [
                            'name' => $appName,
                            'app_id' => $appId,
                            'open' => false,
                            'transactions' => $transactions->map(function ($t) {
                                return [
                                    'name' => $t->product_name,
                                    'qty' => $t->qty,
                                    'amount' => $t->amount,
                                    'datetime' => $t->datetime,
                                    'category_id' => $t->digital_category_id,
                                ];
                            })->values(),
                            'total' => $transactions->sum('amount'),
                        ];
                    });
            });

        /**
         * ========== TOTAL BARANG ==========
         */
        $barangTotal = DB::table('detail_transaction')
            ->join('transactions', 'transactions.id', '=', 'detail_transaction.transaction_id')
            ->where('transactions.outlet_id', $outletId)
            ->whereNull('transactions.deleted_at')
            ->whereBetween('transactions.created_at', [$from, $to])
            ->sum('detail_transaction.subtotal');

        /**
         * ========== DIGITAL TOTAL PER APP ==========
         */
        $digitalPerApp = DB::table('digital_transactions')
            ->join('apps', 'apps.id', '=', 'digital_transactions.app_id')
            ->where('digital_transactions.outlet_id', $outletId)
            ->whereBetween('digital_transactions.created_at', [$from, $to])
            ->whereNotIn('digital_transactions.digital_product_id', array_merge($transferProducts, $tarikProducts))
            ->whereNull('digital_transactions.deleted_at')
            ->select('apps.name', DB::raw('SUM(digital_transactions.subtotal) as total'))
            ->groupBy('apps.name')
            ->orderByDesc('total')
            ->get();

        /**
         * ========== TF & TARIK PER APP ==========
         */
        $tfTarikByApp = DB::table('digital_transactions')
            ->where('digital_transactions.outlet_id', $outletId)
            ->whereNull('digital_transactions.deleted_at')
            ->whereBetween('digital_transactions.created_at', [$from, $to])
            ->select(
                'app_id',
                DB::raw("SUM(CASE WHEN digital_product_id IN (" . implode(",", $transferProducts) . ") THEN subtotal ELSE 0 END) as total_tf"),
                DB::raw("SUM(CASE WHEN digital_product_id IN (" . implode(",", $tarikProducts) . ") THEN subtotal ELSE 0 END) as total_tarik")
            )
            ->groupBy('app_id')
            ->get()
            ->mapWithKeys(function ($row) {
                return [
                    $row->app_id => [
                        'tf' => (int) $row->total_tf,
                        'tarik' => (int) $row->total_tarik,
                    ],
                ];
            });

        /**
         * ========== UTANG ==========
         */
        $utangFisik = DB::table('transactions')
            ->join('customers', 'customers.id', '=', 'transactions.customer_id')
            ->where('transactions.outlet_id', $outletId)
            ->whereBetween(DB::raw('DATE(transactions.created_at)'), [$from, $to])
            ->whereNotNull('transactions.customer_id')
            ->whereNull('transactions.paid_at')
            ->whereNull('transactions.deleted_at')
            ->select('customers.name', 'transactions.subtotal')
            ->get();

        $utangDigital = DB::table('digital_transactions')
            ->join('customers', 'customers.id', '=', 'digital_transactions.customer_id')
            ->where('digital_transactions.outlet_id', $outletId)
            ->whereBetween(DB::raw('DATE(digital_transactions.created_at)'), [$from, $to])
            ->whereNotNull('digital_transactions.customer_id')
            ->whereNull('digital_transactions.paid_at')
            ->whereNull('digital_transactions.deleted_at') // 🔥 WAJIB
            ->select('customers.name', 'digital_transactions.subtotal')
            ->get();

        $utangList = $utangFisik
            ->merge($utangDigital)
            ->groupBy('name')
            ->map(fn($items) => [
                'name' => $items->first()->name,
                'subtotal' => $items->sum('subtotal'),
            ])
            ->values();

        /**
         * ========== PEMBAYARAN UTANG (paid_at) ==========
         */

        $pembayaranUtangFisik = DB::table('transactions')
            ->join('customers', 'customers.id', '=', 'transactions.customer_id')
            ->where('transactions.outlet_id', $outletId)
            ->whereNotNull('transactions.paid_at')
            ->whereBetween('transactions.paid_at', [$from, $to])
            ->whereNull('transactions.deleted_at')
            ->whereRaw('DATE(transactions.created_at) <> DATE(transactions.paid_at)')
            ->select('customers.name', 'transactions.subtotal', 'transactions.created_at', 'transactions.paid_at')
            ->get();

        $pembayaranUtangDigital = DB::table('digital_transactions')
            ->join('customers', 'customers.id', '=', 'digital_transactions.customer_id')
            ->where('digital_transactions.outlet_id', $outletId)
            ->whereNotNull('digital_transactions.paid_at')
            ->whereBetween('digital_transactions.paid_at', [$from, $to])
            ->whereNull('digital_transactions.deleted_at')
            ->whereRaw('DATE(digital_transactions.created_at) <> DATE(digital_transactions.paid_at)')
            ->select('customers.name', 'digital_transactions.subtotal', 'digital_transactions.created_at', 'digital_transactions.paid_at')
            ->get();

        $pembayaranUtang = $pembayaranUtangFisik
            ->merge($pembayaranUtangDigital)
            ->groupBy('name')
            ->map(function ($items) {
                return [
                    'name' => $items->first()->name,
                    'subtotal' => $items->sum('subtotal'),
                ];
            })
            ->values();

        $totalTransfer = collect($tfTarikByApp)
            ->sum(fn($item) => $item['tf'] ?? 0);

        $totalTarik = collect($tfTarikByApp)
            ->sum(fn($item) => $item['tarik'] ?? 0);

        /**
         * ========== FINAL ==========
         */
        return [
            'categories' => $categorySummary,
            'productTransactions' => $productTransactions,
            'digitalTransactions' => $digitalTransactions,
            'barangTotal' => $barangTotal,
            'digitalPerApp' => $digitalPerApp,
            'utangList' => $utangList,
            'pembayaranUtang' => $pembayaranUtang,
            'totalPembayaranUtang' => $pembayaranUtang->sum('subtotal'),
            'tfTarikByApp' => $tfTarikByApp,
            'totalTransfer' => $totalTransfer,
            'totalTarik' => $totalTarik,
            'empty' => (
                $categorySummary->isEmpty()
                && $productTransactions->isEmpty()
                && $digitalTransactions->isEmpty()
                && $digitalPerApp->isEmpty()
                && $utangList->isEmpty()
            ),
        ];
    }

    public function deleteTransaction($id)
    {
        try {
            $transaction = \App\Models\Transaction::withTrashed()
                ->with(['details.product.attributeValues'])
                ->findOrFail($id);

            $detailsData = [];

            // 🧩 Kembalikan stok untuk setiap detail transaksi
            if ($transaction->details()->exists()) {
                foreach ($transaction->details as $detail) {

                    $attr = $detail->product->attributeValues->first();

                    if ($attr) {
                        // Tambah stok kembali
                        $attr->increment('stok', $detail->qty);
                        $attr->update(['last_restock_date' => now()]);

                        // Catat ke inventory history
                        \App\Models\InventoryHistory::create([
                            'product_id' => $detail->product_id,
                            'product_attribute_value_id' => $attr->id,
                            'type' => 'IN',
                            'pcs' => $detail->qty,
                            'keterangan' => 'RETUR: Pembatalan transaksi ' . $transaction->nomor_nota,
                            'outlet_id' => \Illuminate\Support\Facades\Auth::user()->outlet_id,
                        ]);

                        // Kirim data ke frontend
                        $detailsData[] = [
                            'product_id' => $detail->product_id,
                            'product_attribute_value_id' => $attr->id,
                            'qty' => $detail->qty,
                        ];
                    }
                }

                // Soft delete semua detail
                $transaction->details()->delete();
            }

            // Soft delete transaksi utama
            $transaction->delete();

            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil dihapus dan stok dikembalikan.',
                'details' => $detailsData,
            ]);
        } catch (\Throwable $e) {

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus transaksi.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
