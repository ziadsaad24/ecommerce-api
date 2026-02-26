<?php

namespace App\Http\Controllers\Api\Auth;
use App\Http\Controllers\Controller;
use App\Models\Cart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        //get auth user
        $user = $request->user();
        $cartItems = Cart::with('product')->where('user_id', $user->id)->get();
        $total= $cartItems->sum(function($item){
            return $item->product->price * $item->quantity;
        });
        return response()->json([
            'success' => true,
            'message' => 'Cart items retrieved successfully',
            'data' => $cartItems,
            'total' => $total,
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    //Add new item to cart
    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);
        $cartItem = Cart::where('user_id', $user->id)->where('product_id', $data['product_id'])->first();
        if ($cartItem) {
            $cartItem->quantity += $data['quantity'];
            $cartItem->save();
            return response()->json([
                'success' => true,
                'message' => 'Cart item updated successfully',
                'data' => $cartItem,
            ], 200);
        } else {
            $cartItem = Cart::create([
                'user_id' => $user->id,
                'product_id' => $data['product_id'],
                'quantity' => $data['quantity'],
            ]);
        }
        return response()->json([
            'success' => true,
            'message' => 'Cart item added successfully',
            'data' => $cartItem,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Cart $cart)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Cart $cart)
    {
        $data = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);
        $cart->quantity = $data['quantity'];
        $cart->save();
        return response()->json([
            'success' => true,
            'message' => 'Cart item updated successfully',
            'data' => $cart,
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Cart $cart)
    {
        $cart->delete();
        return response()->json([
            'success' => true,
            'message' => 'Cart item deleted successfully',
        ], 200);
    }
}
