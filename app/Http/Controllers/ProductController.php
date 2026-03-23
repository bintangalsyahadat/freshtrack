<?php

namespace App\Http\Controllers;

use App\Models\Experiment;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $products = Product::with('user')->get();
            return response()->json([
                'status' => 'success',
                'message' => 'Products retrieved successfully',
                'data' => $products
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve products',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'packaging_type' => 'required|in:vacuum,plastic',
            'weight_temp' => 'nullable|numeric',
            'weight_humidity' => 'nullable|numeric',
            'bias' => 'nullable|numeric',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $validated = $validator->validated();
            $validated['user_id'] = $request->user()->id;

            $product = Product::create($validated);

            return response()->json([
                'status' => 'success',
                'message' => 'Product created successfully',
                'data' => $product
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create product',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $product = Product::with('user')->find($id);

            if (!$product) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Product not found',
                    'data' => null
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Product retrieved successfully',
                'data' => $product
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve product',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'packaging_type' => 'sometimes|in:vacuum,plastic',
            'weight_temp' => 'nullable|numeric',
            'weight_humidity' => 'nullable|numeric',
            'bias' => 'nullable|numeric',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $product = Product::find($id);

            if (!$product) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Product not found',
                    'data' => null
                ], 404);
            }

            $validated = $validator->validated();
            $validated['user_id'] = $request->user()->id;

            $product->update($validated);

            return response()->json([
                'status' => 'success',
                'message' => 'Product updated successfully',
                'data' => $product
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update product',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Calibrate the product based on experiment data using AI service.
     */
    public function calibrate($id)
    {
        try {
            $product = Product::find($id);

            if (!$product) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Product not found',
                    'data' => null
                ], 404);
            }

            $experiments = Experiment::where('product_id', $product->id)->get();

            if ($experiments->count() < 5) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Not enough calibration data. Need at least 5 experiments.',
                    'data' => null
                ], 400);
            }

            $avgTemperatures = $experiments->pluck('avg_temperature')->toArray();
            $avgHumidities = $experiments->pluck('avg_humidity')->toArray();
            $actualShelfLifeHours = $experiments->pluck('actual_shelf_life_hours')->toArray();

            $response = Http::post('https://test-freshtrack-ai.vercel.app/train', [
                'avg_temperatures' => $avgTemperatures,
                'avg_humidities' => $avgHumidities,
                'actual_shelf_life_hours' => $actualShelfLifeHours
            ]);

            if ($response->successful()) {
                $responseData = $response->json();

                if (isset($responseData['status']) && $responseData['status'] === 'success') {
                    $product->bias = $responseData['bias'] ?? $product->bias;
                    $product->weight_temp = $responseData['weight_temperature'] ?? $product->weight_temp;
                    $product->weight_humidity = $responseData['weight_humidity'] ?? $product->weight_humidity;
                    $product->save();

                    return response()->json([
                        'status' => 'success',
                        'message' => 'Product calibrated successfully',
                        'data' => $product
                    ], 200);
                }
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to calibrate product from AI service',
                'data' => $response->json()
            ], 502);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to process calibration',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $product = Product::find($id);

            if (!$product) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Product not found',
                    'data' => null
                ], 404);
            }

            $product->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Product deleted successfully',
                'data' => null
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete product',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
