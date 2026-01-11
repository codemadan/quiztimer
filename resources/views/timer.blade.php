@extends('layouts.timer')

@section('title', $quiz->name . ' - Timer')

@section('content')
    <livewire:quiz-timer :quiz="$quiz" />
@endsection

