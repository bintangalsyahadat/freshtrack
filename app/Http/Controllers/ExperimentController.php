<?php

namespace App\Http\Controllers;

use App\Models\Experiment;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Validator;

class ExperimentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $experiments = Experiment::with('product')->get();
            return response()->json([
                'status' => 'success',
                'message' => 'Experiments retrieved successfully',
                'data' => $experiments
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve experiments',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',
            'avg_temperature' => 'required|numeric',
            'avg_humidity' => 'required|numeric',
            'actual_shelf_life_hours' => 'required|integer|min:0',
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

            $experiment = Experiment::create($validated);

            return response()->json([
                'status' => 'success',
                'message' => 'Experiment created successfully',
                'data' => $experiment
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create experiment',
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
            $experiment = Experiment::with('product')->find($id);

            if (!$experiment) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Experiment not found',
                    'data' => null
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Experiment retrieved successfully',
                'data' => $experiment
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve experiment',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'sometimes|exists:products,id',
            'avg_temperature' => 'sometimes|numeric',
            'avg_humidity' => 'sometimes|numeric',
            'actual_shelf_life_hours' => 'sometimes|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $experiment = Experiment::find($id);

            if (!$experiment) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Experiment not found',
                    'data' => null
                ], 404);
            }

            $validated = $validator->validated();

            $experiment->update($validated);

            return response()->json([
                'status' => 'success',
                'message' => 'Experiment updated successfully',
                'data' => $experiment
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update experiment',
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
            $experiment = Experiment::find($id);

            if (!$experiment) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Experiment not found',
                    'data' => null
                ], 404);
            }

            $experiment->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Experiment deleted successfully',
                'data' => null
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete experiment',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
