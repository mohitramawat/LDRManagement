@extends('errors.layout')
@section('code', '500')
@section('title', 'Something Went Wrong')
@section('message', 'An unexpected error occurred on our server. The issue has been logged for review. Please try again shortly.')
@section('actions')
    <a href="{{ url('/') }}" class="btn btn-secondary">Home</a>
    <a href="javascript:location.reload()" class="btn btn-primary">Reload Page</a>
@endsection
