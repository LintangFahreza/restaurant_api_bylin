<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
// use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index()
    {
        $menus = Menu::with('category')
            ->where('is_available', true)
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'list menu',
            'data' => $menus
        ]);
    }
}
