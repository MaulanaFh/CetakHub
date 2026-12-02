@extends('layouts.app')

@section('title', 'Tambah Pelanggan')

@section('content')
    @include('customers.form', ['title' => 'Tambah Pelanggan'])
@endsection
