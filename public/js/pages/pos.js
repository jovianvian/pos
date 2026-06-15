(function () {
    var app = document.getElementById('posApp');
    if (!app) return;

    var cart = {};
    var productGrid = document.getElementById('productGrid');
    var cartItems = document.getElementById('cartItems');
    var barcodeScan = document.getElementById('barcodeScan');
    var barcodeScanButton = document.getElementById('barcodeScanButton');
    var cameraScanButton = document.getElementById('cameraScanButton');
    var cameraScanModal = document.getElementById('cameraScanModal');
    var cameraScanClose = document.getElementById('cameraScanClose');
    var cameraScanVideo = document.getElementById('cameraScanVideo');
    var cameraScanStatus = document.getElementById('cameraScanStatus');
    var search = document.getElementById('productSearch');
    var categoryFilter = document.getElementById('categoryFilter');
    var serviceMode = document.getElementById('serviceMode');
    var tableField = document.getElementById('tableField');
    var diningTable = document.getElementById('diningTable');
    var customerId = document.getElementById('customerId');
    var paymentMethod = document.getElementById('paymentMethod');
    var paidAmount = document.getElementById('paidAmount');
    var promoCode = document.getElementById('promoCode');
    var manualDiscount = document.getElementById('manualDiscount');
    var orderNotes = document.getElementById('orderNotes');
    var checkoutButton = document.getElementById('checkoutButton');
    var clearCart = document.getElementById('clearCart');
    var subtotalTotal = document.getElementById('subtotalTotal');
    var taxTotal = document.getElementById('taxTotal');
    var discountTotal = document.getElementById('discountTotal');
    var serviceChargeTotal = document.getElementById('serviceChargeTotal');
    var grandTotal = document.getElementById('grandTotal');
    var changeAmount = document.getElementById('changeAmount');
    var messageBox = document.getElementById('posMessage');
    var cartCountLabel = document.getElementById('cartCount');
    var posMobileTabs = document.getElementById('posMobileTabs');
    var posProductsSection = document.getElementById('posProductsSection');
    var posCartSection = document.getElementById('posCartSection');

    function updateCartCount() {
        if (!cartCountLabel) return;
        var count = Object.keys(cart).reduce(function (sum, key) {
            return sum + cart[key].qty;
        }, 0);
        cartCountLabel.textContent = count;
    }

    function switchMobileTab(tabName) {
        if (!posProductsSection || !posCartSection || !posMobileTabs) return;

        if (tabName === 'cart') {
            posProductsSection.hidden = true;
            posCartSection.hidden = false;
        } else {
            posProductsSection.hidden = false;
            posCartSection.hidden = true;
        }

        posMobileTabs.querySelectorAll('.tab-link').forEach(function (btn) {
            btn.classList.toggle('active', btn.getAttribute('data-pos-tab') === tabName);
        });
    }

    if (posMobileTabs) {
        posMobileTabs.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-pos-tab]');
            if (btn) switchMobileTab(btn.getAttribute('data-pos-tab'));
        });
        // Set initial state for mobile
        if (window.innerWidth <= 1024) {
            switchMobileTab('products');
        }
    }

    window.addEventListener('resize', function () {
        if (window.innerWidth > 1024) {
            if (posProductsSection) posProductsSection.hidden = false;
            if (posCartSection) posCartSection.hidden = false;
        } else {
            // Re-apply current tab if we just crossed the breakpoint
            var activeTab = posMobileTabs ? posMobileTabs.querySelector('.tab-link.active') : null;
            if (activeTab) switchMobileTab(activeTab.getAttribute('data-pos-tab'));
        }
    });

    var taxRate = Number(app.getAttribute('data-tax-rate') || 0);
    var serviceChargeRate = Number(app.getAttribute('data-service-charge-rate') || 0);
    var serviceChargeEnabled = app.getAttribute('data-service-charge-enabled') === '1';
    var modifierModal = document.getElementById('modifierModal');
    var modifierModalTitle = document.getElementById('modifierModalTitle');
    var modifierOptions = document.getElementById('modifierOptions');
    var modifierItemNote = document.getElementById('modifierItemNote');
    var modifierClose = document.getElementById('modifierClose');
    var modifierSkip = document.getElementById('modifierSkip');
    var modifierConfirm = document.getElementById('modifierConfirm');
    var pendingProduct = null;
    var cameraStream = null;
    var cameraDetector = null;
    var cameraScanning = false;
    var cameraMode = 'scan'; // 'scan' or 'verify'
    var lastDetectedCode = '';
    var lastDetectedAt = 0;
    var globalScanBuffer = '';
    var globalScanTimer = null;
    var globalScanLastAt = 0;

    var startShiftVerification = document.getElementById('startShiftVerification');
    var capturePhotoButton = document.getElementById('capturePhotoButton');
    var cameraActionArea = document.getElementById('cameraActionArea');
    var cameraModalTitle = document.getElementById('cameraModalTitle');
    var cameraModalDesc = document.getElementById('cameraModalDesc');
    var cameraCanvas = document.getElementById('cameraCanvas');
    var verificationPhoto = document.getElementById('verificationPhoto');
    var verificationPreview = document.getElementById('verificationPreview');
    var verificationImg = document.getElementById('verificationImg');
    var cameraScanGuide = document.getElementById('cameraScanGuide');

    function money(value) {
        return window.POSCore ? window.POSCore.formatRupiah(value) : 'Rp ' + Number(value || 0).toLocaleString('id-ID');
    }

    function totals() {
        var subtotal = Object.keys(cart).reduce(function (sum, key) {
            return sum + (cart[key].qty * cart[key].price);
        }, 0);
        var discount = Math.min(subtotal, Number(manualDiscount ? manualDiscount.value || 0 : 0));
        var taxableSubtotal = Math.max(0, subtotal - discount);
        var tax = Math.round(taxableSubtotal * (taxRate / 100));
        var serviceCharge = serviceChargeEnabled ? Math.round(taxableSubtotal * (serviceChargeRate / 100)) : 0;
        var grand = taxableSubtotal + tax + serviceCharge;
        var paid = Number(paidAmount.value || 0);
        return { subtotal: subtotal, discount: discount, tax: tax, serviceCharge: serviceCharge, grand: grand, change: Math.max(0, paid - grand) };
    }

    function itemLabel(item) {
        var names = (item.modifiers || []).map(function (modifier) {
            return modifier.name;
        });
        var parts = [];
        if (names.length) parts.push(names.join(', '));
        if (item.note) parts.push('Catatan: ' + item.note);
        return parts.join(' | ');
    }

    function renderCart() {
        var html = '';
        Object.keys(cart).forEach(function (key) {
            var item = cart[key];
            var label = itemLabel(item);
            var encodedKey = encodeURIComponent(item.key);
            html += '<div class="cart-row">';
            html += '<div class="cart-row-main"><strong>' + escapeHtml(item.name) + '</strong><small>' + money(item.price) + '</small></div>';
            if (label) html += '<div class="cart-row-note">' + escapeHtml(label) + '</div>';
            html += '<div class="qty-control">';
            html += '<button type="button" data-qty-minus="' + encodedKey + '">-</button>';
            html += '<span>' + item.qty + '</span>';
            html += '<button type="button" data-qty-plus="' + encodedKey + '">+</button>';
            html += '</div>';
            html += '<strong>' + money(item.qty * item.price) + '</strong>';
            html += '<button type="button" class="cart-remove" data-remove="' + encodedKey + '">x</button>';
            html += '</div>';
        });

        cartItems.innerHTML = html || '<div class="empty-state">Belum ada item di keranjang.</div>';
        var total = totals();
        subtotalTotal.textContent = money(total.subtotal);
        if (discountTotal) discountTotal.textContent = money(total.discount);
        taxTotal.textContent = money(total.tax);
        serviceChargeTotal.textContent = money(total.serviceCharge);
        grandTotal.textContent = money(total.grand);
        changeAmount.textContent = money(total.change);
        updateCartCount();
    }

    function escapeHtml(value) {
        return String(value || '').replace(/[&<>"']/g, function (match) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[match];
        });
    }

    function parseModifiers(button) {
        try {
            return JSON.parse(button.getAttribute('data-product-modifiers') || '[]');
        } catch (error) {
            return [];
        }
    }

    function selectedModifierPayload() {
        if (!modifierOptions) return [];

        return Array.from(modifierOptions.querySelectorAll('input[type="checkbox"]:checked')).map(function (field) {
            return {
                id: Number(field.value),
                name: field.getAttribute('data-modifier-name') || 'Modifier',
                price_delta: Number(field.getAttribute('data-modifier-price') || 0)
            };
        });
    }

    function cartKey(productId, modifiers, note) {
        var modifierIds = modifiers.map(function (modifier) {
            return modifier.id;
        }).sort(function (a, b) {
            return a - b;
        }).join(',');

        return [productId, modifierIds, (note || '').trim().toLowerCase()].join('|');
    }

    function addProduct(button, selectedModifiers, itemNote) {
        var id = button.getAttribute('data-product-id');
        var modifiers = selectedModifiers || [];
        var note = (itemNote || '').trim();
        var modifierTotal = modifiers.reduce(function (sum, modifier) {
            return sum + Number(modifier.price_delta || 0);
        }, 0);
        var key = cartKey(id, modifiers, note);

        if (!cart[key]) {
            cart[key] = {
                key: key,
                id: Number(id),
                name: button.getAttribute('data-product-name'),
                price: Number(button.getAttribute('data-product-price') || 0) + modifierTotal,
                basePrice: Number(button.getAttribute('data-product-price') || 0),
                modifiers: modifiers,
                note: note,
                qty: 0
            };
        }
        cart[key].qty += 1;
        renderCart();
    }

    function productCards() {
        return Array.from(productGrid.querySelectorAll('.product-item'));
    }

    function findProductByBarcode(code) {
        var value = String(code || '').trim().toLowerCase();
        if (!value) return null;

        return productCards().find(function (card) {
            return String(card.getAttribute('data-product-barcode') || '').trim().toLowerCase() === value;
        }) || productCards().find(function (card) {
            return String(card.getAttribute('data-product-sku') || '').trim().toLowerCase() === value;
        }) || null;
    }

    function handleScannedCode(code, source) {
        code = String(code || '').trim();
        if (!code) {
            setMessage('Masukkan atau scan barcode terlebih dahulu.', 'error');
            return false;
        }

        var product = findProductByBarcode(code);
        if (!product) {
            setMessage('Produk dengan barcode/SKU "' + code + '" tidak ditemukan.', 'error');
            if (cameraScanStatus && source === 'camera') {
                cameraScanStatus.textContent = 'Kode "' + code + '" tidak ditemukan. Coba dekatkan kamera atau cek data barcode produk.';
            }
            if (barcodeScan && source !== 'camera') barcodeScan.select();
            return false;
        }

        openModifierModal(product);
        setMessage('Produk "' + (product.getAttribute('data-product-name') || code) + '" ditambahkan dari barcode.', 'success');
        if (barcodeScan) barcodeScan.value = '';
        if (source === 'camera') {
            stopCameraScanner();
        } else if (barcodeScan) {
            barcodeScan.focus();
        }
        return true;
    }

    function scanBarcode() {
        if (!barcodeScan) return;
        handleScannedCode(barcodeScan.value, 'manual');
    }

    function focusBarcodeScan(selectValue) {
        if (!barcodeScan || cameraScanning || (modifierModal && !modifierModal.hidden)) return;
        window.setTimeout(function () {
            if (!barcodeScan || cameraScanning || (modifierModal && !modifierModal.hidden)) return;
            barcodeScan.focus({ preventScroll: true });
            if (selectValue) barcodeScan.select();
        }, 0);
    }

    function isEditableTarget(target) {
        if (!target) return false;
        var tag = String(target.tagName || '').toLowerCase();
        return target.isContentEditable || tag === 'input' || tag === 'textarea' || tag === 'select';
    }

    function shouldCaptureGlobalScan(event) {
        if (!barcodeScan || event.ctrlKey || event.altKey || event.metaKey) return false;
        if (cameraScanning || (modifierModal && !modifierModal.hidden)) return false;
        if (isEditableTarget(event.target)) return event.target === barcodeScan;
        return true;
    }

    function resetGlobalScanBufferSoon() {
        if (globalScanTimer) window.clearTimeout(globalScanTimer);
        globalScanTimer = window.setTimeout(function () {
            if (globalScanBuffer.length >= 6) {
                var code = globalScanBuffer;
                globalScanBuffer = '';
                if (barcodeScan) barcodeScan.value = code;
                handleScannedCode(code, 'scanner');
                focusBarcodeScan(false);
                return;
            }

            globalScanBuffer = '';
        }, 180);
    }

    function captureGlobalScan(event) {
        if (!shouldCaptureGlobalScan(event)) return;

        if (event.key === 'Enter') {
            var code = barcodeScan === event.target ? barcodeScan.value : globalScanBuffer;
            if (code) {
                event.preventDefault();
                if (globalScanTimer) window.clearTimeout(globalScanTimer);
                if (barcodeScan) barcodeScan.value = code;
                scanBarcode();
                globalScanBuffer = '';
            }
            focusBarcodeScan(false);
            return;
        }

        if (event.key.length !== 1) return;

        var now = Date.now();
        if (now - globalScanLastAt > 180) globalScanBuffer = '';
        globalScanLastAt = now;
        globalScanBuffer += event.key;
        resetGlobalScanBufferSoon();

        if (event.target !== barcodeScan && barcodeScan) {
            barcodeScan.value = globalScanBuffer;
        }
    }

    function setCameraStatus(text, type) {
        if (!cameraScanStatus) return;
        cameraScanStatus.textContent = text;
        cameraScanStatus.className = 'camera-scan-status ' + (type || '');
    }

    function stopCameraScanner() {
        cameraScanning = false;
        if (cameraStream) {
            cameraStream.getTracks().forEach(function (track) {
                track.stop();
            });
            cameraStream = null;
        }
        if (cameraScanVideo) cameraScanVideo.srcObject = null;
        if (cameraScanModal) cameraScanModal.hidden = true;
        if (cameraActionArea) cameraActionArea.hidden = true;
        if (cameraScanGuide) cameraScanGuide.hidden = false;
    }

    function detectCameraFrame() {
        if (!cameraScanning || cameraMode !== 'scan' || !cameraDetector || !cameraScanVideo) return;

        if (cameraScanVideo.readyState >= 2) {
            cameraDetector.detect(cameraScanVideo)
                .then(function (codes) {
                    if (!cameraScanning || !codes || !codes.length) return;

                    var rawValue = codes[0].rawValue || '';
                    var now = Date.now();
                    if (!rawValue || (rawValue === lastDetectedCode && now - lastDetectedAt < 1200)) return;

                    lastDetectedCode = rawValue;
                    lastDetectedAt = now;
                    setCameraStatus('Kode terbaca: ' + rawValue + '. Mencocokkan produk...', 'success');
                    handleScannedCode(rawValue, 'camera');
                })
                .catch(function () {
                    setCameraStatus('Scanner kamera gagal membaca frame. Coba tutup lalu buka lagi.', 'error');
                });
        }

        if (cameraScanning) window.requestAnimationFrame(detectCameraFrame);
    }

    function startCameraScanner(mode) {
        cameraMode = mode || 'scan';
        if (!cameraScanModal || !cameraScanVideo) return;

        if (cameraMode === 'scan' && !('BarcodeDetector' in window)) {
            setMessage('Browser ini belum mendukung scanner kamera. Gunakan Chrome Android/Edge terbaru, scanner fisik, atau input manual.', 'error');
            return;
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setMessage('Akses kamera tidak tersedia di browser ini.', 'error');
            return;
        }

        stopCameraScanner();
        cameraScanModal.hidden = false;
        
        if (cameraMode === 'verify') {
            if (cameraModalTitle) cameraModalTitle.textContent = 'Verifikasi Muka';
            if (cameraModalDesc) cameraModalDesc.textContent = 'Arahkan wajah ke kamera dan klik tombol di bawah untuk ambil foto.';
            if (cameraActionArea) cameraActionArea.hidden = false;
            if (cameraScanGuide) cameraScanGuide.hidden = true;
            setCameraStatus('Siap untuk verifikasi...', '');

            // Load face api models in the background
            FaceVerification.loadModels(function(statusMsg, isError) {
                setCameraStatus(statusMsg, isError ? 'error' : '');
            });
        } else {
            if (cameraModalTitle) cameraModalTitle.textContent = 'Scan Barcode / QR Produk';
            if (cameraModalDesc) cameraModalDesc.textContent = 'Arahkan kamera ke barcode produk. Jika kode cocok, produk langsung masuk keranjang.';
            if (cameraActionArea) cameraActionArea.hidden = true;
            if (cameraScanGuide) cameraScanGuide.hidden = false;
            setCameraStatus('Meminta akses kamera...', '');
        }

        navigator.mediaDevices.getUserMedia({
            video: { facingMode: cameraMode === 'scan' ? { ideal: 'environment' } : 'user' },
            audio: false
        })
            .then(function (stream) {
                cameraStream = stream;
                cameraScanVideo.srcObject = stream;
                return cameraScanVideo.play();
            })
            .then(function () {
                if (cameraMode === 'scan') {
                    cameraDetector = new window.BarcodeDetector({
                        formats: [
                            'qr_code',
                            'code_128',
                            'code_39',
                            'code_93',
                            'ean_13',
                            'ean_8',
                            'upc_a',
                            'upc_e',
                            'itf',
                            'codabar'
                        ]
                    });
                    lastDetectedCode = '';
                    lastDetectedAt = 0;
                    cameraScanning = true;
                    setCameraStatus('Kamera aktif. Arahkan ke barcode produk.', '');
                    window.requestAnimationFrame(detectCameraFrame);
                } else {
                    cameraScanning = true;
                    setCameraStatus('Kamera aktif. Silakan ambil foto.', '');
                }
            })
            .catch(function (error) {
                stopCameraScanner();
                var message = error && error.name === 'NotAllowedError'
                    ? 'Izin kamera ditolak. Aktifkan permission kamera browser untuk menggunakan scan kamera.'
                    : 'Kamera tidak bisa dibuka. Pastikan halaman dibuka lewat HTTPS atau localhost.';
                setMessage(message, 'error');
            });
    }

    async function capturePhoto() {
        if (!cameraScanVideo || !cameraCanvas) return;

        var context = cameraCanvas.getContext('2d');
        cameraCanvas.width = cameraScanVideo.videoWidth;
        cameraCanvas.height = cameraScanVideo.videoHeight;
        context.drawImage(cameraScanVideo, 0, 0, cameraCanvas.width, cameraCanvas.height);

        var dataUrl = cameraCanvas.toDataURL('image/jpeg', 0.8);

        if (cameraMode === 'verify') {
            setCameraStatus('Mendeteksi wajah pada foto... Mohon tunggu...', '');
            
            // Ensure models are loaded
            var loaded = await FaceVerification.loadModels(function(statusMsg, isError) {
                setCameraStatus(statusMsg, isError ? 'error' : '');
            });
            
            if (!loaded) {
                setCameraStatus('Gagal memuat model pendeteksi wajah.', 'error');
                return;
            }

            var hasFace = await FaceVerification.verifyFacePresence(dataUrl);
            if (!hasFace) {
                setCameraStatus('Wajah tidak terdeteksi! Silakan posisikan wajah di depan kamera dan ambil foto lagi.', 'error');
                return;
            }
        }

        if (verificationPhoto) verificationPhoto.value = dataUrl;
        if (verificationImg) verificationImg.src = dataUrl;
        if (verificationPreview) verificationPreview.hidden = false;

        stopCameraScanner();
        setMessage('Foto verifikasi wajah terekam.', 'success');
    }

    function openModifierModal(button) {
        var modifiers = parseModifiers(button);
        pendingProduct = button;

        if (!modifiers.length) {
            addProduct(button, [], '');
            return;
        }

        modifierModalTitle.textContent = button.getAttribute('data-product-name') || 'Pilih Add-on';
        modifierItemNote.value = '';
        modifierOptions.innerHTML = modifiers.map(function (modifier) {
            return [
                '<label class="modifier-option">',
                '<input type="checkbox" value="' + modifier.id + '" data-modifier-name="' + escapeHtml(modifier.name) + '" data-modifier-price="' + Number(modifier.price_delta || 0) + '">',
                '<span>' + escapeHtml(modifier.name) + '</span>',
                '<strong>+' + money(modifier.price_delta || 0) + '</strong>',
                '</label>'
            ].join('');
        }).join('');
        modifierModal.hidden = false;
    }

    function closeModifierModal() {
        if (!modifierModal) return;
        modifierModal.hidden = true;
        pendingProduct = null;
    }

    function filterProducts() {
        var needle = (search.value || '').toLowerCase().trim();
        var category = categoryFilter.value;
        productCards().forEach(function (card) {
            var haystack = [
                card.getAttribute('data-product-name'),
                card.getAttribute('data-product-sku'),
                card.getAttribute('data-product-barcode')
            ].join(' ').toLowerCase();
            var categoryMatches = !category || card.getAttribute('data-product-category') === category;
            card.style.display = haystack.indexOf(needle) !== -1 && categoryMatches ? '' : 'none';
        });
    }

    function setMessage(text, type, receiptUrl) {
        messageBox.textContent = '';
        messageBox.className = 'pos-message ' + (type || '');
        if (!text) return;

        var span = document.createElement('span');
        span.textContent = text;
        messageBox.appendChild(span);

        if (receiptUrl) {
            var link = document.createElement('a');
            link.href = receiptUrl;
            link.textContent = ' Lihat Receipt';
            link.className = 'pos-receipt-link';
            messageBox.appendChild(link);
        }
    }

    function payload() {
        return {
            branch_id: Number(new URLSearchParams(window.location.search).get('branch_id') || document.querySelector('[name="branch_id"]')?.value || 0),
            service_mode: serviceMode.value,
            dining_table_id: diningTable && diningTable.value ? Number(diningTable.value) : null,
            customer_id: customerId && customerId.value ? Number(customerId.value) : null,
            idempotency_key: crypto.randomUUID ? crypto.randomUUID() : String(Date.now()) + Math.random(),
            payment_method_id: Number(paymentMethod.value),
            paid_amount: Number(paidAmount.value || 0),
            promo_code: promoCode && promoCode.value ? promoCode.value : null,
            manual_discount: manualDiscount && manualDiscount.value ? Number(manualDiscount.value) : 0,
            notes: orderNotes.value || null,
            items: Object.keys(cart).map(function (key) {
                return {
                    product_id: cart[key].id,
                    qty: cart[key].qty,
                    modifier_ids: (cart[key].modifiers || []).map(function (modifier) {
                        return modifier.id;
                    }),
                    note: cart[key].note || null
                };
            })
        };
    }

    productGrid.addEventListener('click', function (event) {
        var button = event.target.closest('.product-item');
        if (button) openModifierModal(button);
    });

    cartItems.addEventListener('click', function (event) {
        var plus = event.target.closest('[data-qty-plus]');
        var minus = event.target.closest('[data-qty-minus]');
        var remove = event.target.closest('[data-remove]');
        if (plus) cart[decodeURIComponent(plus.dataset.qtyPlus)].qty += 1;
        if (minus) {
            var minusKey = decodeURIComponent(minus.dataset.qtyMinus);
            cart[minusKey].qty -= 1;
            if (cart[minusKey].qty <= 0) delete cart[minusKey];
        }
        if (remove) delete cart[decodeURIComponent(remove.dataset.remove)];
        renderCart();
    });

    if (modifierClose) modifierClose.addEventListener('click', closeModifierModal);
    if (modifierSkip) modifierSkip.addEventListener('click', function () {
        if (pendingProduct) addProduct(pendingProduct, [], modifierItemNote.value);
        closeModifierModal();
    });
    if (modifierConfirm) modifierConfirm.addEventListener('click', function () {
        if (pendingProduct) addProduct(pendingProduct, selectedModifierPayload(), modifierItemNote.value);
        closeModifierModal();
    });

    search.addEventListener('input', filterProducts);
    if (barcodeScan) {
        barcodeScan.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                scanBarcode();
            }
        });
        barcodeScan.addEventListener('blur', function (event) {
            if (!isEditableTarget(event.relatedTarget)) {
                focusBarcodeScan(false);
            }
        });
    }
    if (barcodeScanButton) barcodeScanButton.addEventListener('click', scanBarcode);
    if (cameraScanButton) cameraScanButton.addEventListener('click', function() { startCameraScanner('scan'); });
    if (startShiftVerification) startShiftVerification.addEventListener('click', function() { startCameraScanner('verify'); });
    if (capturePhotoButton) capturePhotoButton.addEventListener('click', capturePhoto);
    if (cameraScanClose) cameraScanClose.addEventListener('click', stopCameraScanner);
    if (cameraScanModal) {
        cameraScanModal.addEventListener('click', function (event) {
            if (event.target === cameraScanModal) stopCameraScanner();
        });
    }
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            stopCameraScanner();
            closeModifierModal();
        }
        captureGlobalScan(event);
    }, true);
    document.addEventListener('pointerup', function (event) {
        if (!isEditableTarget(event.target)) {
            focusBarcodeScan(false);
        }
    }, true);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) focusBarcodeScan(false);
    });
    window.addEventListener('focus', function () {
        focusBarcodeScan(false);
    });
    categoryFilter.addEventListener('change', filterProducts);
    paidAmount.addEventListener('input', renderCart);
    if (manualDiscount) manualDiscount.addEventListener('input', renderCart);
    serviceMode.addEventListener('change', function () {
        tableField.hidden = serviceMode.value !== 'dine_in';
    });
    clearCart.addEventListener('click', function () {
        cart = {};
        renderCart();
    });

    checkoutButton.addEventListener('click', function () {
        var data = payload();
        if (!data.items.length) {
            setMessage('Keranjang masih kosong.', 'error');
            return;
        }

        checkoutButton.disabled = true;
        setMessage('Menyimpan transaksi...', '');

        fetch(app.getAttribute('data-checkout-url'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify(data)
        })
            .then(function (response) {
                return response.json().then(function (json) {
                    if (!response.ok) throw json;
                    return json;
                });
            })
            .then(function (json) {
                cart = {};
                paidAmount.value = '';
                orderNotes.value = '';
                renderCart();
                setMessage(json.message + ' Invoice: ' + json.order.invoice_number + ' | Antrean: ' + json.order.queue_number, 'success', json.receipt_url);
            })
            .catch(function (error) {
                var text = error.message || (error.errors ? Object.values(error.errors)[0][0] : 'Transaksi gagal disimpan.');
                setMessage(text, 'error');
            })
            .finally(function () {
                checkoutButton.disabled = false;
            });
    });

    renderCart();
    focusBarcodeScan(false);
})();
