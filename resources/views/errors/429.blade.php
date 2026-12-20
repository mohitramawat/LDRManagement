@extends('errors.layout')
@section('code', '429')
@section('title', 'Too Many Attempts')
@section('message', 'Too many requests were sent in a short time. Please wait a minute and try again.')
@section('actions')
    <a href="{{ url('/') }}" class="btn btn-secondary">Home</a>
    <a href="javascript:location.reload()" class="btn btn-primary">Retry</a>
@endsection
