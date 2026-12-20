@extends('errors.layout')
@section('code', '403')
@section('title', 'Access Denied')
@section('message', 'You do not have permission to view this page or perform this action. Please sign in with an authorized Admin account.')
@section('actions')
    <a href="{{ url('/') }}" class="btn btn-secondary">Public Website</a>
    <a href="{{ url('/login') }}" class="btn btn-primary">Sign In</a>
@endsection
