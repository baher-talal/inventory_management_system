@extends('layouts.app')
@section('title', 'إضافة مستودع')
@section('page-title', 'إضافة مستودع')
@section('content')
<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('warehouses.store') }}">@csrf @include('warehouses._form')</form>
</div></div>
@endsection
