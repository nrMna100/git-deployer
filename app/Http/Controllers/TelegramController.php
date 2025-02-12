<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class TelegramController extends Controller
{
    public function index(Request $request)
    {
        return response()->json([
            'status' => 'Ok',
        ]);
    }
}
