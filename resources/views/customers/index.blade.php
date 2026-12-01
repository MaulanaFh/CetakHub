@extends('layouts.app')

@section('title', 'Data Pelanggan')

@section('content')

    <h1>Data Pelanggan</h1>

    <p>Selamat datang, {{ $nama }}!</p>

    <table border="1" cellpadding="10">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nama</th>
                <th>Email</th>
                <th>No Telp</th>
            </tr>
        </thead>

        <tbody>
            @foreach ($customers as $customer)
                <tr>
                    <td>{{ $customer['id'] }}</td>
                    <td>{{ $customer['nama'] }}</td>
                    <td>{{ $customer['email'] }}</td>
                    <td>{{ $customer['notelp'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

@endsection