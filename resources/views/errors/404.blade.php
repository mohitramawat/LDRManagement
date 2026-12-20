@extends('errors.layout')
@section('code', '404')
@section('title', 'Page Not Found')
@section('message', 'The page or record you requested could not be found. It may have been moved or removed.')
@section('actions')
    <a href="{{ url('/') }}" class="btn btn-secondary">Home</a>
    <a href="{{ url('/admin/dashboard') }}" class="btn btn-primary">Admin Dashboard</a>
@endsection
