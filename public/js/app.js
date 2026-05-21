// Dealership Creative Studio - Frontend JS

document.addEventListener('DOMContentLoaded', () => {
    initBrandSelect();
    initLogoToggle();
    initUploadZone();
    initFormValidation();
});

// ── Brand / Dealership ──────────────────────────────────────
function initBrandSelect() {
    const sel = document.getElementById('brandSelect');
    if (!sel) return;

    sel.addEventListener('change', () => {
        const brandId = sel.value;
        if (!brandId) {
            document.getElementById('dealershipField').style.display = 'none';
            return;
        }
        fetchDealerships(brandId);
    });
}

function fetchDealerships(brandId) {
    const field = document.getElementById('dealershipField');
    const list  = document.getElementById('dealershipList');

    list.innerHTML = '<p style="color:var(--text-muted);font-size:13px">Loading…</p>';
    field.style.display = 'block';

    fetch(`api/dealerships.php?brand_id=${brandId}`)
        .then(r => r.json())
        .then(dealers => {
            list.innerHTML = '';
            if (!dealers.length) {
                list.innerHTML = '<p style="color:var(--text-muted);font-size:13px">No dealerships found.</p>';
                return;
            }
            dealers.forEach(d => {
                const item = document.createElement('label');
                item.className = 'dealer-item';
                item.innerHTML = `
                    <input type="checkbox" name="dealership_ids[]" value="${d.id}">
                    <span class="dealer-check"></span>
                    <span class="dealer-name">${d.name}</span>
                `;
                item.addEventListener('change', () => {
                    item.classList.toggle('selected', item.querySelector('input').checked);
                    updateSummary();
                });
                list.appendChild(item);
            });
            updateSummary();
        })
        .catch(() => {
            list.innerHTML = '<p style="color:var(--danger);font-size:13px">Failed to load dealerships.</p>';
        });
}

function selectAllDealers() {
    document.querySelectorAll('.dealer-item input').forEach(cb => {
        cb.checked = true;
        cb.closest('.dealer-item').classList.add('selected');
    });
    updateSummary();
}

function clearDealers() {
    document.querySelectorAll('.dealer-item input').forEach(cb => {
        cb.checked = false;
        cb.closest('.dealer-item').classList.remove('selected');
    });
    updateSummary();
}

// ── Logo toggle ──────────────────────────────────────────────
function initLogoToggle() {
    const toggle = document.getElementById('logoToggle');
    if (!toggle) return;

    toggle.addEventListener('change', () => {
        document.getElementById('logoOptions').style.display =
            toggle.checked ? 'block' : 'none';
    });
}

// ── Upload zone ──────────────────────────────────────────────
function initUploadZone() {
    const zone  = document.getElementById('uploadZone');
    const input = document.getElementById('bgInput');
    if (!zone || !input) return;

    zone.addEventListener('click', e => {
        if (e.target === zone || e.target.id === 'uploadInner' || e.target.classList.contains('upload-text') || e.target.classList.contains('upload-icon')) {
            input.click();
        }
    });

    zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag-over'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
    zone.addEventListener('drop', e => {
        e.preventDefault();
        zone.classList.remove('drag-over');
        const file = e.dataTransfer.files[0];
        if (file && file.type.startsWith('image/')) setPreview(file);
    });

    input.addEventListener('change', () => {
        if (input.files[0]) {
            setPreview(input.files[0]);
            // Clear sample selection
            document.getElementById('sampleImageInput').value = '';
            document.querySelectorAll('.sample-thumb').forEach(t => t.classList.remove('active'));
        }
        updateSummary();
    });
}

function setPreview(file) {
    const preview = document.getElementById('bgPreview');
    const inner   = document.getElementById('uploadInner');
    const reader  = new FileReader();
    reader.onload  = e => {
        preview.src = e.target.result;
        preview.style.display = 'block';
        inner.style.display   = 'none';
    };
    reader.readAsDataURL(file);
}

function useSample(path) {
    document.getElementById('sampleImageInput').value = path;
    document.getElementById('bgInput').value = '';

    const preview = document.getElementById('bgPreview');
    const inner   = document.getElementById('uploadInner');
    preview.src = path;
    preview.style.display = 'block';
    inner.style.display   = 'none';

    document.querySelectorAll('.sample-thumb').forEach(t => t.classList.remove('active'));
    event.currentTarget.classList.add('active');
    updateSummary();
}

// ── Validation / Summary ─────────────────────────────────────
function initFormValidation() {
    const form = document.getElementById('generateForm');
    if (!form) return;

    form.addEventListener('submit', e => {
        const dealers = document.querySelectorAll('.dealer-item input:checked');
        const hasBg   = document.getElementById('bgInput')?.files.length > 0 ||
                        document.getElementById('sampleImageInput')?.value;

        if (!dealers.length) { e.preventDefault(); alert('Please select at least one dealership.'); return; }
        if (!hasBg)          { e.preventDefault(); alert('Please upload or choose a background image.'); return; }

        document.getElementById('processingOverlay').style.display = 'flex';
    });

    document.addEventListener('change', updateSummary);
}

function updateSummary() {
    const btn     = document.getElementById('submitBtn');
    const summary = document.getElementById('submitSummary');
    if (!btn) return;

    const brand   = document.getElementById('brandSelect')?.value;
    const dealers = document.querySelectorAll('.dealer-item input:checked');
    const hasBg   = document.getElementById('bgInput')?.files.length > 0 ||
                    document.getElementById('sampleImageInput')?.value;
    const fmt     = document.querySelector('input[name="output_format"]:checked')?.value || '';

    const ready = brand && dealers.length > 0 && hasBg;
    btn.disabled = !ready;

    if (!ready) {
        summary.textContent = 'Select brand, dealerships, and background to generate';
    } else {
        const fmtLabel = fmt === '1080x1080' ? 'Square' : fmt === '1080x1350' ? 'Portrait' : 'Story';
        summary.textContent = `${dealers.length} creative${dealers.length !== 1 ? 's' : ''} · ${fmtLabel} (${fmt})`;
    }
}
