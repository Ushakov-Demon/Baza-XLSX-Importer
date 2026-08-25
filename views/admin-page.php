<?php defined('ABSPATH') || exit; ?>

<div class="wrap">
<div class="xlsx-page">

    <!-- Header -->
    <div class="xlsx-header">
        <div class="xlsx-header-icon">&#8659;</div>
        <div>
            <p class="xlsx-header-title">Baza XLSX Importer</p>
            <p class="xlsx-header-sub">
                <?php esc_html_e('Version', 'baza-xlsx-importer'); ?> <?php echo XLSX_IMPORTER_VERSION; ?>
                &nbsp;&middot;&nbsp; Baza Developers
            </p>
        </div>
    </div>

    <div class="xlsx-layout">

        <!-- Left: form -->
        <div class="xlsx-form-col">
        <form method="post" enctype="multipart/form-data">
            <?php wp_nonce_field('xlsx_importer_action', 'xlsx_importer_nonce'); ?>
            <input type="hidden" name="import_mode" id="xlsx_import_mode" value="<?php echo esc_attr($import_mode); ?>">

            <!-- General -->
            <div class="xlsx-section">

                <!-- Import mode tabs -->
                <div class="xlsx-field">
                    <span class="xlsx-label"><?php esc_html_e('Import To', 'baza-xlsx-importer'); ?></span>
                    <div class="xlsx-mode-tabs">
                        <button type="button" class="xlsx-mode-tab<?php echo $import_mode === 'post' ? ' xlsx-mode-tab--active' : ''; ?>"
                            data-mode="post"><?php esc_html_e('Post Type', 'baza-xlsx-importer'); ?></button>
                        <button type="button" class="xlsx-mode-tab<?php echo $import_mode === 'table' ? ' xlsx-mode-tab--active' : ''; ?>"
                            data-mode="table"><?php esc_html_e('Custom Table', 'baza-xlsx-importer'); ?></button>
                    </div>
                </div>

                <!-- Post Type mode -->
                <div class="xlsx-mode-section xlsx-mode-section--post" <?php echo $import_mode !== 'post' ? 'style="display:none"' : ''; ?>>
                <div class="xlsx-field">
                    <span class="xlsx-label"><?php esc_html_e('Post Type', 'baza-xlsx-importer'); ?></span>
                    <select name="post_type" onchange="this.form.submit()">
                        <option value=""><?php esc_html_e('— Select post type —', 'baza-xlsx-importer'); ?></option>
                        <?php foreach ($post_types as $pt): ?>
                        <option value="<?php echo esc_attr($pt->name); ?>" <?php selected($current_type, $pt->name); ?>>
                            <?php echo esc_html($pt->label . ' (' . $pt->name . ')'); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                </div>

                <!-- Custom Table mode -->
                <div class="xlsx-mode-section xlsx-mode-section--table" <?php echo $import_mode !== 'table' ? 'style="display:none"' : ''; ?>>
                <div class="xlsx-field">
                    <span class="xlsx-label"><?php esc_html_e('Database Table', 'baza-xlsx-importer'); ?></span>
                    <select name="db_table" onchange="this.form.submit()">
                        <option value=""><?php esc_html_e('— Select table —', 'baza-xlsx-importer'); ?></option>
                        <?php foreach ($db_tables as $tbl): ?>
                        <option value="<?php echo esc_attr($tbl); ?>" <?php selected($current_table, $tbl); ?>>
                            <?php echo esc_html($tbl); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                </div>

                <div class="xlsx-field">
                    <span class="xlsx-label"><?php esc_html_e('File', 'baza-xlsx-importer'); ?></span>
                    <div class="xlsx-file-row">
                        <div class="xlsx-file-display<?php echo $cached_file ? ' xlsx-file-display--cached' : ''; ?>" id="xlsx_file_display">
                            <?php if ($cached_file): ?>
                                <span class="xlsx-file-icon">&#128196;</span>
                                <span class="xlsx-file-name" id="xlsx_file_name"><?php echo esc_html($cached_file['name']); ?></span>
                                <span class="xlsx-file-size" id="xlsx_file_size"><?php echo esc_html(size_format($cached_file['size'])); ?></span>
                            <?php else: ?>
                                <span class="xlsx-file-icon xlsx-file-icon--empty">&#128193;</span>
                                <span class="xlsx-file-name xlsx-file-name--empty" id="xlsx_file_name"><?php esc_html_e('No file selected', 'baza-xlsx-importer'); ?></span>
                                <span class="xlsx-file-size" id="xlsx_file_size"></span>
                            <?php endif; ?>
                        </div>
                        <button type="button" class="xlsx-btn xlsx-btn-outline" id="xlsx_choose_btn"><?php esc_html_e('Choose', 'baza-xlsx-importer'); ?></button>
                        <?php if ($cached_file): ?>
                        <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=simple-xlsx-importer&xlsx_clear_tmp=1'), 'xlsx_clear_tmp')); ?>"
                            class="xlsx-btn xlsx-btn-sm xlsx-btn-danger"
                            title="<?php esc_attr_e('Remove file', 'baza-xlsx-importer'); ?>">&times;</a>
                        <?php endif; ?>
                    </div>
                    <input type="file" name="xlsx_file" id="xlsx_file_input"
                        style="display:none" <?php echo $cached_file ? '' : 'required'; ?>>
                </div>

                <div class="xlsx-field">
                    <span class="xlsx-label"><?php esc_html_e('File Format', 'baza-xlsx-importer'); ?></span>
                    <?php
                    $file_format_val = $_POST['file_format'] ?? '';
                    if (empty($file_format_val) && $cached_file) {
                        $ext = strtolower(pathinfo($cached_file['name'], PATHINFO_EXTENSION));
                        $file_format_val = ($ext === 'csv') ? 'csv' : 'xlsx';
                    } elseif (empty($file_format_val)) {
                        $file_format_val = 'xlsx';
                    }
                    ?>
                    <select name="file_format" id="xlsx_file_format">
                        <option value="xlsx" <?php selected($file_format_val, 'xlsx'); ?>>XLSX</option>
                        <option value="csv"  <?php selected($file_format_val, 'csv');  ?>>CSV</option>
                    </select>
                </div>

                <div class="xlsx-mode-section xlsx-mode-section--post" <?php echo $import_mode !== 'post' ? 'style="display:none"' : ''; ?>>
                <div class="xlsx-field">
                    <span class="xlsx-label"><?php esc_html_e('Title Template', 'baza-xlsx-importer'); ?></span>
                    <input type="text" name="title_template"
                        placeholder="<?php esc_attr_e('Example: Item {Column}', 'baza-xlsx-importer'); ?>"
                        <?php echo $import_mode === 'post' ? 'required' : ''; ?>
                        value="<?php echo esc_attr($_POST['title_template'] ?? ''); ?>">
                </div>

                <div class="xlsx-field">
                    <span class="xlsx-label"><?php esc_html_e('Default Post Status', 'baza-xlsx-importer'); ?></span>
                    <select name="post_status">
                        <?php foreach ($post_statuses as $val => $label): ?>
                        <option value="<?php echo esc_attr($val); ?>"
                            <?php selected($_POST['post_status'] ?? 'publish', $val); ?>>
                            <?php echo esc_html($label); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                </div>

                <hr class="xlsx-divider">

                <div class="xlsx-field-row xlsx-field-row--with-btn">
                    <div class="xlsx-field">
                        <span class="xlsx-label"><?php esc_html_e('Offset', 'baza-xlsx-importer'); ?> <em><?php esc_html_e('skip rows', 'baza-xlsx-importer'); ?></em></span>
                        <input type="number" name="import_offset" min="0"
                            value="<?php echo intval($_POST['import_offset'] ?? 0); ?>">
                    </div>
                    <div class="xlsx-field">
                        <span class="xlsx-label"><?php esc_html_e('Limit', 'baza-xlsx-importer'); ?> <em><?php esc_html_e('max rows (0 = all)', 'baza-xlsx-importer'); ?></em></span>
                        <input type="number" name="import_limit" min="0"
                            value="<?php echo intval($_POST['import_limit'] ?? 0); ?>">
                    </div>
                    <div class="xlsx-field">
                        <span class="xlsx-label"><?php esc_html_e('Chunk', 'baza-xlsx-importer'); ?> <em><?php esc_html_e('rows per step (0 = off)', 'baza-xlsx-importer'); ?></em></span>
                        <input type="number" name="import_chunk" min="0"
                            value="<?php echo intval($_POST['import_chunk'] ?? 0); ?>">
                    </div>
                    <button type="submit" name="xlsx_import_submit" value="test"
                        class="xlsx-btn xlsx-btn-outline">&#9654;&nbsp; <?php esc_html_e('Test (1 row)', 'baza-xlsx-importer'); ?></button>
                </div>

            </div>

            <!-- Duplicate Detection -->
            <div class="xlsx-section">

                <h2 class="xlsx-section-title"><?php esc_html_e('Duplicate Detection', 'baza-xlsx-importer'); ?></h2>

                <div class="xlsx-row">
                    <input type="text" class="xlsx-input" name="unique[column]"
                        placeholder="<?php esc_attr_e('Excel column', 'baza-xlsx-importer'); ?>"
                        value="<?php echo esc_attr($_POST['unique']['column'] ?? ''); ?>">
                    <span class="xlsx-arrow">-</span>
                    <input type="text" class="xlsx-input xlsx-meta-target"
                        list="<?php echo $import_mode === 'table' ? 'xlsx-col-list' : 'xlsx-meta-list'; ?>"
                        name="unique[meta]"
                        placeholder="<?php echo $import_mode === 'table' ? esc_attr__('DB Column', 'baza-xlsx-importer') : esc_attr__('Meta key', 'baza-xlsx-importer'); ?>"
                        value="<?php echo esc_attr($_POST['unique']['meta'] ?? ''); ?>">
                </div>

            </div>

            <!-- Field Mapping -->
            <div class="xlsx-section">

                <h2 class="xlsx-section-title"><?php esc_html_e('Field Mapping', 'baza-xlsx-importer'); ?></h2>

                <div id="xlsx-mapping-wrap" class="xlsx-map-rows">
                    <?php
                    $rows = $_POST['mapping'] ?? [['column' => '', 'meta' => '', 'type' => 'text']];
                    foreach ($rows as $i => $row):
                    ?>
                    <div class="xlsx-map-row">
                        <input type="text" class="xlsx-input" name="mapping[<?php echo $i; ?>][column]"
                            placeholder="<?php esc_attr_e('Excel column', 'baza-xlsx-importer'); ?>"
                            value="<?php echo esc_attr($row['column']); ?>">

                        <input type="text" class="xlsx-input xlsx-meta-target"
                            list="<?php echo $import_mode === 'table' ? 'xlsx-col-list' : 'xlsx-meta-list'; ?>"
                            name="mapping[<?php echo $i; ?>][meta]"
                            placeholder="<?php echo $import_mode === 'table' ? esc_attr__('DB Column', 'baza-xlsx-importer') : esc_attr__('Meta key', 'baza-xlsx-importer'); ?>"
                            value="<?php echo esc_attr($row['meta']); ?>">

                        <select class="xlsx-type-select disable-bbc-form-select" name="mapping[<?php echo $i; ?>][type]">
                            <?php foreach (['text', 'int', 'float', 'date', 'raw'] as $t): ?>
                            <option value="<?php echo $t; ?>" <?php selected($row['type'], $t); ?>>
                                <?php echo strtoupper($t); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>

                        <button class="xlsx-btn xlsx-btn-sm xlsx-add-row" type="button">+</button>
                        <button class="xlsx-btn xlsx-btn-sm xlsx-remove-row" type="button">&minus;</button>
                    </div>
                    <?php endforeach; ?>
                </div>

            </div>

            <!-- Meta datalist fallback -->
            <datalist id="xlsx-meta-list">
                <?php foreach ($meta_keys as $key): ?>
                <option value="<?php echo esc_attr($key); ?>">
                <?php endforeach; ?>
            </datalist>

            <!-- Table columns datalist -->
            <datalist id="xlsx-col-list">
                <?php foreach ($table_columns as $col): ?>
                <option value="<?php echo esc_attr($col); ?>">
                <?php endforeach; ?>
            </datalist>

            <!-- Submit -->
            <button type="submit" name="xlsx_import_submit" value="1"
                class="xlsx-btn xlsx-btn-submit"><?php esc_html_e('Run Import', 'baza-xlsx-importer'); ?></button>

        </form>
        </div>

        <!-- Right: meta keys / table columns panel -->
        <div class="xlsx-meta-panel">

            <!-- Post mode: meta keys -->
            <div class="xlsx-mode-section xlsx-mode-section--post" <?php echo $import_mode !== 'post' ? 'style="display:none"' : ''; ?>>
            <div class="xlsx-section">
                <h2 class="xlsx-section-title"><?php esc_html_e('Fields', 'baza-xlsx-importer'); ?></h2>

                <div class="xlsx-meta-filters">
                    <button type="button" class="xlsx-filter-btn xlsx-filter-active" data-filter="all"><?php esc_html_e('All',    'baza-xlsx-importer'); ?></button>
                    <button type="button" class="xlsx-filter-btn" data-filter="postfield"><?php esc_html_e('Post',   'baza-xlsx-importer'); ?></button>
                    <button type="button" class="xlsx-filter-btn" data-filter="custom"><?php esc_html_e('Custom', 'baza-xlsx-importer'); ?></button>
                    <button type="button" class="xlsx-filter-btn" data-filter="standard"><?php esc_html_e('System', 'baza-xlsx-importer'); ?></button>
                </div>

                <div class="xlsx-meta-list">

                    <?php foreach ($post_fields as $key => $label): ?>
                    <div class="xlsx-meta-item xlsx-meta-item--postfield" draggable="true"
                        data-meta="<?php echo esc_attr($key); ?>"
                        data-kind="postfield">
                        <span class="xlsx-meta-drag-icon">&#8597;</span>
                        <span class="xlsx-meta-badge"><?php esc_html_e('field', 'baza-xlsx-importer'); ?></span>
                        <?php echo esc_html($label); ?> <span class="xlsx-meta-key">(<?php echo esc_html($key); ?>)</span>
                    </div>
                    <?php endforeach; ?>

                    <?php if ($current_type && $meta_keys): ?>
                        <?php foreach ($meta_keys as $key):
                            $kind = str_starts_with($key, '_') ? 'standard' : 'custom';
                        ?>
                        <div class="xlsx-meta-item" draggable="true"
                            data-meta="<?php echo esc_attr($key); ?>"
                            data-kind="<?php echo $kind; ?>">
                            <span class="xlsx-meta-drag-icon">&#8597;</span>
                            <?php echo esc_html($key); ?>
                        </div>
                        <?php endforeach; ?>
                    <?php elseif (!$current_type): ?>
                        <div class="xlsx-meta-no-type"><?php esc_html_e('Select a post type to see meta keys.', 'baza-xlsx-importer'); ?></div>
                    <?php else: ?>
                        <div class="xlsx-meta-no-type"><?php esc_html_e('No meta keys found for this post type.', 'baza-xlsx-importer'); ?></div>
                    <?php endif; ?>

                </div>
            </div>
            </div>

            <!-- Table mode: DB columns -->
            <div class="xlsx-mode-section xlsx-mode-section--table" <?php echo $import_mode !== 'table' ? 'style="display:none"' : ''; ?>>
            <div class="xlsx-section">
                <h2 class="xlsx-section-title"><?php esc_html_e('Table Columns', 'baza-xlsx-importer'); ?></h2>

                <div class="xlsx-meta-list">
                    <?php if ($current_table && $table_columns): ?>
                        <?php foreach ($table_columns as $col): ?>
                        <div class="xlsx-meta-item xlsx-meta-item--postfield" draggable="true"
                            data-meta="<?php echo esc_attr($col); ?>"
                            data-kind="column">
                            <span class="xlsx-meta-drag-icon">&#8597;</span>
                            <span class="xlsx-meta-badge"><?php esc_html_e('col', 'baza-xlsx-importer'); ?></span>
                            <?php echo esc_html($col); ?>
                        </div>
                        <?php endforeach; ?>
                    <?php elseif (!$current_table): ?>
                        <div class="xlsx-meta-no-type"><?php esc_html_e('Select a table to see columns.', 'baza-xlsx-importer'); ?></div>
                    <?php else: ?>
                        <div class="xlsx-meta-no-type"><?php esc_html_e('No columns found.', 'baza-xlsx-importer'); ?></div>
                    <?php endif; ?>
                </div>
            </div>
            </div>

        </div>

    </div><!-- .xlsx-layout -->

</div>
</div>
