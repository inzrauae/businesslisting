@extends('errors.layout')
@section('code', '503')
@section('title', 'Back soon')
@section('heading', 'We will be back shortly')
@section('message', 'The website is being updated. Please check again in a few minutes.')
@section('actions')
  <a class="btn gold" href="{{ url('/') }}">Try again</a>
@endsection
