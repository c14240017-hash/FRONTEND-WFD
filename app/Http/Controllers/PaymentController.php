<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    public function forcePaid($id)
    {
        $backendUrl = config('services.backend.url');
        $token = $this->getToken();

        $response = Http::withToken($token)->post($backendUrl . '/payment/force-paid/' . $id);

        if ($response->successful()) {
            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false, 'message' => 'Failed to update payment status.'], 500);
    }

    /**
     * Get token from session
     */
    private function getToken()
    {
        return session('api_token');
    }
}
