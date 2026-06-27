<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class BookingController extends Controller
{
    private $apiUrl;

    public function __construct()
    {
        $this->apiUrl = env('BACKEND_API_URL', 'http://127.0.0.1:8000/api/v1');
    }

    /**
     * Mendapatkan Bearer Token dari session.
     * (Pastikan AuthController saat login menyimpan 'api_token' ke session)
     */
    private function getToken()
    {
        return session('api_token', ''); 
    }

    public function history(Request $request)
    {
        $response = Http::withToken($this->getToken())->get("{$this->apiUrl}/bookings/history");

        $bookings = collect($response->object()->data ?? []);
        
        $tab = $request->query('tab', 'all');

        // Mapping custom_status untuk keperluan tab UI
        $bookings = $bookings->map(function($booking) {
            // Karena ini object, panggil properti status
            $status = $booking->status_bookings;
            
            if ($status === 'Pending') $booking->custom_status = 'waiting';
            elseif ($status === 'Cancelled' && $booking->cancel_reason === 'Rescheduled') $booking->custom_status = 'reschedule';
            elseif ($status === 'Cancelled') $booking->custom_status = 'canceled';
            elseif ($status === 'Paid') $booking->custom_status = 'paid';
            else $booking->custom_status = 'unknown';

            return $booking;
        });

        if ($tab !== 'all') {
            $bookings = $bookings->filter(fn($b) => $b->custom_status === $tab);
        }

        return view('user.history', compact('bookings', 'tab'));
    }

    public function store(Request $request)
    {
        // Panggil endpoint API untuk store booking
        $response = Http::withToken($this->getToken())
                        ->post("{$this->apiUrl}/bookings", $request->all());

        if ($response->failed()) {
            return back()->with('error', $response->json('message') ?? 'Terjadi kesalahan saat memproses booking.');
        }

        $bookingData = $response->object()->data;
        $bookingId = $bookingData->booking->id_bookings ?? $bookingData->booking->id; // Tergantung nama primary key

        return redirect()->route('booking.checkout', $bookingId);
    }

    public function cancel(Request $request, $id)
    {
        $response = Http::withToken($this->getToken())
                        ->post("{$this->apiUrl}/bookings/{$id}/cancel", [
                            'cancel_reason' => $request->cancel_reason
                        ]);

        if ($response->failed()) {
            return back()->with('error', $response->json('message') ?? 'Booking tidak dapat dibatalkan.');
        }

        return back()->with('success_cancel', $response->json('message') ?? 'Booking berhasil dibatalkan.');
    }

    public function checkout($id)
    {
        $response = Http::withToken($this->getToken())->get("{$this->apiUrl}/bookings/{$id}");

        if ($response->failed() || !$response->object()->success) {
            return redirect()->route('user.history')->with('error', 'Data pembayaran tidak ditemukan.');
        }

        $booking = $response->object()->data;
        $snapToken = $booking->payment->snap_token ?? null;

        if (!$snapToken) {
            return redirect()->route('user.history')->with('error', 'Token pembayaran tidak valid.');
        }

        return view('fields.checkout', compact('booking', 'snapToken'));
    }

    public function show($id)
    {
        $response = Http::withToken($this->getToken())->get("{$this->apiUrl}/bookings/{$id}");

        if ($response->failed()) {
            abort(404, 'Detail booking tidak ditemukan.');
        }

        $booking = $response->object()->data;

        return view('user.booking-detail', compact('booking'));
    }

    public function invoice($id)
    {
        $response = Http::withToken($this->getToken())->get("{$this->apiUrl}/bookings/{$id}");

        if ($response->failed()) {
            return redirect()->route('user.history')->with('error', 'Invoice tidak ditemukan.');
        }

        $booking = $response->object()->data;

        if ($booking->status_bookings !== 'Paid') {
            return redirect()->route('user.history')->with('error', 'Invoice hanya tersedia untuk booking yang sudah lunas.');
        }

        return view('user.invoice', compact('booking'));
    }
    
    // Fitur Reschedule bisa dibuat mengikuti alur yang sama (meminta ke endpoint khusus reschedule di API)
    public function reschedule(Request $request, $id)
    {
        // Logika redirect ke field page masih di frontend
        $response = Http::withToken($this->getToken())->get("{$this->apiUrl}/bookings/{$id}");
        if ($response->failed()) return back()->with('error', 'Data tidak ditemukan.');
        
        $booking = $response->object()->data;
        
        if ($booking->status_bookings !== 'Paid') {
            return back()->with('error', 'Hanya booking yang telah dibayar yang bisa di-reschedule.');
        }
        
        session(['reschedule_booking_id' => $booking->id_bookings]);
        $fieldId = $booking->schedule->field_id;

        return redirect()->route('fields.show', $fieldId)
            ->with('info', 'Pilih jadwal baru. Anda sedang dalam mode Reschedule.');
    }
}
