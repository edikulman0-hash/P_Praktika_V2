<div aria-live="polite" aria-atomic="true" class="toast-container">
    @if (session('success'))
        <div class="app-toast border-success" role="alert">
            <div class="app-toast-header bg-success text-white">
                <strong>Success</strong>
                <button type="button" class="close text-white ml-2" data-toast-close aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="app-toast-body">
                {{ session('success') }}
            </div>
        </div>
    @endif

    @if (session('error'))
        <div class="app-toast border-danger" role="alert">
            <div class="app-toast-header bg-danger text-white">
                <strong>Error</strong>
                <button type="button" class="close text-white ml-2" data-toast-close aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="app-toast-body">
                {{ session('error') }}
            </div>
        </div>
    @endif
</div>
