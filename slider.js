// slider.js
let sliders = [];
let currentSliderIndex = 0;
let currentSlideIndex = 0;

function qs(id){ return document.getElementById(id); }

async function loadSliders() {
    try {
        const res = await fetch('get_sliders.php');
        sliders = await res.json();
        renderSliderList();
        if (sliders.length > 0) {
            currentSliderIndex = 0;
            currentSlideIndex = 0;
            renderMainCarousel();
        } else {
            clearCarousel();
        }
    } catch (err) {
        console.error("Error loading sliders", err);
    }
}

function clearCarousel() {
    qs('slideArea').innerHTML = `<div class="placeholder">No slider available. Create one below.</div>`;
    qs('carousel-info').innerText = '';
}

function renderMainCarousel() {
    if (!sliders || sliders.length === 0) return clearCarousel();
    const slider = sliders[currentSliderIndex];
    const imgs = slider.images;
    // find first non-null image for visible slide; if none show placeholder
    let visibleImage = null;
    let visiblePos = -1;
    for (let i = 0; i < imgs.length; i++) {
        if (imgs[i].image_path) { visibleImage = imgs[i]; visiblePos = i; break; }
    }
    // if currentSlideIndex points to a slot with no image, try to adjust
    if (imgs[currentSlideIndex] && imgs[currentSlideIndex].image_path) {
        visibleImage = imgs[currentSlideIndex];
        visiblePos = currentSlideIndex;
    } else if (visiblePos === -1) {
        // no images uploaded yet
        qs('slideArea').innerHTML = `<div class="placeholder">No images uploaded for this slider yet.</div>`;
        qs('carousel-info').innerText = `${slider.name} — 0 / ${imgs.length}`;
        return;
    }

    qs('slideArea').innerHTML = `<img src="${visibleImage.image_path}" alt="slide">`;
    qs('carousel-info').innerText = `${slider.name} — ${visiblePos + 1} / ${imgs.length}`;
}

function renderSliderList() {
    const listDiv = qs('slider-list');
    listDiv.innerHTML = '';
    sliders.forEach((slider, sIdx) => {
        const container = document.createElement('div');
        container.className = 'slider-card';

        const header = document.createElement('div');
        header.className = 'slider-header';
        header.innerHTML = `<strong>${escapeHtml(slider.name)}</strong>`;
        container.appendChild(header);

        const actionRow = document.createElement('div');
        actionRow.className = 'actions';
        const selectBtn = document.createElement('button');
        selectBtn.innerText = 'Open';
        selectBtn.onclick = () => { currentSliderIndex = sIdx; currentSlideIndex = 0; renderMainCarousel(); };
        actionRow.appendChild(selectBtn);

        const downloadBtn = document.createElement('button');
        downloadBtn.innerText = 'Download';
        downloadBtn.onclick = () => {
            window.location = `download_slider.php?slider_id=${slider.id}`;
        };
        actionRow.appendChild(downloadBtn);

        const delSliderBtn = document.createElement('button');
        delSliderBtn.innerText = 'Delete Slider';
        delSliderBtn.onclick = () => {
            if (!confirm('Delete this slider and all images?')) return;
            fetch('delete_slider.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `slider_id=${encodeURIComponent(slider.id)}`
            }).then(r => r.json()).then(resp => {
                if (resp.success) loadSliders();
                else alert('Error: ' + resp.message);
            });
        };
        actionRow.appendChild(delSliderBtn);

        container.appendChild(actionRow);

        // thumbnails
        const thumbs = document.createElement('div');
        thumbs.className = 'thumbs';
        slider.images.forEach(img => {
            const thumb = document.createElement('div');
            thumb.className = 'thumb';

            const imgEl = document.createElement('div');
            if (img.image_path) {
                imgEl.innerHTML = `<img src="${img.image_path}" alt="thumb">`;
            } else {
                imgEl.innerHTML = `<div class="empty-slot">Empty</div>`;
            }
            thumb.appendChild(imgEl);

            const controls = document.createElement('div');
            controls.className = 'thumb-controls';

            // Replace form
            const replaceInput = document.createElement('input');
            replaceInput.type = 'file';
            replaceInput.accept = 'image/*';
            replaceInput.onchange = () => {
                if (!replaceInput.files || replaceInput.files.length === 0) return;
                const fd = new FormData();
                fd.append('image_id', img.id);
                fd.append('image', replaceInput.files[0]);

                fetch('replace_image.php', {
                    method: 'POST',
                    body: fd
                }).then(r => r.json()).then(resp => {
                    if (resp.success) { loadSliders(); }
                    else alert('Error: ' + resp.message);
                }).catch(e => alert('Network error'));
            };
            controls.appendChild(replaceInput);

            // Clear (delete) image
            const delBtn = document.createElement('button');
            delBtn.innerText = 'Delete Image';
            delBtn.onclick = () => {
                if (!confirm('Remove image from this slot?')) return;
                fetch('delete_image.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `image_id=${encodeURIComponent(img.id)}`
                }).then(r => r.json()).then(resp => {
                    if (resp.success) loadSliders();
                    else alert('Error: ' + resp.message);
                });
            };
            controls.appendChild(delBtn);

            thumb.appendChild(controls);
            thumbs.appendChild(thumb);
        });

        container.appendChild(thumbs);
        listDiv.appendChild(container);
    });
}

// Simple HTML escape
function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function(m) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]; });
}

/* Carousel controls */
qs('prevBtn').addEventListener('click', () => {
    if (!sliders[currentSliderIndex]) return;
    const imgs = sliders[currentSliderIndex].images;
    currentSlideIndex = (currentSlideIndex - 1 + imgs.length) % imgs.length;
    renderMainCarousel();
});
qs('nextBtn').addEventListener('click', () => {
    if (!sliders[currentSliderIndex]) return;
    const imgs = sliders[currentSliderIndex].images;
    currentSlideIndex = (currentSlideIndex + 1) % imgs.length;
    renderMainCarousel();
});

/* Create Slider modal logic */
qs('createSliderBtn').addEventListener('click', () => {
    qs('createSliderModal').style.display = 'block';
    buildImageInputs();
});
qs('closeModal').addEventListener('click', () => {
    qs('createSliderModal').style.display = 'none';
    qs('messageBox').innerText = '';
    qs('sliderForm').reset();
});

qs('slideCount').addEventListener('change', buildImageInputs);

function buildImageInputs() {
    const count = parseInt(qs('slideCount').value || '4', 10);
    const uploads = qs('imageUploads');
    uploads.innerHTML = '';
    for (let i = 0; i < count; i++) {
        const row = document.createElement('div');
        row.className = 'upload-row';
        row.innerHTML = `
            <label>Slide ${i+1} (optional)</label>
            <input type="file" name="images[]" accept="image/*">
        `;
        uploads.appendChild(row);
    }
}

qs('sliderForm').addEventListener('submit', function(e){
    e.preventDefault();
    const form = e.target;
    const fd = new FormData(form);
    qs('messageBox').innerText = 'Saving...';

    fetch('create_slider.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(resp => {
            if (resp.success) {
                qs('messageBox').innerText = 'Saved!';
                qs('createSliderModal').style.display = 'none';
                form.reset();
                loadSliders();
            } else {
                qs('messageBox').innerText = 'Error: ' + resp.message;
            }
        }).catch(err => {
            qs('messageBox').innerText = 'Network error';
            console.error(err);
        });
});

// initial load
loadSliders();
