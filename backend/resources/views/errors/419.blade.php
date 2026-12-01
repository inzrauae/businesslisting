@extends('errors.layout')
@section('code', '419')
@section('title', 'Page expired')
@section('heading', 'This page has expired')
@section('message', 'For your security the form timed out. Please go back, refresh the page and try again.')
@section('actions')
  <a class="btn gold" href="javascript:history.back()">Go back</a>
  <a class="btn ghost" href="{{ url('/') }}">Home page</a>
@endsection
