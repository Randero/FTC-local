@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
@include('dashboard._header', ['actions' => [['label' => 'All notices', 'url' => route('notices.index'), 'icon' => 'bell-ring']], 'subtitle' => 'Students from '.$scopeLabel.' who were seen at the clinic today.'])

<x-card :padded="false">
    @include('notices._list', ['notices' => $notices])
</x-card>
@endsection
