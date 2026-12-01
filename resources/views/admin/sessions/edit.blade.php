@extends('layouts.admin')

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
        <li class="nav-item"><<a class="nav-link" href="{{ route('admin.reports.index', $event) }}">Room capacity</a></li>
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
            <h2 class="h4">Edit session</h2>
        </div>
    </div>

    <form class="needs-validation" novalidate method="POST" action="{{ route('admin.sessions.update', [$event, $session]) }}">
        @csrf
        @method('PUT')

        <div class="row">
            <div class="col-12 col-lg-4 mb-3">
                <label for="selectType">Type</label>
                <select class="form-control" id="selectType" name="type">
                    <option value="talk" {{ old('type', $session->type) === 'talk' ? 'selected' : '' }}>Talk</option>
                    <option value="workshop" {{ old('type', $session->type) === 'workshop' ? 'selected' : '' }}>Workshop</option>
                </select>
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-lg-4 mb-3">
                <label for="inputTitle">Title</label>
                <input type="text" class="form-control @error('title') is-invalid @enderror" id="inputTitle" name="title" value="{{ old('title', $session->title) }}">
                @error('title')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-lg-4 mb-3">
                <label for="inputSpeaker">Speaker</label>
                <input type="text" class="form-control @error('speaker') is-invalid @enderror" id="inputSpeaker" name="speaker" value="{{ old('speaker', $session->speaker) }}">
                @error('speaker')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-lg-4 mb-3">
                <label for="selectRoom">Room</label>
                <select class="form-control @error('room') is-invalid @enderror" id="selectRoom" name="room">
                    @foreach ($rooms as $room)
                        <option value="{{ $room->id }}" {{ (int) old('room', $session->room_id) === (int) $room->id ? 'selected' : '' }}>
                            {{ $room->name }} / {{ $room->channel->name }}
                        </option>
                    @endforeach
                </select>
                @error('room')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-lg-4 mb-3">
                <label for="inputCost">Cost</label>
                <input type="number" step="0.01" class="form-control @error('cost') is-invalid @enderror" id="inputCost" name="cost" value="{{ old('cost', $session->cost ?? 0) }}">
                @error('cost')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-lg-6 mb-3">
                <label for="inputStart">Start</label>
                <input type="text" class="form-control @error('start') is-invalid @enderror" id="inputStart" name="start" placeholder="yyyy-mm-dd HH:MM" value="{{ old('start', \Carbon\Carbon::parse($session->start)->format('Y-m-d H:i')) }}">
                @error('start')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12 col-lg-6 mb-3">
                <label for="inputEnd">End</label>
                <input type="text" class="form-control @error('end') is-invalid @enderror" id="inputEnd" name="end" placeholder="yyyy-mm-dd HH:MM" value="{{ old('end', \Carbon\Carbon::parse($session->end)->format('Y-m-d H:i')) }}">
                @error('end')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="row">
            <div class="col-12 mb-3">
                <label for="textareaDescription">Description</label>
                <textarea class="form-control @error('description') is-invalid @enderror" id="textareaDescription" name="description" rows="5">{{ old('description', $session->description) }}</textarea>
                @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <hr class="mb-4">
        <button class="btn btn-primary" type="submit">Save session</button>
        <a href="{{ route('admin.events.show', $event) }}" class="btn btn-link">Cancel</a>
    </form>
@endsection
