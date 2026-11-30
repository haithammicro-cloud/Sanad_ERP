@extends('layouts.app')

@section('title', 'تسوية وصرف ميزة تأمينية')

@section('content')
    @include('benefits.claims.shared_form', ['isReviewOnly' => false])
@endsection
