<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(): JsonResponse
    {
        $products = Product::query()
            ->latest()
            ->paginate(15);

        return response()->json($products);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $imagePath = null;

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        $product = Product::create([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'description' => $validated['description'] ?? null,
            'type' => $validated['type'],
            'price' => $validated['price'],
            'sale_price' => $validated['sale_price'] ?? null,
            'affiliate_url' => $validated['affiliate_url'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
            'image_path' => $imagePath,
        ]);

        return response()->json([
            'message' => 'Produto criado com sucesso.',
            'product' => $product,
        ], 201);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json([
            'product' => $product,
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $validated = $request->validated();

        if (($validated['remove_image'] ?? false) && $product->image_path) {
            Storage::disk('public')->delete($product->image_path);
            $product->image_path = null;
        }

        if ($request->hasFile('image')) {
            if ($product->image_path) {
                Storage::disk('public')->delete($product->image_path);
            }

            $product->image_path = $request->file('image')->store('products', 'public');
        }

        $product->fill([
            'name' => $validated['name'] ?? $product->name,
            'slug' => $validated['slug'] ?? $product->slug,
            'description' => array_key_exists('description', $validated) ? $validated['description'] : $product->description,
            'type' => $validated['type'] ?? $product->type,
            'price' => $validated['price'] ?? $product->price,
            'sale_price' => array_key_exists('sale_price', $validated) ? $validated['sale_price'] : $product->sale_price,
            'affiliate_url' => array_key_exists('affiliate_url', $validated) ? $validated['affiliate_url'] : $product->affiliate_url,
            'is_active' => array_key_exists('is_active', $validated) ? $validated['is_active'] : $product->is_active,
        ]);

        $product->save();

        return response()->json([
            'message' => 'Produto atualizado com sucesso.',
            'product' => $product->fresh(),
        ]);
    }

    public function destroy(Product $product): JsonResponse
    {
        if ($product->image_path) {
            Storage::disk('public')->delete($product->image_path);
        }

        $product->delete();

        return response()->json([
            'message' => 'Produto removido com sucesso.',
        ]);
    }
}