<?php

namespace App\Http\Controllers;

use App\Services\ApiClient;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index()
    {
        $response = ApiClient::get('catalog', '/api/products');

        $products = [];
        if ($response->successful()) {
            $products = $response->json('data') ?? [];
        }

        return view('catalog.index', compact('products'));
    }
}
