<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Driver;
use App\Models\DriverAssignment;
use Illuminate\Support\Facades\Log;

class AssignmentController extends Controller
{
    public function store(Request $request)
    {
        // 1. Validasi request (Simulasi menerima data order_id dari Service 2 nanti)
        $request->validate([
            'order_id' => 'required|string',
        ]);

        // 2. Cari satu driver yang statusnya masih 'available'
        $driver = Driver::where('status', 'available')->first();

        // 3. Jika semua driver sedang sibuk/tidak ada yang tersedia
        if (!$driver) {
            return response()->json([
                'status' => 'failed',
                'message' => 'Semua driver sedang sibuk. Gagal mengalokasikan kurir.'
            ], 422);
        }

        // 4. Jika driver tersedia, buat data penugasan baru di tabel driver_assignments
        $assignment = DriverAssignment::create([
            'order_id' => $request->order_id,
            'driver_id' => $driver->id,
            'status' => 'assigned'
        ]);

        // 5. Update status driver tersebut menjadi 'busy' agar tidak menerima orderan lain
        $driver->update([
            'status' => 'busy'
        ]);

        // 6. Simulasi Pengiriman Notifikasi (Dicatat ke log sistem internal Laravel)
        Log::info("NOTIFIKASI: Driver {$driver->name} (ID: {$driver->id}) ditugaskan otomatis untuk Order ID: {$request->order_id}");

        // 7. Kembalikan respon sukses berupa JSON
        return response()->json([
            'status' => 'success',
            'message' => 'Driver berhasil ditugaskan secara otomatis!',
            'data' => [
                'assignment_id' => $assignment->id,
                'order_id' => $assignment->order_id,
                'assigned_driver' => [
                    'id' => $driver->id,
                    'name' => $driver->name,
                    'phone_number' => $driver->phone_number,
                    'current_status' => $driver->status
                ]
            ]
        ], 201);
    }
}