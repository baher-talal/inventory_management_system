@extends('layouts.app')
@section('title', 'إضافة مورد')
@section('page-title', 'إضافة مورد جديد')
@section('content')
@include('suppliers.form', ['supplier' => null])
@endsection
