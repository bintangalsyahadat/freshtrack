<?php

namespace App\Http\Controllers;

use App\Models\DeviceLog;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Validator;

class DeviceLogController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $deviceLogs = DeviceLog::with('device')->get();
            return response()->json([
                'status' => 'success',
                'message' => 'Device logs retrieved successfully',
                'data' => $deviceLogs
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve device logs',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display a listing of the resource based on device id.
     */
    public function indexByDevice($deviceId)
    {
        try {
            $device = \App\Models\Device::find($deviceId);

            if (!$device) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Device not found',
                    'data' => null
                ], 404);
            }

            $deviceLogs = DeviceLog::with('device')->where('device_id', $deviceId)->get();

            return response()->json([
                'status' => 'success',
                'message' => 'Device logs retrieved successfully',
                'data' => $deviceLogs
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve device logs',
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
            'device_id' => 'required|exists:devices,id',
            'temperature' => 'required|numeric',
            'humidity' => 'required|numeric',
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

            $deviceLog = DeviceLog::create($validated);

            return response()->json([
                'status' => 'success',
                'message' => 'Device log created successfully',
                'data' => $deviceLog
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create device log',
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
            $deviceLog = DeviceLog::with('device')->find($id);

            if (!$deviceLog) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Device log not found',
                    'data' => null
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Device log retrieved successfully',
                'data' => $deviceLog
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve device log',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    // public function update(Request $request, $id)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'device_id' => 'sometimes|exists:devices,id',
    //         'temperature' => 'sometimes|numeric',
    //         'humidity' => 'sometimes|numeric',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => 'Validation error',
    //             'errors' => $validator->errors()
    //         ], 422);
    //     }

    //     try {
    //         $deviceLog = DeviceLog::find($id);

    //         if (!$deviceLog) {
    //             return response()->json([
    //                 'status' => 'error',
    //                 'message' => 'Device log not found',
    //                 'data' => null
    //             ], 404);
    //         }

    //         $validated = $validator->validated();

    //         $deviceLog->update($validated);

    //         return response()->json([
    //             'status' => 'success',
    //             'message' => 'Device log updated successfully',
    //             'data' => $deviceLog
    //         ], 200);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => 'Failed to update device log',
    //             'error' => $e->getMessage()
    //         ], 500);
    //     }
    // }

    /**
     * Remove the specified resource from storage.
     */
    // public function destroy($id)
    // {
    //     try {
    //         $deviceLog = DeviceLog::find($id);

    //         if (!$deviceLog) {
    //             return response()->json([
    //                 'status' => 'error',
    //                 'message' => 'Device log not found',
    //                 'data' => null
    //             ], 404);
    //         }

    //         $deviceLog->delete();

    //         return response()->json([
    //             'status' => 'success',
    //             'message' => 'Device log deleted successfully',
    //             'data' => null
    //         ], 200);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => 'Failed to delete device log',
    //             'error' => $e->getMessage()
    //         ], 500);
    //     }
    // }
}
