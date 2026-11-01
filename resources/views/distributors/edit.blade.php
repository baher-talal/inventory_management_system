@extends('layouts.app')
@section('title', 'تعديل موزع')
@section('page-title', 'تعديل بيانات الموزع')
@section('content')
<div class="card"><div class="card-body"><form method="POST" action="{{ route('distributors.update', $distributor) }}">@csrf @method('PUT') @include('distributors._form')</form></div></div>
@endsection
