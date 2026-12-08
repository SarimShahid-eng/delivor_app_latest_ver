@extends('errors.layout')
@section('code', '403')
@section('title', 'Access denied')
@section('message')
{{ (isset($exception) && $exception->getMessage()) ? $exception->getMessage() : 'You do not have permission to open this page. Ask an administrator if you need access.' }}
@endsection
