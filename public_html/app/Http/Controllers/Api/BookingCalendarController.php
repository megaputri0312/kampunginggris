<?php

namespace App\Http\Controllers\Api;

use App\Models\BookingCalendar;
use App\Models\Kamar;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class BookingCalendarController extends Controller
{
    use BaseApiTrait;

    protected function getModelClass()
    {
        return BookingCalendar::class;
    }

    protected function getStoreValidationRules()
    {
        return [
            'kamar_id' => 'required|exists:kamar,id',
            'nama' => 'required|string',
            'gender' => 'required|in:Laki-laki,Perempuan',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'quantity' => 'required|integer|min:1'
        ];
    }

    protected function getUpdateValidationRules()
    {
        return [
            'kamar_id' => 'sometimes|required|exists:kamar,id',
            'start_date' => 'sometimes|required|date',
            'end_date' => 'sometimes|required|date|after:start_date',
            'quantity' => 'sometimes|required|integer|min:1'
        ];
    }

    // Override index method untuk memastikan format response yang benar
    public function index()
    {
        try {
            $bookings = BookingCalendar::with(['kamar.camp'])
                ->select('id', 'kamar_id', 'nama', 'gender', 'start_date', 'end_date', 'quantity')
                ->orderBy('start_date', 'desc')
                ->get()
                ->map(function ($booking) {
                    return [
                        'id' => (int) $booking->id,
                        'kamar_id' => (int) $booking->kamar_id,
                        'nama' => $booking->nama,
                        'gender' => $booking->gender,
                        'start_date' => $booking->start_date->format('Y-m-d'),
                        'end_date' => $booking->end_date->format('Y-m-d'),
                        'quantity' => (int) $booking->quantity,
                        'kamar' => $booking->kamar ? [
                            'id' => $booking->kamar->id,
                            'nama_kamar' => $booking->kamar->nama_kamar,
                            'camp' => $booking->kamar->camp ? [
                                'id' => $booking->kamar->camp->id,
                                'nama_camp' => $booking->kamar->camp->nama_camp,
                            ] : null
                        ] : null
                    ];
                });

            return response()->json([
                'status' => true,
                'message' => 'Bookings retrieved successfully',
                'data' => $bookings
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to retrieve bookings',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    // Tambahkan method untuk mendapatkan detail kamar sebelum booking
    public function getKamarDetail($id)
    {
        try {
            // Get the kamar details
            $kamar = Kamar::findOrFail($id);
            
            // Get all bookings for this kamar
            $bookings = BookingCalendar::where('kamar_id', $id)
                ->select('id', 'nama', 'gender', 'start_date', 'end_date')
                ->orderBy('start_date')
                ->get();

            return response()->json([
                'status' => true,
                'message' => 'Data kamar retrieved successfully',
                'data' => [
                    'kamar' => $kamar,
                    'bookings' => $bookings
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to retrieve kamar data',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function store(Request $request)
    {
        try {
            $validatedData = $request->validate($this->getStoreValidationRules());
            
            // Get kamar detail first
            $kamar = Kamar::with('camp')->findOrFail($validatedData['kamar_id']);
            
            $booking = BookingCalendar::create($validatedData);

            return response()->json([
                'status' => true,
                'message' => 'Booking berhasil ditambahkan',
                'data' => [
                    'booking' => $booking,
                    'kamar_detail' => [
                        'kamar_id' => $kamar->id,
                        'nama_kamar' => $kamar->nama_kamar,
                        'type_kamar' => $kamar->type_kamar,
                        'kategori' => $kamar->kategori
                    ]
                ]
            ], Response::HTTP_CREATED);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Gagal menambahkan booking',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function checkBookings($id)
    {
        try {
            $bookings = BookingCalendar::where('kamar_id', $id)
                ->select('id', 'nama', 'gender', 'start_date', 'end_date', 'quantity')
                ->orderBy('start_date')
                ->get();

            return response()->json([
                'status' => true,
                'message' => 'Booking data retrieved successfully',
                'data' => $bookings
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to retrieve booking data',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function update(Request $request, $id)
    {
        \Log::info('=== BOOKING UPDATE REQUEST ===');
        \Log::info('Booking ID: ' . $id);
        \Log::info('Request data: ' . json_encode($request->all()));
        
        try {
            $validatedData = $request->validate([
                'start_date' => 'sometimes|required|date',
                'end_date' => 'sometimes|required|date|after:start_date',
                'quantity' => 'sometimes|required|integer|min:1'
            ]);

            \Log::info('Validated data: ' . json_encode($validatedData));

            $booking = BookingCalendar::findOrFail($id);
            \Log::info('Found booking: ' . json_encode($booking->toArray()));
            
            $booking->update($validatedData);
            $booking->refresh(); // Refresh the model to get updated data
            
            \Log::info('Updated booking: ' . json_encode($booking->toArray()));

            return response()->json([
                'status' => true,
                'message' => 'Booking updated successfully',
                'data' => [
                    'id' => (int) $booking->id,
                    'kamar_id' => (int) $booking->kamar_id,
                    'nama' => $booking->nama,
                    'gender' => $booking->gender,
                    'start_date' => $booking->start_date->format('Y-m-d'),
                    'end_date' => $booking->end_date->format('Y-m-d'),
                    'quantity' => (int) $booking->quantity,
                ]
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('Validation error: ' . json_encode($e->errors()));
            return response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Update error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Failed to update booking',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Add method to get booking detail with camp info
    public function show($id)
    {
        try {
            $booking = BookingCalendar::with(['kamar.camp'])->findOrFail($id);
            
            return response()->json([
                'status' => true,
                'message' => 'Booking detail retrieved successfully',
                'data' => [
                    'id' => (int) $booking->id,
                    'kamar_id' => (int) $booking->kamar_id,
                    'nama' => $booking->nama,
                    'gender' => $booking->gender,
                    'start_date' => $booking->start_date->format('Y-m-d'),
                    'end_date' => $booking->end_date->format('Y-m-d'),
                    'quantity' => (int) $booking->quantity,
                    'kamar_info' => [
                        'nama_kamar' => $booking->kamar->nama_kamar,
                        'type_kamar' => $booking->kamar->type_kamar,
                        'kategori' => $booking->kamar->kategori,
                    ],
                    'camp_info' => [
                        'nama_camp' => $booking->kamar->camp->nama_camp,
                        'alamat' => $booking->kamar->camp->alamat,
                        'deskripsi' => $booking->kamar->camp->deskripsi,
                    ]
                ]
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Booking not found',
                'error' => $e->getMessage()
            ], Response::HTTP_NOT_FOUND);
        }
    }
}