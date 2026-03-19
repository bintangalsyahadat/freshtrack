<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Validator;

class DeviceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $devices = Device::with('user')->get();
            return response()->json([
                'status' => 'success',
                'message' => 'Devices retrieved successfully',
                'data' => $devices
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve devices',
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
            'name' => 'required|string|max:255',
            'device_token' => 'required|string|unique:devices,device_token|max:255',
            'status' => 'nullable|in:online,offline',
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

            if (empty($validated['status'])) {
                $validated['status'] = 'offline';
            }

            $device = Device::create($validated);

            return response()->json([
                'status' => 'success',
                'message' => 'Device created successfully',
                'data' => $device
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create device',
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
            $device = Device::with('user')->find($id);

            if (!$device) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Device not found',
                    'data' => null
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Device retrieved successfully',
                'data' => $device
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve device',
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
            'name' => 'sometimes|string|max:255',
            'device_token' => 'sometimes|string|max:255|unique:devices,device_token,' . $id,
            'status' => 'sometimes|in:online,offline',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $device = Device::find($id);

            if (!$device) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Device not found',
                    'data' => null
                ], 404);
            }

            $validated = $validator->validated();
            $validated['user_id'] = $request->user()->id;

            $device->update($validated);

            return response()->json([
                'status' => 'success',
                'message' => 'Device updated successfully',
                'data' => $device
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update device',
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
            $device = Device::find($id);

            if (!$device) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Device not found',
                    'data' => null
                ], 404);
            }

            $device->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Device deleted successfully',
                'data' => null
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete device',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
