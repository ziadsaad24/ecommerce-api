<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Str;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // cache for 5 min to reduce database load, we can also use cache tags to clear cache when product is created, updated or deleted, but for now we will cache for 5 min and return the products with is_active and stock status so that frontend can filter accordingly
        $products = Cache::remember('products',300,function(){
            return Product::with('categories')->get();
        });// get only active products with global scope, we can add query parameter to filter active products only, but for now we will return all products with is_active and stock status so that frontend can filter accordingly

        // $products =Product::withoutGlobalScope('active')->get(); // get all products without global scope to show both active and inactive products, we can filter in frontend for active products only or we can add query parameter to filter active products only, but for now we will return all products with is_active and stock status so that frontend can filter accordingly
        // is active and in stock
        // $products = Product::priceRange(10, 100)->get(); // get products in price range of 10 to 100, we can add query parameter to filter products in price range, but for now we will return all products with is_active and stock status so that frontend can filter accordingly
        return response()->json([
            'success' => true,
            'message' => 'Products retrieved successfully',
            'data' => $products,
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'slug' => 'required|string|max:255|unique:products',
            'price' => 'required|numeric|min:0',
            'stock' => 'integer|min:0',
            'sku' => 'required|string|max:100|unique:products,sku',
            'is_active' => 'boolean',
            'categories' => 'array',
            'categories.*' => 'exists:categories,id',
            'image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048', // validate image file, we can also validate image url if we are storing image url in the database, but for now we will validate image file and store the image url in the database
        ]);
        if($request->hasFile('image')){
            $imagePath = $request->file('image')->storeAs('products',$data['slug'], 'public'); // store image in public disk, we can also store image in local disk and use storage facade to get the image url, but for now we will store image in public disk and return the image url stored in the database
            $data['image'] = $imagePath; // store the image path in the database, we can also store the image url in the database, but for now we will store the image path in the database and use storage facade to get the image url
        }
        $product = Product::create($data);
        if (isset($data['categories'])) {
            $product->categories()->attach($data['categories']);
        }
        $product->load('categories');
        Cache::forget('products'); // Cache clear when new product is created 
        return response()->json([
            'success' => true,
            'message' => 'Product created successfully',
            'data' => $product,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product)
    { 
        $productCached=Cache::remember(('product_'.$product->id),300,function() use ($product){
            return $product->load('categories');
        }); // cache for 5 min to reduce database load, we can also use cache tags to clear cache when product is updated or deleted, but for now we will cache for 5 min and return the product with is_active and stock status so that frontend can filter accordingly
        return response()->json([
            'success' => true,
            'message' => 'Product retrieved successfully',
            'data' => $productCached,
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'slug' => 'sometimes|required|string|max:255|unique:products,slug,'.$product->id,
            'price' => 'sometimes|required|numeric|min:0',
            'stock' => 'sometimes|integer|min:0',
            'sku' => 'sometimes|required|string|max:100|unique:products,sku,'.$product->id,
            'is_active' => 'boolean',
            'categories' => 'array',
            'categories.*' => 'exists:categories,id',
            'image' => 'sometimes|nullable|image|mimes:jpeg,png,jpg|max:2048', // validate image file, we can also validate image url if we are storing image url in the database, but for now we will validate image file and store the image url in the database
        ]);
    if($request->hasFile('image')) {
        $imagePath = $request->file('image')->storeAs('products', $data['slug'] ?? $product->slug, 'public'); 
        $data['image'] = $imagePath;
    }
        // Generate slug from name if name is provided but slug is not
        if ($request->has('name') && ! $request->has('slug')) {
            $data['slug'] = Str::slug($data['name']);
        }

        $product->update($data);

        if ($request->has('categories')) {
            $product->categories()->sync($data['categories']);
        }

        $product->load('categories');
        Cache::forget('products'); // Cache clear when product is updated
        Cache::forget('product_'.$product->id); // Cache clear when product is updated
        return response()->json([
            'success' => true,
            'message' => 'Product updated successfully',
            'data' => $product,
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product)
    {
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }
        Cache::forget('products'); // Cache clear when product is deleted
        Cache::forget('product_'.$product->id); // Cache clear when product is deleted
        $product->delete();
      
        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully',
        ], 200);
    }

    // filter products by price range , name , description
    public function filter(Request $request)
    {
        $products = Product::query()->when($request->price_min, fn ($query) => $query->where('price', '>=', $request->price_min))
            ->when($request->price_max, fn ($query) => $query->where('price', '<=', $request->price_max))
            ->when($request->q, function ($query) use ($request) {
                $query->where('name', 'like', '%'.$request->q.'%')
                    ->orWhere('description', 'like', '%'.$request->q.'%');
            })->get();

        return response()->json([
            'success' => true,
            'message' => 'Products filtered successfully',
            'data' => $products,
        ], 200);
    }
}
