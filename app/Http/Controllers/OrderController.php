<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderStoreRequest;
use App\Http\Requests\OrderUpdateRequest;
use App\Http\Requests\PageRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class OrderController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly OrderService $orders) {}

    public function store(OrderStoreRequest $request)
    {
        $order = $this->orders->create($request->validated(), $request->user('sanctum'));

        return response()->json([
            'message' => 'Operation Completed Successfully',
            'order' => OrderResource::make($order),
            'total_price' => $order->total_price,
        ]);
    }

    public function update(OrderUpdateRequest $request, Order $order)
    {
        $this->authorize('update', $order);

        return response()->json([
            'message' => 'Order updated successfully',
            'order' => OrderResource::make($this->orders->update($order, $request->validated('products'))),
        ]);
    }

    public function destroy(Order $order)
    {
        $this->authorize('delete', $order);
        $this->orders->delete($order);

        return response()->json(['message' => 'Order deleted successfully']);
    }

    public function index(PageRequest $request)
    {
        $this->authorize('viewAny', Order::class);

        $page = $request->pageOf(Order::with('items.product'));
        $orders = $page->getCollection();

        return response()->json([
            'message' => 'success',
            'meta' => $request->metadata($page), 'orders' => OrderResource::collection($orders),
        ]);
    }

    public function getAllOrdersInDifferentSituations(PageRequest $request)
    {
        $this->authorize('viewAny', Order::class);

        $page = $request->pageOf(Order::withTrashed()
            ->with([
                'items' => function ($q) {
                    $q->withTrashed();   // مهم جداً
                },
                'items.product',
            ])
        );
        $orders = $page->getCollection()->map(function ($order) {
            return [
                'order_id' => $order->id,
                'is_deleted' => $order->trashed(),

                'items' => $order->items->map(function ($item) {
                    return [
                        'product_id' => $item->product_id,
                        'name' => $item->name,
                        'price' => $item->price,
                        'quantity' => $item->quantity,
                        'is_deleted' => $item->trashed(), // إذا بدك تعرف إذا محذوف

                        'product' => $item->product ? [
                            'id' => $item->product->id,
                            'stock' => $item->product->stock,
                            'description' => $item->product->description,
                            'status' => $item->product->status,
                        ] : null,
                    ];
                }),
            ];
        });

        return response()->json([
            'message' => 'success',
            'meta' => $request->metadata($page), 'orders' => $orders,
        ]);
    }

    public function show(Order $order)
    {
        $this->authorize('view', $order);
        $order->load('items');

        return response()->json([
            'message' => 'success',
            'order' => OrderResource::make($order),
        ], 200);
    }
}
