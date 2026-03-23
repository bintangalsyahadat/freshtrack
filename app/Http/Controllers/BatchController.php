<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\DeviceLog;
use App\Models\Experiment;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Validator;

class BatchController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $batches = Batch::with(['product', 'device'])->get();
            return response()->json([
                'status' => 'success',
                'message' => 'Batches retrieved successfully',
                'data' => $batches
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve batches',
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
            'qty' => 'required|integer|min:0',
            'status' => 'nullable|in:safe,sell_soon,unfit',
            'estimated_expiry' => 'nullable|date',
            'is_calibration' => 'nullable|boolean',
            'device_id' => 'required|exists:devices,id',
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

            if (empty($validated['status'])) {
                $validated['status'] = 'safe';
            }
            if (!isset($validated['is_calibration'])) {
                $validated['is_calibration'] = false;
            }

            // Generate sequence: BATCH/{device_id}/YYYY/MM/DD/{sequence}
            $today = now();
            // Count existing batches for this device today
            $count = Batch::where('device_id', $validated['device_id'])
                        ->whereDate('created_at', $today->toDateString())
                        ->count() + 1;
            
            $sequence = str_pad($count, 4, '0', STR_PAD_LEFT); // e.g. 0001
            $validated['batch_code'] = sprintf('BATCH/%d/%s/%s/%s/%s',
                $validated['device_id'],
                $today->format('Y'),
                $today->format('m'),
                $today->format('d'),
                $sequence
            );

            $batch = Batch::create($validated);

            return response()->json([
                'status' => 'success',
                'message' => 'Batch created successfully',
                'data' => $batch
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create batch',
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
            $batch = Batch::with(['product', 'device'])->find($id);

            if (!$batch) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Batch not found',
                    'data' => null
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Batch retrieved successfully',
                'data' => $batch
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve batch',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark a batch as unfit and optionally generate experiment data if calibrated.
     */
    public function markAsUnfit($id)
    {
        try {
            $batch = Batch::find($id);

            if (!$batch) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Batch not found',
                    'data' => null
                ], 404);
            }

            // Update status
            $batch->status = 'unfit';
            $batch->save();

            // Check if calibration
            if ($batch->is_calibration) {
                $now = now();
                
                // Query averages from device_logs
                $avgTemp = DeviceLog ::where('device_id', $batch->device_id)
                    ->whereBetween('created_at', [$batch->created_at, $now])
                    ->avg('temperature') ?? 0;

                $avgHum = DeviceLog::where('device_id', $batch->device_id)
                    ->whereBetween('created_at', [$batch->created_at, $now])
                    ->avg('humidity') ?? 0;

                // Calculate shelf life in hours
                $hoursDiff = $batch->created_at->diffInHours($now);

                // Create experiment
                Experiment::create([
                    'product_id' => $batch->product_id,
                    'avg_temperature' => $avgTemp,
                    'avg_humidity' => $avgHum,
                    'actual_shelf_life_hours' => $hoursDiff,
                ]);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Batch marked as unfit successfully',
                'data' => $batch
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to process batch update',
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
            'qty' => 'sometimes|integer|min:0',
            'status' => 'sometimes|in:safe,sell_soon,unfit',
            'estimated_expiry' => 'nullable|date',
            'is_calibration' => 'sometimes|boolean',
            'device_id' => 'sometimes|exists:devices,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $batch = Batch::find($id);

            if (!$batch) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Batch not found',
                    'data' => null
                ], 404);
            }

            $validated = $validator->validated();

            $batch->update($validated);

            return response()->json([
                'status' => 'success',
                'message' => 'Batch updated successfully',
                'data' => $batch
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update batch',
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
            $batch = Batch::find($id);

            if (!$batch) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Batch not found',
                    'data' => null
                ], 404);
            }

            $batch->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Batch deleted successfully',
                'data' => null
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete batch',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
