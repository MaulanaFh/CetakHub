<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index()
    {
        $nama = 'Admin CetakHub';

        $customers = [
            [
                'id' => 1,
                'nama' => 'Andi',
                'email' => 'andi@gmail.com',
                'notelp' => '081201'
            ],
            [
                'id' => 2,
                'nama' => 'Budi',
                'email' => 'budi@gmail.com',
                'notelp' => '081202'
            ],
            [
                'id' => 3,
                'nama' => 'Citra',
                'email' => 'citra@gmail.com',
                'notelp' => '081203'
            ],
            [
                'id' => 4,
                'nama' => 'Dinda',
                'email' => 'dinda@gmail.com',
                'notelp' => '081204'
            ]
        ];

        return view('customers.index', compact('nama', 'customers'));
    }
}
