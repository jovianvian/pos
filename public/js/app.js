(function () {
    window.POSCore = {
        formatRupiah: function (value) {
            var number = Number(value || 0);
            return 'Rp ' + number.toLocaleString('id-ID');
        },
        toast: function (message, type) {
            showToast(message, type || 'success');
        }
    };

    function showToast(message, type) {
        if (!message) return;

        var stack = document.getElementById('toastStack');
        if (!stack) return;

        var toast = document.createElement('div');
        toast.className = 'toast-item ' + (type || 'success');
        toast.textContent = message;
        stack.appendChild(toast);

        requestAnimationFrame(function () {
            toast.classList.add('show');
        });

        setTimeout(function () {
            toast.classList.remove('show');
            setTimeout(function () {
                toast.remove();
            }, 220);
        }, 3600);
    }

    function openModal(id) {
        var modal = document.getElementById(id);
        if (!modal) return;

        modal.hidden = false;
        document.body.classList.add('modal-open');
        var focusable = modal.querySelector('input, select, textarea, button');
        if (focusable) focusable.focus();
    }

    function closeModal(modal) {
        if (!modal) return;

        modal.hidden = true;
        if (!document.querySelector('.modal-shell:not([hidden])')) {
            document.body.classList.remove('modal-open');
        }
    }

    function initModals() {
        document.querySelectorAll('[data-modal-open]').forEach(function (button) {
            button.addEventListener('click', function () {
                openModal(button.getAttribute('data-modal-open'));
            });
        });

        document.querySelectorAll('[data-modal-close]').forEach(function (button) {
            button.addEventListener('click', function () {
                closeModal(button.closest('.modal-shell'));
            });
        });

        document.querySelectorAll('.modal-shell').forEach(function (modal) {
            modal.addEventListener('click', function (event) {
                if (event.target === modal) closeModal(modal);
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') return;
            var opened = document.querySelector('.modal-shell:not([hidden])');
            if (opened) closeModal(opened);
        });
    }

    function initTabs() {
        document.querySelectorAll('[data-tab-root]').forEach(function (root) {
            var buttons = root.querySelectorAll('[data-tab-target]');
            var panels = root.querySelectorAll('[data-tab-panel]');

            function activate(target) {
                buttons.forEach(function (button) {
                    button.classList.toggle('active', button.getAttribute('data-tab-target') === target);
                });
                panels.forEach(function (panel) {
                    panel.hidden = panel.getAttribute('data-tab-panel') !== target;
                });
            }

            buttons.forEach(function (button) {
                button.addEventListener('click', function () {
                    activate(button.getAttribute('data-tab-target'));
                });
            });

            var active = root.querySelector('[data-tab-target].active') || buttons[0];
            if (active) activate(active.getAttribute('data-tab-target'));
        });
    }

    function initProductTableFilters() {
        document.querySelectorAll('[data-product-filter-root]').forEach(function (root) {
            var buttons = root.querySelectorAll('[data-product-filter]');
            var rows = document.querySelectorAll('[data-product-row]');
            var noResult = document.querySelector('[data-product-no-result]');
            var search = document.querySelector('[data-product-search]');
            var activeFilter = 'all';

            function applyFilter() {
                var keyword = search ? search.value.trim().toLowerCase() : '';
                var visibleCount = 0;

                rows.forEach(function (row) {
                    var type = row.getAttribute('data-product-type') || 'regular';
                    var haystack = row.getAttribute('data-product-keyword') || '';
                    var typeMatch = activeFilter === 'all' || activeFilter === type;
                    var keywordMatch = keyword === '' || haystack.indexOf(keyword) !== -1;
                    var visible = typeMatch && keywordMatch;

                    row.hidden = !visible;
                    if (visible) visibleCount += 1;
                });

                if (noResult) noResult.hidden = visibleCount > 0;
            }

            buttons.forEach(function (button) {
                button.addEventListener('click', function () {
                    activeFilter = button.getAttribute('data-product-filter') || 'all';
                    buttons.forEach(function (item) {
                        item.classList.toggle('active', item === button);
                    });
                    applyFilter();
                });
            });

            if (search) {
                search.addEventListener('input', applyFilter);
            }

            applyFilter();
        });
    }

    function initGlobalSearch() {
        var search = document.querySelector('[data-global-search]');
        if (!search) return;

        search.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter') return;
            var keyword = search.value.trim();
            if (!keyword) return;
            event.preventDefault();

            var links = Array.from(document.querySelectorAll('.sidebar a[href]'));
            var match = links.find(function (link) {
                return link.textContent.toLowerCase().indexOf(keyword.toLowerCase()) !== -1;
            });

            if (match) {
                window.location.href = match.href;
                return;
            }

            showToast('Menu "' + keyword + '" tidak ditemukan.', 'info');
        });
    }

    function initHistoryBack() {
        document.querySelectorAll('[data-history-back]').forEach(function (button) {
            button.addEventListener('click', function () {
                if (window.history.length > 1) {
                    window.history.back();
                    return;
                }

                window.location.href = '/';
            });
        });
    }

    function initSmartTables() {
        document.querySelectorAll('[data-smart-table]').forEach(function (table) {
            if (table.dataset.smartReady === '1') return;

            var tbody = table.tBodies[0];
            if (!tbody) return;

            var rows = Array.from(tbody.querySelectorAll('tr')).filter(function (row) {
                return !row.querySelector('.table-empty');
            });
            if (rows.length <= 10) {
                table.dataset.smartReady = '1';
                return;
            }

            var wrap = table.closest('.table-wrap');
            if (!wrap) return;

            var currentPage = 1;
            var pageSize = 10;
            var pager = document.createElement('div');
            pager.className = 'smart-table-pager';
            pager.innerHTML = [
                '<span class="smart-table-summary"></span>',
                '<div class="smart-table-controls">',
                '<label>Per halaman</label>',
                '<select class="smart-page-size"><option value="10">10</option><option value="25">25</option><option value="50">50</option></select>',
                '<button type="button" class="btn btn-secondary btn-small smart-prev">Prev</button>',
                '<span class="smart-indicator"></span>',
                '<button type="button" class="btn btn-secondary btn-small smart-next">Next</button>',
                '</div>'
            ].join('');

            wrap.insertAdjacentElement('afterend', pager);

            var summary = pager.querySelector('.smart-table-summary');
            var indicator = pager.querySelector('.smart-indicator');
            var sizeSelect = pager.querySelector('.smart-page-size');
            var prev = pager.querySelector('.smart-prev');
            var next = pager.querySelector('.smart-next');

            function render() {
                var totalPages = Math.max(1, Math.ceil(rows.length / pageSize));
                currentPage = Math.min(currentPage, totalPages);
                var start = (currentPage - 1) * pageSize;
                var end = start + pageSize;

                rows.forEach(function (row, index) {
                    row.hidden = index < start || index >= end;
                });

                summary.textContent = 'Menampilkan ' + (start + 1) + '-' + Math.min(end, rows.length) + ' dari ' + rows.length;
                indicator.textContent = 'Halaman ' + currentPage + '/' + totalPages;
                prev.disabled = currentPage <= 1;
                next.disabled = currentPage >= totalPages;
            }

            sizeSelect.addEventListener('change', function () {
                pageSize = Number(sizeSelect.value || 10);
                currentPage = 1;
                render();
            });
            prev.addEventListener('click', function () {
                currentPage -= 1;
                render();
            });
            next.addEventListener('click', function () {
                currentPage += 1;
                render();
            });

            table.dataset.smartReady = '1';
            render();
        });
    }

    function refreshBundleNames(container) {
        container.querySelectorAll('[data-bundle-row], .bundle-row').forEach(function (row, index) {
            var select = row.querySelector('select');
            var qty = row.querySelector('input[type="number"]');
            if (select) select.name = 'bundle_items[' + index + '][product_id]';
            if (qty) qty.name = 'bundle_items[' + index + '][qty]';
        });
    }

    function refreshModifierNames(container) {
        container.querySelectorAll('[data-modifier-row]').forEach(function (row, index) {
            var id = row.querySelector('input[type="hidden"]');
            var name = row.querySelector('[data-modifier-name], input[placeholder="Nama modifier"]');
            var numbers = row.querySelectorAll('input[type="number"]');
            var active = row.querySelector('input[type="checkbox"]');

            if (id) id.name = 'modifiers[' + index + '][id]';
            if (name) name.name = 'modifiers[' + index + '][name]';
            if (numbers[0]) numbers[0].name = 'modifiers[' + index + '][price_delta]';
            if (numbers[1]) numbers[1].name = 'modifiers[' + index + '][cost_delta]';
            if (active) active.name = 'modifiers[' + index + '][is_active]';
        });
    }

    function initProductForm(form) {
        var typeSelect = form.querySelector('[data-product-type]');
        var bundlePanel = form.querySelector('[data-bundle-panel], [data-bundle-section]');
        var bundleItems = form.querySelector('[data-bundle-items]');
        var addButton = form.querySelector('[data-add-bundle-item]');
        var trackStock = form.querySelector('[data-track-stock]');
        var previousTrackStockState = trackStock ? trackStock.checked : false;

        if (!typeSelect || !bundlePanel || !bundleItems) return;

        function toggleBundlePanel() {
            var isBundle = typeSelect.value === 'bundle';
            bundlePanel.hidden = !isBundle;
            if (trackStock) {
                if (isBundle) {
                    previousTrackStockState = trackStock.checked;
                    trackStock.checked = false;
                    trackStock.disabled = true;
                } else {
                    trackStock.disabled = false;
                    trackStock.checked = previousTrackStockState;
                }
            }
        }

        if (trackStock) {
            trackStock.addEventListener('change', function () {
                if (!trackStock.disabled) {
                    previousTrackStockState = trackStock.checked;
                }
            });
        }

        typeSelect.addEventListener('change', toggleBundlePanel);
        toggleBundlePanel();

        if (addButton) {
            addButton.addEventListener('click', function () {
                var firstRow = bundleItems.querySelector('[data-bundle-row], .bundle-row');
                if (!firstRow) return;

                var clone = firstRow.cloneNode(true);
                clone.querySelectorAll('select, input').forEach(function (field) {
                    if (field.tagName === 'SELECT') field.selectedIndex = 0;
                    if (field.tagName === 'INPUT') field.value = field.type === 'number' ? '1' : '';
                });
                bundleItems.appendChild(clone);
                refreshBundleNames(bundleItems);
            });
        }

        bundleItems.addEventListener('click', function (event) {
            var removeButton = event.target.closest('[data-remove-bundle-item]');
            if (!removeButton) return;

            var rows = bundleItems.querySelectorAll('[data-bundle-row], .bundle-row');
            if (rows.length <= 1) {
                rows[0].querySelectorAll('select, input').forEach(function (field) {
                    if (field.tagName === 'SELECT') field.selectedIndex = 0;
                    if (field.tagName === 'INPUT') field.value = field.type === 'number' ? '1' : '';
                });
                return;
            }
            removeButton.closest('[data-bundle-row], .bundle-row').remove();
            refreshBundleNames(bundleItems);
        });

        refreshBundleNames(bundleItems);
    }

    function initModifierRows(form) {
        var container = form.querySelector('[data-modifier-items]');
        var addButton = form.querySelector('[data-add-modifier-row]');

        if (!container || !addButton) return;

        addButton.addEventListener('click', function () {
            var firstRow = container.querySelector('[data-modifier-row]');
            if (!firstRow) return;

            var clone = firstRow.cloneNode(true);
            clone.querySelectorAll('input').forEach(function (field) {
                if (field.type === 'hidden') field.value = '';
                if (field.type === 'checkbox') field.checked = true;
                if (field.type === 'number') field.value = '0';
                if (field.type !== 'hidden' && field.type !== 'checkbox' && field.type !== 'number') field.value = '';
            });
            container.appendChild(clone);
            refreshModifierNames(container);
        });

        container.addEventListener('click', function (event) {
            var removeButton = event.target.closest('[data-remove-modifier-row]');
            if (!removeButton) return;

            var rows = container.querySelectorAll('[data-modifier-row]');
            if (rows.length <= 1) {
                rows[0].querySelectorAll('input').forEach(function (field) {
                    if (field.type === 'hidden') field.value = '';
                    if (field.type === 'checkbox') field.checked = true;
                    if (field.type === 'number') field.value = '0';
                    if (field.type !== 'hidden' && field.type !== 'checkbox' && field.type !== 'number') field.value = '';
                });
                return;
            }

            removeButton.closest('[data-modifier-row]').remove();
            refreshModifierNames(container);
        });

        refreshModifierNames(container);
    }

    function initMobileNavigation() {
        var sidebar = document.getElementById('appSidebar');
        var openButton = document.getElementById('mobileMenuButton');
        var closeButton = document.getElementById('mobileMenuClose');
        var backdrop = document.getElementById('sidebarBackdrop');

        if (!sidebar || !openButton || !backdrop) return;

        function openNavigation() {
            document.body.classList.add('sidebar-open');
            openButton.setAttribute('aria-expanded', 'true');
            backdrop.hidden = false;
        }

        function closeNavigation() {
            document.body.classList.remove('sidebar-open');
            openButton.setAttribute('aria-expanded', 'false');
            backdrop.hidden = true;
        }

        openButton.addEventListener('click', function () {
            if (document.body.classList.contains('sidebar-open')) {
                closeNavigation();
                return;
            }
            openNavigation();
        });

        if (closeButton) closeButton.addEventListener('click', closeNavigation);
        backdrop.addEventListener('click', closeNavigation);

        sidebar.addEventListener('click', function (event) {
            if (window.innerWidth <= 1024 && event.target.closest('a')) {
                closeNavigation();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') closeNavigation();
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth > 1024) closeNavigation();
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initMobileNavigation();
        initModals();
        initTabs();
        initGlobalSearch();
        initHistoryBack();
        initSmartTables();
        initProductTableFilters();

        document.querySelectorAll('[data-toast-message]').forEach(function (node) {
            showToast(node.getAttribute('data-toast-message'), node.getAttribute('data-toast-type') || 'success');
        });

        document.querySelectorAll('[data-product-form]').forEach(function (form) {
            initProductForm(form);
            initModifierRows(form);
        });

        document.querySelectorAll('[data-confirm-delete]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var message = form.getAttribute('data-confirm-delete') || 'Hapus data ini?';
                if (!window.confirm(message)) {
                    event.preventDefault();
                }
            });
        });

        document.querySelectorAll('[data-print-page]').forEach(function (button) {
            button.addEventListener('click', function () {
                window.print();
            });
        });

        document.querySelectorAll('[data-auto-submit]').forEach(function (field) {
            field.addEventListener('change', function () {
                if (field.form) {
                    field.form.submit();
                }
            });
        });
    });
})();
