<div class="d-flex align-items-center gap-1">
    @if(!empty($viewData) && ($canRead ?? true))
        <button type="button"
                class="btn btn-sm btn-outline-secondary p-1 px-2 js-view-row"
                data-view-title="{{ $viewTitle ?? 'Detail Data' }}"
                data-view-json="{{ json_encode($viewData) }}"
                aria-label="Lihat detail"
                title="Lihat detail">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
            </svg>
        </button>
    @endif

    @if(!empty($canUpdate) && !empty($editUrl))
        <button type="button"
                class="btn btn-sm btn-outline-primary p-1 px-2 js-edit-row"
                data-edit-modal="{{ $editModal }}"
                data-edit-url="{{ $editUrl }}"
                data-edit-json="{{ json_encode($editData ?? []) }}"
                aria-label="Edit data"
                title="Edit data">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
            </svg>
        </button>
    @endif

    @if(!empty($canDelete) && !empty($deleteUrl))
        <form method="POST" action="{{ $deleteUrl }}" data-confirm="{{ $deleteConfirm ?? 'Apakah Anda yakin ingin menghapus data ini?' }}" class="d-inline">
            @csrf @method('DELETE')
            <button type="submit"
                    class="btn btn-sm btn-outline-danger p-1 px-2"
                    aria-label="Hapus data"
                    title="Hapus data">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </button>
        </form>
    @endif
</div>
