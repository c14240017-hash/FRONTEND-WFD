<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Pagination\LengthAwarePaginator;

class FieldController extends Controller
{
    private $apiUrl;

    public function __construct()
    {
        // Secara default menggunakan localhost:8000 untuk backend
        $this->apiUrl = env('BACKEND_API_URL', 'http://127.0.0.1:8000/api/v1');
    }

    public function index(Request $request)
    {
        // Mengirimkan semua request query parameters ke backend (seperti lokasi, sports, sort, dll)
        $response = Http::get("{$this->apiUrl}/fields", $request->all());

        if ($response->failed()) {
            $fields = new LengthAwarePaginator([], 0, 6, 1);
            return view('fields.index', compact('fields'))->with('error', 'Gagal memuat data dari server.');
        }

        $apiData = $response->object()->data; // 'data' dari JSON structure kita

        // Membuat paginator manual agar kompatibel dengan view Blade
        $fields = new LengthAwarePaginator(
            $apiData->data ?? [],
            $apiData->total ?? 0,
            $apiData->per_page ?? 10,
            $apiData->current_page ?? 1,
            [
                'path' => $request->url(),
                'query' => $request->query()
            ]
        );

        return view('fields.index', compact('fields'));
    }

    public function show($id)
    {
        // Tidak lagi menggunakan Model binding (Field $field) karena kita tidak mengakses DB langsung
        $response = Http::get("{$this->apiUrl}/fields/{$id}");

        if ($response->failed() || !$response->object()->success) {
            abort(404, 'Lapangan tidak ditemukan');
        }

        $field = $response->object()->data;

        return view('fields.show', compact('field'));
    }
}