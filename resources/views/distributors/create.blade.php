@extends('layouts.app')
@section('title', 'إضافة موزع')
@section('page-title', 'إضافة موزع')
@section('content')
<div class="card"><div class="card-body"><form method="POST" action="{{ route('distributors.store') }}">@csrf @include('distributors._form')</form></div></div>
@endsection
