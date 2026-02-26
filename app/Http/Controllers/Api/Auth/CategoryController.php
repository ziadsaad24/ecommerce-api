<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Str;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $categories = Category::all();

        return response()->json([
            'status' => true,
            'message' => 'Categories retrieved successfully',
            'data' => $categories,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // validate request
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:categories',
            'description' => 'nullable|string',
            'is_active' => 'nullable|boolean',
            'parent_id' => 'nullable|exists:categories,id',
        ]);
        $slug = Str::slug($request->name, '-');
        // check if slug already exists
        $count = Category::where('slug', $slug)->count();
        if ($count > 0) {
            $slug = $slug.'-'.($count + 1);
        }
        $category = Category::create([
            'name' => $request->name,
            'slug' => $slug,
            'description' => $request->description,
            'is_active' => $request->is_active ?? true,
            'parent_id' => $request->parent_id,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Category created successfully',
            'data' => $category,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Category $category)
    {
        $category->load('parent', 'children');

        return response()->json([
            'status' => true,
            'message' => 'Category retrieved successfully',
            'data' => $category,
        ], 200);
    }

    /**
     * Show the form for editing the specified resource.
     */

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Category $category)
    {
        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'slug' => 'sometimes|required|string|max:255|unique:categories,slug,'.$category->id,
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'parent_id' => 'nullable|exists:categories,id',
        ]);
        if ($request->has('name') && $request->name !== $category->name) {
            $category->name = $request->name;
            $slug = Str::slug($request->name, '-');
            // check if slug already exists
            $count = Category::where('slug', $slug)->where('id', '!=', $category->id)->count();
            if ($count > 0) {
                $slug = $slug.'-'.($count + 1);
            }
            $category->slug = $slug;
        }
        if ($request->has('description')) {
            $category->description = $request->description;
        }
        if ($request->has('is_active')) {
            $category->is_active = $request->is_active;
        }
        if ($request->has('parent_id') && $request->parent_id !== $category->parent_id) {
            $category->parent_id = $request->parent_id;
        }
        $category->save();

        return response()->json([
            'status' => true,
            'message' => 'Category updated successfully',
            'data' => $category,
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Category $category)
    {
        foreach ($category->children as $child) {
            $child->parent_id = $category->parent_id; // set parent_id of child categories to parent_id of deleted category
            $child->save();
        }
        $category->delete();

        return response()->json([
            'status' => true,
            'message' => 'Category deleted successfully',
        ], 200);
    }

    public function products(Category $category)
    {
        $category->load('products');

        return response()->json([
            'status' => true,
            'message' => 'Products of category retrieved successfully',
            'data' => $category->products,
        ], 200);
    }
}
