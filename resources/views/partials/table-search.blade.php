<form method="GET" action="{{ $action }}" class="mb-3" style="max-width: 100%;">
    <div class="input-group input-group-sm">
        <input name="q" type="search" value="{{ request('q') }}" class="form-control" placeholder="{{ $placeholder ?? 'Cari data apapun...' }}" aria-label="Cari data">
        @if(request()->filled('q'))
            <a href="{{ $action }}" class="btn btn-input-icon d-flex align-items-center" aria-label="Reset pencarian" title="Reset pencarian">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </a>
        @endif
        <button type="submit" class="btn btn-input-icon d-flex align-items-center" aria-label="Cari" title="Cari">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
        </button>
    </div>
</form>
