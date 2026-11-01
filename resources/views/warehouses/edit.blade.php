@extends('layouts.app')
@section('title', 'تعديل مستودع')
@section('page-title', 'تعديل المستودع')
@section('content')
<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('warehouses.update', $warehouse) }}">@csrf @method('PUT') @include('warehouses._form')</form>
</div></div>
@endsection
