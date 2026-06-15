(function () {
    var startBtn = document.getElementById('startShiftVerification');
    var closeBtn = document.getElementById('cameraScanClose');
    var captureBtn = document.getElementById('capturePhotoButton');
    var modal = document.getElementById('cameraScanModal');
    var video = document.getElementById('cameraScanVideo');
    var canvas = document.getElementById('cameraCanvas');
    var status = document.getElementById('cameraScanStatus');
    var actionArea = document.getElementById('cameraActionArea');
    var preview = document.getElementById('verificationPreview');
    var previewImg = document.getElementById('verificationImg');
    var stream = null;
    var currentForm = null;

    if (!modal || !video || !canvas || !status || !actionArea || !captureBtn) {
        return;
    }

    function updateStatus(message, isError, isSuccess) {
        status.textContent = message;
        status.className = 'camera-scan-status';

        if (isError) {
            status.classList.add('error');
        }

        if (isSuccess) {
            status.classList.add('success');
        }
    }

    function stopCamera() {
        if (stream) {
            stream.getTracks().forEach(function (track) {
                track.stop();
            });
            stream = null;
        }

        video.srcObject = null;
        modal.hidden = true;
        actionArea.hidden = true;
        currentForm = null;
    }

    function requestCamera() {
        updateStatus('Meminta akses kamera...');
        modal.hidden = false;

        FaceVerification.loadModels(function (statusMsg, isError) {
            updateStatus(statusMsg, isError);
        });

        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false })
            .then(function (mediaStream) {
                stream = mediaStream;
                video.srcObject = mediaStream;
                actionArea.hidden = false;

                if (FaceVerification.isLoaded()) {
                    updateStatus('Kamera aktif. Silakan ambil foto.');
                }
            })
            .catch(function (error) {
                stopCamera();
                if (window.POSCore) {
                    window.POSCore.toast('Gagal akses kamera: ' + error.message, 'error');
                }
            });
    }

    if (startBtn) {
        startBtn.addEventListener('click', function () {
            currentForm = document.getElementById('shiftOpenForm');
            requestCamera();
        });
    }

    document.querySelectorAll('.start-close-verification').forEach(function (button) {
        button.addEventListener('click', function () {
            currentForm = button.closest('form');
            requestCamera();
        });
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', stopCamera);
    }

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            stopCamera();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            stopCamera();
        }
    });

    captureBtn.addEventListener('click', async function () {
        if (!currentForm) {
            return;
        }

        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        var data = canvas.toDataURL('image/jpeg', 0.8);
        var photoInput = currentForm.querySelector('input[name*="photo"]');

        if (currentForm.id === 'shiftOpenForm') {
            updateStatus('Mendeteksi wajah pada foto...');

            var loaded = await FaceVerification.loadModels(function (statusMsg, isError) {
                updateStatus(statusMsg, isError);
            });

            if (!loaded) {
                return;
            }

            var hasFace = await FaceVerification.verifyFacePresence(data);
            if (!hasFace) {
                updateStatus('Wajah tidak terdeteksi. Posisikan wajah di depan kamera lalu ambil foto lagi.', true);
                return;
            }

            if (photoInput) {
                photoInput.value = data;
            }

            if (previewImg) {
                previewImg.src = data;
            }

            if (preview) {
                preview.hidden = false;
            }

            stopCamera();
            return;
        }

        updateStatus('Membandingkan wajah dengan foto buka shift...');

        var comparisonLoaded = await FaceVerification.loadModels(function (statusMsg, isError) {
            updateStatus(statusMsg, isError);
        });

        if (!comparisonLoaded) {
            return;
        }

        var openingPhoto = currentForm.getAttribute('data-opening-photo');
        if (!openingPhoto) {
            if (photoInput) {
                photoInput.value = data;
            }
            updateStatus('Foto awal shift tidak tersedia. Sistem lanjut tanpa verifikasi pembanding.', false, true);

            setTimeout(function () {
                currentForm.submit();
                stopCamera();
            }, 600);
            return;
        }

        var result = await FaceVerification.compareFaces(openingPhoto, data);
        if (!result.success) {
            updateStatus('Verifikasi gagal: ' + result.error, true);
            return;
        }

        if (!result.isMatch) {
            updateStatus('Wajah tidak cocok. Kemiripan ' + result.similarity + '%.', true);
            return;
        }

        if (photoInput) {
            photoInput.value = data;
        }

        updateStatus('Verifikasi berhasil. Kemiripan ' + result.similarity + '%. Menutup shift...', false, true);

        setTimeout(function () {
            currentForm.submit();
            stopCamera();
        }, 900);
    });
})();
