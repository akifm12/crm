{{-- Paste a snip of the Ministry's confirmation page (Ctrl+V). Needs $submission and $tenant. --}}
<div class="tfs-paste border-2 border-dashed border-gray-300 rounded-lg p-3 text-center text-xs text-gray-500 cursor-pointer focus:border-blue-500 focus:bg-blue-50 focus:outline-none"
     tabindex="0" data-url="{{ route('tenant.tfs.upload', [$tenant->slug, $submission->id, 'survey']) }}" data-token="{{ csrf_token() }}">
    <p class="tfs-hint">Press <b>Ctrl+V</b> here to paste the screenshot of the confirmation page</p>
    <div class="tfs-preview hidden">
        <img class="max-h-48 mx-auto border border-gray-200 rounded" alt="Pasted screenshot">
        <div class="mt-2 flex flex-wrap items-center justify-center gap-2">
            <label>Answer you submitted
                <select class="border border-gray-300 rounded px-2 py-1 text-xs">
                    <option value="no_match">No match</option>
                    <option value="partial_match">Partial match</option>
                    <option value="confirmed_match">Confirmed match</option>
                </select></label>
            <button type="button" class="tfs-save bg-blue-600 text-white rounded px-3 py-1.5">Save as evidence</button>
            <button type="button" class="tfs-clear underline">Discard</button>
        </div>
    </div>
    <p class="tfs-msg text-red-600 mt-1"></p>
</div>
@once
<script>
(function () {
    const q = (box, s) => box.querySelector(s);
    function reset(box) { box._file = null; q(box, '.tfs-preview').classList.add('hidden'); q(box, '.tfs-hint').classList.remove('hidden'); q(box, '.tfs-msg').textContent = ''; }
    document.addEventListener('paste', function (e) {
        // With a single box on the page there is nothing to click first
        const all = document.querySelectorAll('.tfs-paste');
        const box = (document.activeElement && document.activeElement.closest('.tfs-paste')) || (all.length === 1 ? all[0] : null);
        if (!box) return;
        const item = Array.from(e.clipboardData.items).find(i => i.type.startsWith('image/'));
        if (!item) { q(box, '.tfs-msg').textContent = 'The clipboard holds no picture. Snip the page with Win+Shift+S first.'; return; }
        e.preventDefault();
        box._file = item.getAsFile();
        q(box, 'img').src = URL.createObjectURL(box._file);
        q(box, '.tfs-preview').classList.remove('hidden'); q(box, '.tfs-hint').classList.add('hidden'); q(box, '.tfs-msg').textContent = '';
    });
    document.addEventListener('click', async function (e) {
        const box = e.target.closest('.tfs-paste');
        if (box && e.target.closest('.tfs-clear')) return reset(box);
        if (box && e.target.closest('.tfs-save') && box._file) {
            const btn = q(box, '.tfs-save'); btn.disabled = true;
            const body = new FormData();
            body.append('file', box._file, 'confirmation.' + (box._file.type === 'image/jpeg' ? 'jpg' : 'png'));
            body.append('answer', q(box, 'select').value);
            try {
                const r = await fetch(box.dataset.url, {method: 'POST', body, headers: {'X-CSRF-TOKEN': box.dataset.token, 'Accept': 'application/json'}});
                if (r.ok) return location.reload();
                q(box, '.tfs-msg').textContent = (await r.json().catch(() => ({}))).message || 'Could not save. Refresh the page and try again.';
            } catch (err) { q(box, '.tfs-msg').textContent = 'Could not save. Check your connection.'; }
            btn.disabled = false;
            return;
        }
        const copy = e.target.closest('[data-copy]');
        if (copy) {
            const label = copy.textContent;
            navigator.clipboard.writeText(copy.dataset.copy).then(() => { copy.textContent = 'Copied'; setTimeout(() => copy.textContent = label, 1500); });
        }
    });
})();
</script>
@endonce
