<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use DB;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    //checkout process
    public function checkout(Request $request){
        $request->validate([
            'shipping_name' => 'required|string|max:255',
            'shipping_address' => 'required|string|max:255',
            'shipping_city' => 'required|string|max:255',
            'shipping_state' => 'required|string|max:255',
            'shipping_zip' => 'required|string|max:20',
            'shipping_country' => 'required|string|max:255',
            'shipping_phone' => 'required|string|max:20',
            'payment_method' => 'required|in:credit_card,paypal',
            'notes' => 'nullable|string',
        ]);
        $user = $request->user();
        $cartItems = Cart::where('user_id', $user->id)->with('product')->get();
        if($cartItems->isEmpty()){
            return response()->json([
                'success' => false,
                'message' => 'Cart is empty',
            ], 400);
        }
        $subtotal =0;
        $items = [];
        foreach($cartItems as $item){
           $product = $item->product;
           //check if product is available
           if(!$product->is_active){
            return response()->json([
                'success' => false,
                'message' => "Product {$product->name} is not available",
            ], 400);
           }
           //check if product has enough stock
           if($product->stock < $item->quantity){
            return response()->json([
                'success' => false,
                'message' => "Product {$product->name} does not have enough stock",
            ], 400);
           }
           $itemSubtotal = round($product->price * $item->quantity, 2);
           $subtotal += $itemSubtotal;
           $items[] = [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'price' => $product->price,
            'quantity' => $item->quantity,
            'subtotal' => $itemSubtotal,
           ];
           //tax and shipping cost
            $tax = round($subtotal * 0.08, 2); // 8% tax
            $shippingCost = 5.00; // flat shipping cost
            $total = round($subtotal + $tax + $shippingCost, 2);
            DB::beginTransaction();
            try{
                $order = new Order([
                    'user_id' => $user->id,
                    'status' => 'pending',
                    'shipping_name' => $request->shipping_name,
                    'shipping_address' => $request->shipping_address,
                    'shipping_city' => $request->shipping_city,
                    'shipping_state' => $request->shipping_state,
                    'shipping_zip' => $request->shipping_zip,
                    'shipping_country' => $request->shipping_country,
                    'shipping_phone' => $request->shipping_phone,
                    'subtotal' => $subtotal,
                    'tax' => $tax,
                    'shipping_cost' => $shippingCost,
                    'total' => $total,
                    'payment_method' => $request->payment_method,
                    'payment_status' => 'pending',
                    'order_number' => Order::generateOrderNumber(),
                    'notes' => $request->notes,
                 ]);
                $order->save();
                //save order items
                foreach($items as $item){
                    $order->items()->create($item);
                    //reduce product stock
                    Product::where('id', $item['product_id'])->decrement('stock', $item['quantity']);

            }
                //clear user's cart
                Cart::where('user_id', $user->id)->each(function($cartItem){
                    $cartItem->delete();
                });
                DB::commit();
                return response()->json([
                    'success' => true,
                    'message' => 'Order placed successfully',
                    'data' => $order->load('items'),
                ], 201);
            }
            catch(\Exception $e){
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Checkout failed: '.$e->getMessage(),
                ], 500);
            }
        }
        return response()->json([
            'success' => true,
            'message' => 'Order Placed completed successfully',
        ], 201);
    }
    //simulate index method to return a list of oreder called orderhistory
    public function orderHistory(Request $request){
        $user =$request->user();
        $orders = $user->orders()->with('items')->get(); 
        return response()->json([ 
            'success' => true, 
            'message' => 'Order history retrieved successfully', 
            'data' => $orders, 
            ], 200);
    }
    //simulate show method to return a single order details called orderDetails public function orderDetails(Request $request, Order $order){ $user = $request->user(); if($order->user_id !== $user->id){ return response()->json([ 'success' => false, 'message' => 'Unauthorized', ], 403); } return response()->json([ 'success' => true, 'message' => 'Order details retrieved successfully', 'data' => $order->load('items'), ], 200); }
    public function orderDetails(Request $request,$id){
        $user = $request->user();
        $order= $user->orders()->with('items')->find($id);
        if(!$order){
            return response()->json([
                 'success' => false, 
                 'message' => 'Order not found',
                  ], 404);
          }
            return response()->json([
                 'success' => true,
                  'message' => 'Order details retrieved successfully',
                   'data' => $order 
            ], 200);
        }
    }

