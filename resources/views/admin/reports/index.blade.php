@extends('layouts.admin')

@push('styles')
    <link href="{{ asset('assets/css/chart.min.css') }}" rel="stylesheet">
@endpush

@section('sidebar')
    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
        <span>{{ $event->name }}</span>
    </h6>
    <ul class="nav flex-column">
        <li class="nav-item"><a class="nav-link" href="{{ route('admin.events.show', $event) }}">Overview</a></li>
    </ul>

    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
        <span>Reports</span>
    </h6>
    <ul class="nav flex-column mb-2">
        <li class="nav-item"><a class="nav-link active" href="{{ route('admin.reports.index', $event) }}">Room capacity</a></li>
    </ul>
@endsection

@section('content')
    <div class="border-bottom mb-3 pt-3 pb-2">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
            <h1 class="h2">{{ $event->name }}</h1>
        </div>
        <span class="h6">{{ \Carbon\Carbon::parse($event->date)->format('F j, Y') }}</span>
    </div>

    <div class="mb-3 pt-3 pb-2">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
            <h2 class="h4">Room Capacity</h2>
        </div>
    </div>

    @if (count($labels) > 0)
        <div class="chart-container">
            <canvas id="roomCapacityChart"
                    data-labels='@json($labels)'
                    data-attendees='@json($attendeesData)'
                    data-capacity='@json($capacityData)'></canvas>
        </div>
    @else
        <p class="text-muted">No sessions available for this event.</p>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/chart.min.js') }}"></script>
@endpush
