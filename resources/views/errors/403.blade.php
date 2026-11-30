@extends('errors.layout')
@section('code', '403')
@section('icon', 'lock')
@section('tone', 'pink')
@section('heading', 'Access denied')
@section('message'){{ $exception->getMessage() ?: 'You do not have permission to view this page.' }}@endsection
