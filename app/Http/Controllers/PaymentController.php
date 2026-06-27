<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    public function forcePaid($id)
    {
        $backendUrl = env('BACKEND_API_URL', 'http://127.0.0.1:8000/api');
        $token = $this->getToken();

        $response = Http::withToken($token)->post($backendUrl . '/payment/force-paid/' . $id);

        if ($response->successful()) {
            return back()->with('success', 'Payment status forced to PAID successfully.');
        }

        return back()->with('error', 'Failed to update payment status.');
    }

    /**
     * Get token from session
     */
    private function getToken()
    {
        return session('api_token');
    }
}
