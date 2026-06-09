<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use App\Models\Customer;
use App\Models\Location;
use Carbon\Carbon;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Auth;

class TransactionController extends Controller
{
    private $order_model;

    public function __construct(Order $order_model)
    {
        $this->order_model = $order_model;
    }

    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        $search = $request->input('search');
        $sortBy = $request->input('sort_by');
        $sortDirection = $request->input('sort_direction', 'asc');
    
        $query = $this->order_model->with('items')->search($search);
    
        // Define allowed sort columns
        $allowedSorts = ['zeoniq_ref_id', 'loc_code', 'customer_name', 'order_type_code', 'status_flag', 'total_amount', 'order_time'];
    
        if ($sortBy && in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortDirection);
        } else {
            // Default sort: id descending
            $query->orderBy('id', 'desc');
        }
    
        // Date range filter
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $start = Carbon::parse($request->input('start_date'))->startOfDay();
            $end = Carbon::parse($request->input('end_date'))->endOfDay();
            $query->whereBetween('order_time', [$start, $end]);
        }
    
        // Paginate or get all
        $orders = ($perPage == -1)
            ? $query->get()
            : $query->paginate($perPage)->appends($request->all());
    
        return view('admin.pages.transaction.index', compact('orders', 'perPage'));
    }      

    public function show($id)
    {
        $order = Order::with('items')->findOrFail($id);
        return view('admin.pages.transaction.show', compact('order'));
    }

    public function orderHistory(Request $request)
    {
        $customer = Customer::findOrFail($request->customer_id);
        $orders = $customer->orders()->with('items')->orderBy('created_at', 'desc')->get();

        foreach ($orders as $order) {
            $location = Location::where('loc_code', $order->loc_code)->first();
            $order->loc_name = $location->name;
            $order->loc_address = $location->address;
        }

        return response()->json([
            'status' =>'success',
            'message' => 'Order history retrieved successfully',
            'data' => $orders
        ], 200);
    }

    public function orderDetails(Request $request)
    {
        $order = Order::where('user_id', $request->customer_id)->where('id', $request->order_id)->first();
        $order->load('items');

        $location = Location::where('loc_code', $order->loc_code)->first();

        $order->loc_name = $location->name;
        $order->loc_address = $location->address;
        
        // Transform items to include item_discount_code
        $transformedItems = $order->items->map(function ($item) {
            // Get item discount amount directly from database field
            $itemDiscount = $item->item_discount_amount ?? 0;
            
            // Get voucher code used for this item from voucher redemption
            $itemVoucherRedemption = $item->getItemVoucherRedemption();
            $itemDiscountCode = null;
            
            if ($itemVoucherRedemption) {
                $itemDiscountCode = $itemVoucherRedemption->voucher->code ?? null;
            }
            
            // If no item discount, don't show the code
            if ($itemDiscount == 0) {
                $itemDiscountCode = null;
            }
            
            // Convert item to array and add the discount code
            $itemArray = $item->toArray();
            $itemArray['net_amount'] = $item->net_amount - ($itemDiscount + $item->discount_amount);
            $itemArray['item_discount'] = $itemDiscount;
            $itemArray['item_discount_code'] = $itemDiscountCode;
            
            return $itemArray;
        });
        
        // Replace the items with transformed items
        $orderArray = $order->toArray();
        $orderArray['items'] = $transformedItems;

        return response()->json([
            'status' => 'success',
            'message' => 'Order details retrieved successfully',
            'data' => $orderArray
        ], 200);
    }    
    public function exportOldOrdersCsv(Request $request)
    {
        $start = Carbon::parse($request->input('start_date'))->startOfDay();
        $end = Carbon::parse($request->input('end_date'))->endOfDay();
    
        $orders = Order::with('user')
            ->whereBetween('order_time', [$start, $end])
            ->get();
    
        $filename = 'orders_export_' . now()->format('Ymd_His') . '.csv';
    
        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];
    
        $columns = [
            'Date',
            'Zeoniq Reference #',
            'Koppiku Ref #',
            'Razorpay #',
            'Customer Name',
            'Mobile #',
            'Location',
            'Status',
            'Total Amount',
            'Net Sales'
        ];
    
        $callback = function () use ($orders, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
    
            foreach ($orders as $order) {
                fputcsv($file, [
                    Carbon::parse($order->order_time)->format('Y-m-d h:i a'),
                    $order->zeoniq_ref_id,
                    $order->order_ref_id,
                    $order->razorpay_ref_id,
                    $order->customer_name,
                    $order->customer_mobile,
                    $order->loc_code,
                    $order->status_flag,
                    $order->total_amount,
                    $order->subtotal,
                ]);
            }
    
            fclose($file);
        };
    
        return Response::stream($callback, 200, $headers);
    }
    public function exportOrdersCsv(Request $request)
    {
        $start = Carbon::parse($request->input('start_date'))->startOfDay();
        $end = Carbon::parse($request->input('end_date'))->endOfDay();
        $orders = Order::with('user')
            ->whereBetween('order_time', [$start, $end])
            ->get();

        $filename = 'orders_export_' . now()->format('Ymd_His') . '.csv';

        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];
    
        $columns = [
            'Bill Line No.',
            'Business Date',
            'Zeoniq Reference #',
            'Koppiku Ref #',
            'Razorpay #',
            'Outlet',
            'Item',
            'Code',
            'Order Start Time',
            'Bill No.',
            'Gross Amount Excl.',
            'Discount',
            'Net Sales',
            'Tax',
            'Charge',
            'Gross Sales (All Incl.)',
            'Net Sales (With Charges)',
            'Item Qty',
            'Parent Item',
            'Parent Code',
            'Parent Bill Line No.',
            'Inventory Cost',
            'Std. Cost',
            'Point Awarded',
            'Point Redeemed',
        ];
    
        $callback = function () use ($columns, $start, $end, $orders) {
            $file = fopen('php://output', 'w');

            $user = Auth::user();
            $name = $user->name;
            $email = $user->email;
            // A1 Title
            fputcsv($file, ['Sales Details Listing']);
    
            // A3 Printed By
            fputcsv($file, ["Printed By: {$name} ({$email})"]);
    
            // A4 Printed On - today's date
            fputcsv($file, ['Printed On: ' . now()->format('d/m/Y h:i a')]);
            
            // A5 Filters
            fputcsv($file, ["Filters: (((Business Date from {$start->format('d/m/Y')} to {$end->format('d/m/Y')}) and Status equal to Active and Sales Mode not equal to Non-sale) and Voided equal to No)"]);
    
            // Blank line (optional)
            fputcsv($file, []);
    
            // Output the table header
            fputcsv($file, $columns);
    
            // Example data — replace this with your actual data
            $dataRows = [];

            $count = 0;
            foreach ($orders as $order) {
                $countItem = 0;
                $count += 1;
                foreach($order->items as $item) {
                    $countItem += 1;
                    array_push($dataRows, [
                        $countItem > 1 ? '' : $count, //Bill Line No
                        $countItem > 1 ? '' : Carbon::parse($order->order_time)->format('Y-m-d'), //Business Date
                        $countItem > 1 ? '' : $order->zeoniq_ref_id, //Zeoniq Reference #
                        $countItem > 1 ? '' : $order->order_ref_id, //   Koppiku Ref #
                        $countItem > 1 ? '' : $order->razorpay_ref_id, //Razorpay #
                        $countItem > 1 ? '' : $order->loc_code, //Outlet
                        $item->line_desc, //Item
                        $item->item_code, // Code
                        Carbon::parse($order->order_time)->format('H:i:s'), //Order Start Time
                        $order->order_ref_id, //Bill No.
                        $item->unit_price * $item->quantity, //Gross Amount
                        $item->discount_amount ? $item->discount_amount : 0, // Discount
                        $item->net_amount, //Net Sales
                        $order->tax_amount, //Tax
                        $item->charge_amount, //Charge
                        ($item->unit_price * $item->quantity) + $order->tax_amount, //Gross Sales (All Incl)
                        $item->net_amount + $order->tax_amount, //Net Sales
                        $item->quantity, //Item Qty
                        '',// Parent Item
                        '',// Parent Code
                        '',// Parent Bill Line No.
                        '', //Inventory COst
                        '', //Std. Cost
                        $order->advcdo_earned_points / 100, // Point Awarded
                        '', // Point Redeemed
                    ]);
                    if($item->modifiers) {
                        foreach($item->modifiers as $modif) {
                            $mods = ' - ' . $modif['modifier_title'];
                            array_push($dataRows, [
                                '', //Bill Line No
                                '', //Business Date
                                '', //Zeoniq Reference #
                                '', //   Koppiku Ref #
                                '', //Razorpay #
                                '', //Outlet
                                strval($mods), //Item
                                $modif['modifier_code'], // Code
                                '', //Order Start Time
                                '', //Bill No.
                                $modif['price'] ? $modif['price'] : 0, //Gross Amount
                                0, // Discount
                                $modif['price'] ? $modif['price'] : 0, //Net Sales
                                '', //Tax
                                0, //Charge
                                0, //Gross Sales (All Incl)
                                0, //Net Sales
                                '', //Item Qty
                                $item->line_desc,// Parent Item
                                $item->item_code,// Parent Code
                                $count,// Parent Bill Line No.
                                '', //Inventory COst
                                '', //Std. Cost
                                '', // Point Awarded
                                '', // Point Redeemed
                            ]);
                        }
                    }
                }
            }
            foreach ($dataRows as $row) {
                fputcsv($file, $row);
            }
            fclose($file);
        };
    
        return response()->stream($callback, 200, $headers);
    }
}