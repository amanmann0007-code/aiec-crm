<div class="file-drop-field">
    <label for="{{ $fieldName }}" class="form-label">{{ $fieldLabel }} {{ $requiredFile ? '*' : '(optional)' }}</label>
    <label class="file-drop-zone" for="{{ $fieldName }}">
        <input type="file" id="{{ $fieldName }}" name="{{ $fieldName }}" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" {{ $requiredFile ? 'required' : '' }}>
        <strong>Drag and drop a file here or click to browse</strong>
        <span class="text-muted small">JPG, JPEG, PNG or PDF, up to 20 MB</span>
        <span class="file-drop-name small text-primary">No file selected</span>
    </label>
    @error($fieldName)<div class="text-danger small">{{ $message }}</div>@enderror
</div>
@once
    @push('styles')
    <style>
        .file-drop-zone { display:flex; flex-direction:column; align-items:center; gap:.25rem; padding:1rem; border:2px dashed #a9b8ca; border-radius:.5rem; cursor:pointer; text-align:center; }
        .file-drop-zone:hover, .file-drop-zone.is-dragging { background:#eef5ff; border-color:#1a4d8f; }
        .file-drop-zone input { position:absolute; width:1px; height:1px; opacity:0; }
        .file-drop-zone:focus-within { outline:2px solid #1a4d8f; }
    </style>
    @endpush
    @push('scripts')
    <script>
    document.querySelectorAll('.file-drop-zone').forEach(zone => {
        const input = zone.querySelector('input');
        const name = zone.querySelector('.file-drop-name');
        const update = () => { name.textContent = input.files.length ? input.files[0].name : 'No file selected'; };
        input.addEventListener('change', update);
        ['dragenter', 'dragover'].forEach(eventName => zone.addEventListener(eventName, event => {
            event.preventDefault(); zone.classList.add('is-dragging');
        }));
        ['dragleave', 'drop'].forEach(eventName => zone.addEventListener(eventName, event => {
            event.preventDefault(); zone.classList.remove('is-dragging');
        }));
        zone.addEventListener('drop', event => {
            if (event.dataTransfer.files.length) { input.files = event.dataTransfer.files; update(); }
        });
    });
    </script>
    @endpush
@endonce
