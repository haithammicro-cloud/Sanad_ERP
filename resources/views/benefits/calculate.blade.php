@extends('layouts.app')

@section('title', 'حاسبة ومراجعة المزايا التأمينية الاكتوارية')

@section('content')
    @include('benefits.claims.shared_form', ['isReviewOnly' => true])
@endsection
