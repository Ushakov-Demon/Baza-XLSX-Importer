(function () {

    /* ── Auto-detect file format ─────────────────────────────── */

    var fileInput    = document.getElementById('xlsx_file_input');
    var formatSelect = document.getElementById('xlsx_file_format');

    var chooseBtn = document.getElementById('xlsx_choose_btn');
    var nameEl    = document.getElementById('xlsx_file_name');
    var sizeEl    = document.getElementById('xlsx_file_size');
    var iconEl    = document.querySelector('.xlsx-file-icon');

    var fileDisplay = document.getElementById('xlsx_file_display');

    function openFilePicker() { if (fileInput) fileInput.click(); }

    if (chooseBtn)   chooseBtn.addEventListener('click', openFilePicker);
    if (fileDisplay) fileDisplay.addEventListener('click', openFilePicker);

    if (fileInput) {
        fileInput.addEventListener('change', function () {
            var file = this.files && this.files[0];
            if (!file) return;

            if (nameEl) {
                nameEl.textContent = file.name;
                nameEl.classList.remove('xlsx-file-name--empty');
            }
            if (sizeEl) {
                var kb    = Math.round(file.size / 1024);
                var kbLbl = (typeof xlsxI18n !== 'undefined') ? xlsxI18n.kb : 'KB';
                sizeEl.textContent = kb + ' ' + kbLbl;
            }
            if (iconEl) {
                iconEl.textContent = '📄';
                iconEl.classList.remove('xlsx-file-icon--empty');
            }

            if (formatSelect) {
                var n = file.name.toLowerCase();
                if (n.endsWith('.csv'))                         formatSelect.value = 'csv';
                else if (n.endsWith('.xlsx') || n.endsWith('.xls')) formatSelect.value = 'xlsx';
            }
        });
    }

    /* ── Mapping rows: add / remove ─────────────────────────── */

    var wrap = document.getElementById('xlsx-mapping-wrap');

    function reindex() {
        wrap.querySelectorAll('.xlsx-map-row').forEach(function (row, i) {
            row.querySelectorAll('input,select').forEach(function (el) {
                el.name = el.name.replace(/\[\d+\]/, '[' + i + ']');
            });
        });
    }

    document.addEventListener('click', function (e) {
        if (e.target.classList.contains('xlsx-add-row')) {
            e.preventDefault();
            var row = wrap.querySelector('.xlsx-map-row').cloneNode(true);
            row.querySelectorAll('input').forEach(function (el) { el.value = ''; });
            wrap.appendChild(row);
            reindex();
            setupDropTargets(row.querySelectorAll('.xlsx-meta-target'));
        }

        if (e.target.classList.contains('xlsx-remove-row')) {
            e.preventDefault();
            if (wrap.children.length > 1) {
                e.target.closest('.xlsx-map-row').remove();
                reindex();
            }
        }
    });

    /* ── Drag & Drop: meta keys → meta inputs ────────────────── */

    function setupDropTargets(inputs) {
        inputs.forEach(function (input) {
            input.addEventListener('dragover', function (e) {
                e.preventDefault();
                input.classList.add('drag-over');
            });
            input.addEventListener('dragleave', function () {
                input.classList.remove('drag-over');
            });
            input.addEventListener('drop', function (e) {
                e.preventDefault();
                input.value = e.dataTransfer.getData('text/plain');
                input.classList.remove('drag-over');
            });
        });
    }

    setupDropTargets(document.querySelectorAll('.xlsx-meta-target'));

    document.querySelectorAll('.xlsx-meta-item').forEach(function (item) {
        item.addEventListener('dragstart', function (e) {
            e.dataTransfer.setData('text/plain', item.dataset.meta);
            item.classList.add('dragging');
        });
        item.addEventListener('dragend', function () {
            item.classList.remove('dragging');
        });
    });

    /* ── Mode tabs: Post Type / Custom Table ────────────────── */

    var modeInput = document.getElementById('xlsx_import_mode');

    document.querySelectorAll('.xlsx-mode-tab').forEach(function (tab) {
        tab.addEventListener('click', function () {
            if (!modeInput) return;
            modeInput.value = this.dataset.mode;
            this.closest('form').submit();
        });
    });

    /* ── Test button: force limit=1 offset=0 ────────────────── */

    var testBtn = document.querySelector('[name="xlsx_import_submit"][value="test"]');
    if (testBtn) {
        testBtn.addEventListener('click', function () {
            document.querySelector('[name="import_limit"]').value  = 1;
            document.querySelector('[name="import_offset"]').value = 0;
        });
    }

    /* ── Meta key filters: All / Post / Custom / System ─────── */

    document.querySelectorAll('.xlsx-filter-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var filter = btn.dataset.filter;

            document.querySelectorAll('.xlsx-filter-btn').forEach(function (b) {
                b.classList.remove('xlsx-filter-active');
            });
            btn.classList.add('xlsx-filter-active');

            document.querySelectorAll('.xlsx-meta-item').forEach(function (item) {
                var show = filter === 'all' || item.dataset.kind === filter;
                item.style.display = show ? '' : 'none';
            });
        });
    });

})();
