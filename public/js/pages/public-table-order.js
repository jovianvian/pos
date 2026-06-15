(function () {
    function formatRupiah(value) {
        return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
    }

    function initPublicTableOrder(root) {
        var cart = new Map();
        var itemsContainer = root.querySelector('[data-public-cart-items]');
        var totalEl = root.querySelector('[data-public-total]');
        var payloadInput = root.querySelector('[data-public-order-payload]');
        var submitButton = root.querySelector('[data-public-submit]');
        var form = root.querySelector('[data-public-order-form]');
        var modifierModal = root.querySelector('#publicModifierModal');
        var modifierTitle = root.querySelector('#publicModifierTitle');
        var modifierOptions = root.querySelector('[data-public-modifier-options]');
        var modifierNote = root.querySelector('[data-public-modifier-note]');
        var modifierClose = root.querySelector('[data-public-modifier-close]');
        var modifierSkip = root.querySelector('[data-public-modifier-skip]');
        var modifierConfirm = root.querySelector('[data-public-modifier-confirm]');
        var pendingProduct = null;

        if (!itemsContainer || !totalEl || !payloadInput || !submitButton || !form) {
            return;
        }

        function syncPayload() {
            var items = Array.from(cart.values()).map(function (item) {
                return {
                    product_id: item.id,
                    qty: item.qty,
                    modifier_ids: item.modifiers.map(function (modifier) {
                        return modifier.id;
                    }),
                    note: item.note || null
                };
            });
            payloadInput.value = JSON.stringify({ items: items });
            submitButton.disabled = items.length === 0;
        }

        function renderCart() {
            var total = 0;

            if (cart.size === 0) {
                itemsContainer.innerHTML = '<div class="empty-state">Belum ada item.</div>';
                totalEl.textContent = formatRupiah(0);
                syncPayload();
                return;
            }

            itemsContainer.innerHTML = '';
            cart.forEach(function (item) {
                total += item.price * item.qty;

                var row = document.createElement('div');
                row.className = 'public-cart-row';
                row.innerHTML = [
                    '<div>',
                    '<strong></strong>',
                    '<small></small>',
                    '<em></em>',
                    '</div>',
                    '<div class="public-cart-actions">',
                    '<button type="button" data-public-minus>-</button>',
                    '<span></span>',
                    '<button type="button" data-public-plus>+</button>',
                    '<button type="button" data-public-remove>Hapus</button>',
                    '</div>'
                ].join('');

                row.dataset.cartKey = item.key;
                row.querySelector('strong').textContent = item.name;
                row.querySelector('small').textContent = formatRupiah(item.price);
                row.querySelector('em').textContent = itemLabel(item);
                row.querySelector('span').textContent = item.qty + 'x';
                itemsContainer.appendChild(row);
            });

            totalEl.textContent = formatRupiah(total);
            syncPayload();
        }

        function itemLabel(item) {
            var parts = item.modifiers.map(function (modifier) {
                return modifier.name;
            });
            if (item.note) parts.push('Catatan: ' + item.note);
            return parts.join(' | ');
        }

        function parseModifiers(button) {
            try {
                return JSON.parse(button.getAttribute('data-product-modifiers') || '[]');
            } catch (error) {
                return [];
            }
        }

        function cartKey(productId, modifiers, note) {
            var ids = modifiers.map(function (modifier) {
                return modifier.id;
            }).sort(function (a, b) {
                return a - b;
            }).join(',');

            return [productId, ids, (note || '').trim().toLowerCase()].join('|');
        }

        function selectedModifiers() {
            return Array.from(modifierOptions.querySelectorAll('input[type="checkbox"]:checked')).map(function (field) {
                return {
                    id: Number(field.value),
                    name: field.getAttribute('data-modifier-name') || 'Modifier',
                    price_delta: Number(field.getAttribute('data-modifier-price') || 0)
                };
            });
        }

        function escapeHtml(value) {
            return String(value || '').replace(/[&<>"']/g, function (match) {
                return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[match];
            });
        }

        function addItem(button, modifiers, note) {
            var id = Number(button.dataset.productId);
            var modifierRows = modifiers || [];
            var noteText = (note || '').trim();
            var modifierTotal = modifierRows.reduce(function (sum, modifier) {
                return sum + Number(modifier.price_delta || 0);
            }, 0);
            var key = cartKey(id, modifierRows, noteText);
            var current = cart.get(key) || {
                key: key,
                id: id,
                name: button.dataset.productName || 'Menu',
                price: Number(button.dataset.productPrice || 0) + modifierTotal,
                modifiers: modifierRows,
                note: noteText,
                qty: 0
            };
            current.qty += 1;
            cart.set(key, current);
            renderCart();
        }

        function openModifierModal(button) {
            var modifiers = parseModifiers(button);
            pendingProduct = button;

            if (!modifiers.length) {
                addItem(button, [], '');
                return;
            }

            modifierTitle.textContent = button.dataset.productName || 'Pilih Add-on';
            modifierNote.value = '';
            modifierOptions.innerHTML = modifiers.map(function (modifier) {
                return [
                    '<label class="modifier-option">',
                    '<input type="checkbox" value="' + modifier.id + '" data-modifier-name="' + escapeHtml(modifier.name) + '" data-modifier-price="' + Number(modifier.price_delta || 0) + '">',
                    '<span>' + escapeHtml(modifier.name) + '</span>',
                    '<strong>+' + formatRupiah(modifier.price_delta || 0) + '</strong>',
                    '</label>'
                ].join('');
            }).join('');
            modifierModal.hidden = false;
        }

        function closeModifierModal() {
            modifierModal.hidden = true;
            pendingProduct = null;
        }

        root.addEventListener('click', function (event) {
            var addButton = event.target.closest('[data-public-add-item]');
            if (addButton) {
                openModifierModal(addButton);
                return;
            }

            var row = event.target.closest('.public-cart-row');
            if (!row) return;

            var item = cart.get(row.dataset.cartKey);
            if (!item) return;

            if (event.target.closest('[data-public-plus]')) {
                item.qty += 1;
                cart.set(item.key, item);
            }

            if (event.target.closest('[data-public-minus]')) {
                item.qty -= 1;
                if (item.qty <= 0) {
                    cart.delete(item.key);
                } else {
                    cart.set(item.key, item);
                }
            }

            if (event.target.closest('[data-public-remove]')) {
                cart.delete(item.key);
            }

            renderCart();
        });

        if (modifierClose) modifierClose.addEventListener('click', closeModifierModal);
        if (modifierSkip) modifierSkip.addEventListener('click', function () {
            if (pendingProduct) addItem(pendingProduct, [], modifierNote.value);
            closeModifierModal();
        });
        if (modifierConfirm) modifierConfirm.addEventListener('click', function () {
            if (pendingProduct) addItem(pendingProduct, selectedModifiers(), modifierNote.value);
            closeModifierModal();
        });

        form.addEventListener('submit', function (event) {
            syncPayload();
            if (cart.size === 0) {
                event.preventDefault();
                window.alert('Pilih minimal satu menu terlebih dahulu.');
            }
        });

        renderCart();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('#publicTableOrder').forEach(initPublicTableOrder);
    });
})();
