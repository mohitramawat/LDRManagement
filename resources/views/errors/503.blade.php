@extends('errors.layout')
@section('code', '503')
@section('title', 'Under Maintenance')
@section('message', 'Shri L.D. Ramawat Travels is briefly undergoing scheduled maintenance. Please check back in a few minutes.')
@section('actions')
    <a href="javascript:location.reload()" class="btn btn-primary">Check Again</a>
@endsection
