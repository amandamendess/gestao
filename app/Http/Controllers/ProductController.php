<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(): JsonResponse
    {
        $products = Product::all();
        return response()->json(['status' => 'ok', 'results' => $products]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'prod_name' => ['required', 'string', 'max:255'],
            'prod_price' => ['required', 'numeric'],
            'prod_status' => ['required', 'integer'],
            'prod_quantity' => ['required', 'integer', 'min:0'],
            'prod_description' => ['nullable', 'string'],
        ]);

        $data['usu_cod'] = (int) $request->user()->usu_cod;

        $product = Product::create($data);

        return response()->json(['status' => 'ok', 'result' => $product], 201);
    }

    public function show(int $prod_cod): JsonResponse
    {
        $product = Product::findOrFail($prod_cod);

        return response()->json(['status' => 'ok', 'result' => $product]);
    }

    public function update(Request $request, int $prod_cod): JsonResponse
    {
        $product = Product::findOrFail($prod_cod);

        $data = $request->validate([
            'prod_name' => ['sometimes', 'string', 'max:255'],
            'prod_description' => ['sometimes', 'string'],
            'prod_price' => ['sometimes', 'numeric'],
            'prod_status' => ['sometimes', 'integer'],
            'prod_quantity' => ['sometimes', 'integer', 'min:0'],
            'prod_date_created' => ['sometimes', 'nullable', 'date'],
        ]);

        $product->update($data);

        return response()->json(['status' => 'ok', 'result' => $product]);
    }

    public function destroy(int $prod_cod): JsonResponse
    {
        $product = Product::findOrFail($prod_cod);

        $product->delete();

        return response()->json(['status' => 'ok', 'message' => 'Produto excluído com sucesso']);
    }
}