@extends('layouts.app')
@section('title', 'تعديل مورد')
@section('page-title', 'تعديل بيانات المورد')
@section('content')
@include('suppliers.form', ['supplier' => $supplier])
@endsection
