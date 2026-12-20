@extends('errors.layout')
@section('code', '419')
@section('title', 'Session Expired')
@section('message', 'Your security session timed out due to inactivity. Please go back, refresh the page, and submit the form again.')
@section('actions')
    <a href="javascript:history.back()" class="btn btn-secondary">Go Back</a>
    <a href="{{ url('/login') }}" class="btn btn-primary">Sign In Again</a>
@endsection
