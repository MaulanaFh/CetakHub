<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $nama = 'Admin CetakHub';
        return view('dashboard.index', compact('nama'));
    }

}
