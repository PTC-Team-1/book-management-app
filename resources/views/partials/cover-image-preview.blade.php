<div id="selected-cover-image-preview" class="mt-3" hidden>
    <p class="form-label fw-semibold mb-2">選択した画像</p>
    <img
        id="selected-cover-image"
        class="book-edit-thumbnail img-thumbnail"
        alt="選択した書籍画像のプレビュー"
    >
</div>

<script>
    (() => {
        const input = document.getElementById('cover_image');
        const preview = document.getElementById('selected-cover-image-preview');
        const image = document.getElementById('selected-cover-image');
        let objectUrl;

        input.addEventListener('change', () => {
            const [file] = input.files;

            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
                objectUrl = undefined;
            }

            if (!file) {
                image.removeAttribute('src');
                preview.hidden = true;
                return;
            }

            objectUrl = URL.createObjectURL(file);
            image.src = objectUrl;
            preview.hidden = false;
        });
    })();
</script>
