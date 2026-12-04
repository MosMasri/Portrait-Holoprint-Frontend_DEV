<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload your portrait photos</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    @include('components.header')
    <main class="flow-page upload-page">
        <div class="flow-intro">
            <p class="eyebrow">Step 01 / Send your portrait</p>
            <h1>Show your<br><em>best side.</em></h1>
            <p>Upload up to three portrait photos before payment.</p>
        </div>
        @if (session('payment_complete'))
        <div class="success-message" role="status">Payment received. Your production slot is reserved.</div>
        @endif
        @if (session('video_submitted'))
        <div class="submitted-panel">
            <span class="upload-icon">✓</span>
            <h2>Your portrait is<br><em>with our team.</em></h2>
            <p>Your payment is confirmed and your photos are ready to be sent to our production API.</p>
        </div>
        @else
        <form class="upload-form" action="{{ route('upload.submit') }}" method="POST" enctype="multipart/form-data" data-upload-pending>
            @csrf
            @if ($errors->any())
            <div class="success-message" role="alert">
                @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
                @endforeach
            </div>
            @endif
            <label class="upload-dropzone" for="portrait-images">
                <span class="upload-icon">↑</span>
                <strong>Choose your portrait photos</strong>
                <span>JPG, PNG or WEBP · up to 3 photos · maximum 10 GB each</span>
                <input id="portrait-images" name="portrait_images[]" type="file" accept="image/jpeg,image/png,image/webp" required>
                <span class="file-name" data-image-name>No photos chosen</span>
            </label>
            <div class="file-list" data-image-list aria-live="polite"></div>
            <div class="upload-fields">
                <label><span>Your name</span><input type="text" name="name" placeholder="Your name" required></label>
                <label><span>Email address</span><input type="email" name="email" placeholder="you@example.com" required></label>
            </div>
            <label class="consent"><input type="checkbox" required><span>I confirm that I have the rights to submit this portrait.</span></label>
            <button class="button button-accent flow-button" type="submit">Continue to payment <span>→</span></button>
            <p class="fine-print">Your portrait is stored privately and processed securely.</p>
        </form>
        @endif
    </main>
    <footer class="site-footer"><span>© {{ date('Y') }} Dutch Holographic Laboratory</span><span>Upload step · In progress</span></footer>
    <script>
        const imageInput = document.querySelector('#portrait-images');

        if (imageInput) {
            const selectedImages = new DataTransfer();
            const imageName = document.querySelector('[data-image-name]');
            const imageList = document.querySelector('[data-image-list]');

            const renderImages = () => {
                imageName.textContent = selectedImages.files.length
                    ? `${selectedImages.files.length} photo${selectedImages.files.length === 1 ? '' : 's'} selected`
                    : 'No photos chosen';
                imageList.replaceChildren(...Array.from(selectedImages.files).map((file, index) => {
                    const item = document.createElement('div');
                    const name = document.createElement('span');
                    const remove = document.createElement('button');

                    item.className = 'file-list-item';
                    name.textContent = file.name;
                    remove.className = 'file-remove';
                    remove.type = 'button';
                    remove.textContent = 'Remove photo';
                    remove.setAttribute('aria-label', `Remove ${file.name}`);
                    remove.addEventListener('click', () => {
                        const remainingImages = new DataTransfer();
                        Array.from(selectedImages.files).forEach((image, imageIndex) => {
                            if (imageIndex !== index) {
                                remainingImages.items.add(image);
                            }
                        });
                        selectedImages.items.clear();
                        Array.from(remainingImages.files).forEach(image => selectedImages.items.add(image));
                        imageInput.files = selectedImages.files;
                        renderImages();
                        updateRequiredFields();
                    });
                    item.append(name, remove);
                    return item;
                }));
            };

            const updateRequiredFields = () => {
                imageInput.required = selectedImages.files.length === 0;
            };

            imageInput.addEventListener('change', function(event) {
                const file = event.target.files[0];

                if (!file) {
                    return;
                }

                if (selectedImages.files.length >= 3) {
                    imageName.textContent = 'Choose no more than three photos';
                } else {
                    selectedImages.items.add(file);
                    imageInput.files = selectedImages.files;
                    renderImages();
                    updateRequiredFields();
                }

            });

            renderImages();
            updateRequiredFields();
        }

        const apiStatus = document.querySelector('[data-api-status]');

        if (apiStatus) {
            const statusMessage = apiStatus.querySelector('[data-status-message]');
            const preview = apiStatus.querySelector('[data-preview]');
            const apiError = apiStatus.querySelector('[data-api-error]');
            const progressWrap = apiStatus.querySelector('[data-progress-wrap]');
            const progressBar = apiStatus.querySelector('[data-progress]');
            const progressValue = apiStatus.querySelector('[data-progress-value]');

            const checkStatus = async () => {
                try {
                    const response = await fetch(apiStatus.dataset.statusUrl, {
                        headers: {
                            Accept: 'application/json'
                        }
                    });
                    const data = await response.json();

                    if (!response.ok || data.status === 'error') {
                        throw new Error('status request failed');
                    }

                    if (data.status === 'ready' && data.preview_url) {
                        progressBar.value = 100;
                        progressValue.textContent = '100%';
                        statusMessage.textContent = 'Your preview is ready.';
                        preview.src = data.preview_url;
                        preview.hidden = false;
                        return;
                    }

                    if (data.status === 'failed') {
                        throw new Error(data.error || 'processing failed');
                    }

                    const progress = Math.min(100, Math.max(0, Math.round((data.progress || 0) * 100)));
                    progressBar.value = progress;
                    progressValue.textContent = `${progress}%`;
                    statusMessage.textContent = `Preparing your preview (${progress}%).`;
                    window.setTimeout(checkStatus, 2000);
                } catch (error) {
                    statusMessage.hidden = true;
                    progressWrap.hidden = true;
                    apiError.hidden = false;
                }
            };

            checkStatus();
        }
    </script>
</body>

</html>