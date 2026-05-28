<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{

    public function index()
    {
        $orders = Order::with([
            'restaurantTable',
            'items.menu.category'
        ])
            ->latest()
            ->get();

        $formattedOrders = $orders->map(function ($order) {
            return [
                'id' => $order->id,
                'order_code' => $order->order_code,
                'table_number' => $order->restaurantTable->table_number,
                'customer_name' => $order->customer_name,
                'status' => $order->status,
                'ordered_at' => $order->ordered_at?->format('d-m-Y H:i:s'),
                'total_items' => $order->items->sum('quantity'),
                'notes' => $order->notes,
                'items' => $order->items->map(function ($item) {
                    return [
                        'menu_name' => $item->menu->name,
                        'category' => $item->menu->category?->name,
                        'quantity' => $item->quantity,
                        'notes' => $item->notes
                    ];
                })

            ];
        })->values();

        return response()->json([
            'success' => true,
            'message' => 'List order',
            'data' => $formattedOrders
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'table_id' => 'required|exists:restaurant_tables,id',
            'items' => 'required|array|min:1',
            'items.*.menu_id' => 'required|exists:menus,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);


        DB::beginTransaction();

        try {
            $totalPrice = 0;

            $order = Order::create([
                'table_id' => $request->table_id,
                'customer_name' => $request->customer_name,
                'order_code' => 'ORD-' . strtoupper(Str::random(6)),
                'status' => 'pending',
                'ordered_at' => now(),
            ]);

            foreach ($request->items as $item) {
                $menu = Menu::find($item['menu_id']);

                if (!$menu->is_available) {
                    return response()->json([
                        'success' => false,
                        'message' => $menu->name . ' tidak tersedia.'
                    ], 400);
                }

                if ($menu->stock < $item['quantity']) {
                    return response()->json(
                        [
                            'success' => false,
                            'message' => 'Stock ' . $menu->name . ' tidak cukup'
                        ],
                        400
                    );
                }

                $subtotal = $menu->price * $item['quantity'];
                $totalPrice += $subtotal;

                OrderItem::create([
                    'order_id' => $order->id,
                    'menu_id' => $menu->id,
                    'quantity' => $item['quantity'],
                    'price' => $menu->price,
                    'subtotal' => $subtotal,
                ]);

                $menu->decrement('stock', $item['quantity']);
            }

            $order->update([
                'total_price' => $totalPrice
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Order berhasil dibuat',
                'data' => $order->load('items.menu')
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
