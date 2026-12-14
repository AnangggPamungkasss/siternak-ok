@extends('layouts.app')
@section('title', 'Rapat')
@section('content')
    <div id="meetings" x-ignore data-props="{{ json_encode($props) }}"></div>
@endsection
