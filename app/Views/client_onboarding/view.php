<div id="page-content" class="page-wrapper clearfix">
    <div class="row">
        <div class="col-md-8">
            <!-- Checklist Header -->
            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <i data-feather="<?php echo $onboarding->template_icon; ?>" class="icon-32 me-3" style="color: <?php echo $onboarding->template_color; ?>"></i>
                        <div class="flex-grow-1">
                            <h3 class="mb-0"><?php echo $onboarding->title; ?></h3>
                            <small class="text-muted">
                                <?php echo app_lang('for'); ?>: <strong><?php echo $onboarding->company_name; ?></strong>
                                <?php if ($onboarding->due_date && $onboarding->due_date != '0000-00-00'): ?>
                                    &nbsp;&bull;&nbsp; <i data-feather="calendar" class="icon-14"></i> <?php echo app_lang('due'); ?>: <strong><?php echo format_to_date($onboarding->due_date, false); ?></strong>
                                <?php endif; ?>
                                <?php if ($onboarding->assigned_to_user): ?>
                                    &nbsp;&bull;&nbsp; <i data-feather="user" class="icon-14"></i> <?php echo $onboarding->assigned_to_user; ?>
                                <?php endif; ?>
                            </small>
                        </div>
                        <div>
                            <?php
                            if ($onboarding->status == "not_started") { $status_class = "bg-secondary"; $status_text = app_lang('not_started'); }
                            elseif ($onboarding->status == "in_progress") { $status_class = "bg-info"; $status_text = app_lang('in_progress'); }
                            else { $status_class = "bg-success"; $status_text = app_lang('completed'); }
                            ?>
                            <span class="badge <?php echo $status_class; ?> p-2" id="status-badge"><?php echo $status_text; ?></span>
                        </div>
                    </div>

                    <div class="mb-2">
                        <?php
                        if ($onboarding->progress_percentage < 30) $progress_class = "bg-danger";
                        elseif ($onboarding->progress_percentage < 70) $progress_class = "bg-warning";
                        else $progress_class = "bg-success";
                        ?>
                        <div class="progress" style="height: 25px;">
                            <div class="progress-bar <?php echo $progress_class; ?>" role="progressbar" style="width: <?php echo $onboarding->progress_percentage; ?>%" id="checklist-progress-bar">
                                <strong><?php echo round($onboarding->progress_percentage); ?>%</strong>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted"><span id="completed-items-count"><?php echo $onboarding->completed_items; ?></span> / <?php echo $onboarding->total_items; ?> <?php echo app_lang('items_completed'); ?></span>
                        <span class="text-muted"><span id="completed-required-count"><?php echo $onboarding->completed_required_items; ?></span> / <?php echo $onboarding->required_items; ?> <?php echo app_lang('required_items'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Checklist Sections -->
            <?php
            $response_map = array();
            foreach ($responses as $response) {
                $response_map[$response->template_item_id] = $response;
            }

            foreach ($sections as $section):
                $section_items = array_filter($items, function($item) use ($section) {
                    return $item->section_id == $section->id;
                });
                if (empty($section_items)) continue;
            ?>
                <div class="card mb-3 checklist-section">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i data-feather="folder" class="icon-16"></i> <?php echo $section->title; ?></h5>
                        <?php if ($section->description): ?><small class="text-muted"><?php echo nl2br($section->description); ?></small><?php endif; ?>
                    </div>
                    <div class="card-body">
                        <?php foreach ($section_items as $item):
                            $response = isset($response_map[$item->id]) ? $response_map[$item->id] : null;
                            $is_completed = $response && $response->is_completed;
                            $response_text = $response ? $response->response_text : '';
                        ?>
                            <div class="checklist-item mb-4 pb-3 border-bottom <?php echo $is_completed ? 'item-done' : ''; ?>" data-item-id="<?php echo $item->id; ?>">

                                <?php if ($item->field_type == 'heading'): ?>
                                    <!-- Heading: display-only, no input -->
                                    <h5 class="mb-1"><?php echo $item->title; ?></h5>
                                    <?php if ($item->description): ?><p class="text-muted"><?php echo nl2br($item->description); ?></p><?php endif; ?>

                                <?php elseif ($item->field_type == 'paragraph'): ?>
                                    <!-- Paragraph: display-only, no input -->
                                    <div class="alert alert-light mb-0">
                                        <strong><?php echo $item->title; ?></strong>
                                        <?php if ($item->description): ?><br><span class="text-muted"><?php echo nl2br($item->description); ?></span><?php endif; ?>
                                    </div>

                                <?php else: ?>
                                    <div class="form-group">
                                        <label class="form-label fw-semibold">
                                            <?php if ($is_completed): ?><i data-feather="check-circle" class="icon-16 text-success me-1"></i><?php endif; ?>
                                            <?php echo $item->title; ?>
                                            <?php if ($item->is_required): ?><span class="text-danger">*</span><?php endif; ?>
                                        </label>
                                        <?php if ($item->description): ?><div class="text-muted small mb-2"><?php echo nl2br($item->description); ?></div><?php endif; ?>

                                        <?php if ($is_client || !$is_client): // both client and admin can interact ?>

                                            <?php if (in_array($item->field_type, ['text', 'email', 'url', 'number'])): ?>
                                                <input type="<?php echo $item->field_type; ?>"
                                                    class="form-control item-response"
                                                    placeholder="<?php echo htmlspecialchars($item->placeholder); ?>"
                                                    value="<?php echo htmlspecialchars($response_text); ?>"
                                                    data-item-id="<?php echo $item->id; ?>"
                                                    <?php echo (!$is_client) ? 'readonly' : ''; ?>
                                                    <?php echo ($is_client && $item->is_required) ? 'required' : ''; ?> />

                                            <?php elseif ($item->field_type == 'textarea'): ?>
                                                <textarea class="form-control item-response" rows="4"
                                                    placeholder="<?php echo htmlspecialchars($item->placeholder); ?>"
                                                    data-item-id="<?php echo $item->id; ?>"
                                                    <?php echo (!$is_client) ? 'readonly' : ''; ?>
                                                    <?php echo ($is_client && $item->is_required) ? 'required' : ''; ?>><?php echo htmlspecialchars($response_text); ?></textarea>

                                            <?php elseif ($item->field_type == 'date'): ?>
                                                <input type="date" class="form-control item-response"
                                                    value="<?php echo $response_text; ?>"
                                                    data-item-id="<?php echo $item->id; ?>"
                                                    <?php echo (!$is_client) ? 'readonly' : ''; ?>
                                                    <?php echo ($is_client && $item->is_required) ? 'required' : ''; ?> />

                                            <?php elseif ($item->field_type == 'select'): ?>
                                                <?php
                                                $options_list = $item->field_options ? array_filter(array_map('trim', explode("\n", $item->field_options))) : array();
                                                ?>
                                                <select class="form-select item-response" data-item-id="<?php echo $item->id; ?>"
                                                    <?php echo (!$is_client) ? 'disabled' : ''; ?>
                                                    <?php echo ($is_client && $item->is_required) ? 'required' : ''; ?>>
                                                    <option value="">-- <?php echo app_lang('select'); ?> --</option>
                                                    <?php foreach ($options_list as $opt): ?>
                                                        <option value="<?php echo htmlspecialchars($opt); ?>" <?php echo ($response_text == $opt) ? 'selected' : ''; ?>><?php echo htmlspecialchars($opt); ?></option>
                                                    <?php endforeach; ?>
                                                </select>

                                            <?php elseif ($item->field_type == 'radio'): ?>
                                                <?php
                                                $options_list = $item->field_options ? array_filter(array_map('trim', explode("\n", $item->field_options))) : array();
                                                ?>
                                                <div class="mt-1">
                                                <?php foreach ($options_list as $opt): ?>
                                                    <div class="form-check">
                                                        <input class="form-check-input item-response-radio" type="radio"
                                                            name="radio_item_<?php echo $item->id; ?>"
                                                            value="<?php echo htmlspecialchars($opt); ?>"
                                                            data-item-id="<?php echo $item->id; ?>"
                                                            <?php echo ($response_text == $opt) ? 'checked' : ''; ?>
                                                            <?php echo (!$is_client) ? 'disabled' : ''; ?> />
                                                        <label class="form-check-label"><?php echo htmlspecialchars($opt); ?></label>
                                                    </div>
                                                <?php endforeach; ?>
                                                </div>

                                            <?php elseif ($item->field_type == 'checkbox'): ?>
                                                <?php
                                                $options_list = $item->field_options ? array_filter(array_map('trim', explode("\n", $item->field_options))) : array();
                                                $checked_values = $response_text ? json_decode($response_text, true) : array();
                                                if (!is_array($checked_values)) $checked_values = array();
                                                ?>
                                                <div class="mt-1" id="checkbox-group-<?php echo $item->id; ?>">
                                                <?php foreach ($options_list as $opt): ?>
                                                    <div class="form-check">
                                                        <input class="form-check-input item-checkbox" type="checkbox"
                                                            value="<?php echo htmlspecialchars($opt); ?>"
                                                            data-item-id="<?php echo $item->id; ?>"
                                                            <?php echo in_array($opt, $checked_values) ? 'checked' : ''; ?>
                                                            <?php echo (!$is_client) ? 'disabled' : ''; ?> />
                                                        <label class="form-check-label"><?php echo htmlspecialchars($opt); ?></label>
                                                    </div>
                                                <?php endforeach; ?>
                                                </div>

                                            <?php elseif ($item->field_type == 'file' || $item->field_type == 'multifile'): ?>
                                                <!-- Uploaded files display -->
                                                <div class="uploaded-files-container mb-2" id="files-<?php echo $item->id; ?>">
                                                <?php if ($response && $response->response_files):
                                                    $files = json_decode($response->response_files, true);
                                                    if ($files): foreach ($files as $file): ?>
                                                        <div class="d-flex align-items-center mb-1 file-entry">
                                                            <i data-feather="file" class="icon-14 me-2 text-primary"></i>
                                                            <a href="<?php echo get_uri('client_onboarding/download_file/' . $file['id']); ?>" target="_blank" class="me-2"><?php echo $file['name']; ?></a>
                                                            <small class="text-muted">(<?php echo round($file['size'] / 1024, 1); ?> KB)</small>
                                                        </div>
                                                    <?php endforeach; endif;
                                                endif; ?>
                                                </div>

                                                <?php if ($is_client): ?>
                                                <div class="file-upload-area" data-item-id="<?php echo $item->id; ?>">
                                                    <input type="file" class="form-control file-upload-input"
                                                        data-item-id="<?php echo $item->id; ?>"
                                                        accept="<?php echo $item->allowed_file_types ? '.' . str_replace(',', ',.', $item->allowed_file_types) : '*'; ?>"
                                                        <?php echo ($item->field_type == 'multifile') ? 'multiple' : ''; ?> />
                                                    <small class="text-muted">
                                                        <?php if ($item->allowed_file_types): ?><?php echo app_lang('allowed_types'); ?>: <?php echo $item->allowed_file_types; ?> | <?php endif; ?>
                                                        <?php echo app_lang('max_size'); ?>: <?php echo round($item->max_file_size / 1024, 1); ?>MB
                                                    </small>
                                                    <div class="upload-progress mt-1" style="display:none;">
                                                        <div class="progress"><div class="progress-bar progress-bar-striped progress-bar-animated" style="width:100%"></div></div>
                                                    </div>
                                                </div>
                                                <?php endif; ?>

                                            <?php endif; ?>

                                        <?php endif; ?>

                                        <!-- Action buttons -->
                                        <?php if ($is_client || !$is_client): ?>
                                            <?php if (!in_array($item->field_type, ['heading', 'paragraph', 'file', 'multifile'])): ?>
                                                <div class="mt-2">
                                                    <?php if ($is_client): ?>
                                                        <button type="button" class="btn btn-sm btn-primary save-item-response"
                                                            data-item-id="<?php echo $item->id; ?>"
                                                            data-field-type="<?php echo $item->field_type; ?>">
                                                            <i data-feather="check" class="icon-14"></i>
                                                            <?php echo $is_completed ? app_lang('update') : app_lang('save'); ?>
                                                        </button>
                                                    <?php else: ?>
                                                        <!-- Admin: mark complete on behalf -->
                                                        <?php if (!$is_completed): ?>
                                                            <button type="button" class="btn btn-sm btn-outline-success admin-mark-complete"
                                                                data-item-id="<?php echo $item->id; ?>">
                                                                <i data-feather="check" class="icon-14"></i> <?php echo app_lang('mark_complete'); ?>
                                                            </button>
                                                        <?php else: ?>
                                                            <button type="button" class="btn btn-sm btn-outline-secondary admin-mark-incomplete"
                                                                data-item-id="<?php echo $item->id; ?>">
                                                                <i data-feather="x" class="icon-14"></i> <?php echo app_lang('mark_incomplete'); ?>
                                                            </button>
                                                        <?php endif; ?>
                                                    <?php endif; ?>

                                                    <?php if ($is_completed): ?>
                                                        <span class="badge bg-success ms-2 completed-badge">
                                                            <i data-feather="check-circle" class="icon-14"></i> <?php echo app_lang('completed'); ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php elseif ($item->field_type == 'file' || $item->field_type == 'multifile'): ?>
                                                <?php if ($is_client): ?>
                                                    <div class="mt-2">
                                                        <button type="button" class="btn btn-sm btn-primary upload-file-btn"
                                                            data-item-id="<?php echo $item->id; ?>"
                                                            data-onboarding-id="<?php echo $onboarding->id; ?>">
                                                            <i data-feather="upload" class="icon-14"></i> <?php echo app_lang('upload'); ?>
                                                        </button>
                                                        <?php if ($is_completed): ?>
                                                            <span class="badge bg-success ms-2 completed-badge">
                                                                <i data-feather="check-circle" class="icon-14"></i> <?php echo app_lang('completed'); ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <?php if (!$is_completed): ?>
                                                        <button type="button" class="btn btn-sm btn-outline-success admin-mark-complete mt-2" data-item-id="<?php echo $item->id; ?>">
                                                            <i data-feather="check" class="icon-14"></i> <?php echo app_lang('mark_complete'); ?>
                                                        </button>
                                                    <?php else: ?>
                                                        <button type="button" class="btn btn-sm btn-outline-secondary admin-mark-incomplete mt-2" data-item-id="<?php echo $item->id; ?>">
                                                            <i data-feather="x" class="icon-14"></i> <?php echo app_lang('mark_incomplete'); ?>
                                                        </button>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Sidebar -->
        <div class="col-md-4">
            <!-- Checklist Info -->
            <div class="card mb-3">
                <div class="card-header"><h5 class="mb-0"><i data-feather="info" class="icon-16"></i> <?php echo app_lang('details'); ?></h5></div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="text-muted"><?php echo app_lang('client'); ?></td><td><strong><?php echo $onboarding->company_name; ?></strong></td></tr>
                        <?php if ($onboarding->assigned_to_user): ?>
                        <tr><td class="text-muted"><?php echo app_lang('assigned_to'); ?></td><td><?php echo $onboarding->assigned_to_user; ?></td></tr>
                        <?php endif; ?>
                        <?php if ($onboarding->due_date && $onboarding->due_date != '0000-00-00'): ?>
                        <tr><td class="text-muted"><?php echo app_lang('due_date'); ?></td><td><?php echo format_to_date($onboarding->due_date, false); ?></td></tr>
                        <?php endif; ?>
                        <tr><td class="text-muted"><?php echo app_lang('progress'); ?></td><td><span id="sidebar-progress"><?php echo round($onboarding->progress_percentage); ?>%</span></td></tr>
                        <?php if ($onboarding->started_at): ?>
                        <tr><td class="text-muted"><?php echo app_lang('started'); ?></td><td><?php echo format_to_relative_time($onboarding->started_at); ?></td></tr>
                        <?php endif; ?>
                        <?php if ($onboarding->completed_at): ?>
                        <tr><td class="text-muted"><?php echo app_lang('completed'); ?></td><td><?php echo format_to_relative_time($onboarding->completed_at); ?></td></tr>
                        <?php endif; ?>
                    </table>
                    <?php if (!$is_client): ?>
                        <div class="mt-2">
                            <?php echo modal_anchor(get_uri("client_onboarding/modal_form"), "<i data-feather='edit-2' class='icon-14'></i> " . app_lang('edit'), array("class" => "btn btn-sm btn-default", "title" => app_lang('edit'), "data-post-id" => $onboarding->id)); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Activity Log -->
            <div class="card">
                <div class="card-header"><h5 class="mb-0"><i data-feather="activity" class="icon-16"></i> <?php echo app_lang('activity'); ?></h5></div>
                <div class="card-body p-0" style="max-height: 400px; overflow-y: auto;" id="activity-log-container">
                    <?php if (!empty($activity_log)): ?>
                        <ul class="list-unstyled mb-0">
                            <?php foreach ($activity_log as $log): ?>
                                <li class="p-3 border-bottom">
                                    <div class="d-flex">
                                        <div class="flex-shrink-0">
                                            <img src="<?php echo get_avatar($log->user_avatar); ?>" class="avatar-sm rounded-circle" />
                                        </div>
                                        <div class="flex-grow-1 ms-2">
                                            <strong><?php echo $log->user_name; ?></strong>
                                            <br/><small class="text-muted"><?php echo $log->action_description; ?></small>
                                            <br/><small class="text-muted"><i data-feather="clock" class="icon-12"></i> <?php echo format_to_relative_time($log->created_at); ?></small>
                                        </div>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-muted text-center p-3"><em><?php echo app_lang('no_activity_yet'); ?></em></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
var ONBOARDING_ID = <?php echo $onboarding->id; ?>;
var SAVE_RESPONSE_URL = '<?php echo get_uri("client_onboarding/save_response"); ?>';
var UPLOAD_FILE_URL = '<?php echo get_uri("client_onboarding/upload_file"); ?>';
var IS_CLIENT = <?php echo $is_client ? 'true' : 'false'; ?>;

$(document).ready(function () {

    // ─── Save text/select/radio/checkbox/date/number response ───────────────
    function saveResponse(itemId, responseText, isCompleted, callback) {
        $.ajax({
            url: SAVE_RESPONSE_URL,
            type: 'POST',
            data: {
                onboarding_id: ONBOARDING_ID,
                template_item_id: itemId,
                response_text: responseText,
                is_completed: isCompleted ? 1 : 0,
                <?php echo csrf_token(); ?>: '<?php echo csrf_hash(); ?>'
            },
            success: function(result) {
                try { var r = (typeof result === 'string') ? JSON.parse(result) : result; } catch(e) { var r = {success:false}; }
                if (r.success) {
                    updateProgress(r);
                    if (callback) callback(r);
                } else {
                    appAlert.error(r.message || '<?php echo app_lang("error_occurred"); ?>');
                }
            },
            error: function() { appAlert.error('<?php echo app_lang("error_occurred"); ?>'); }
        });
    }

    function updateProgress(r) {
        var pct = Math.round(r.progress || 0);
        $('#checklist-progress-bar').css('width', pct + '%').text(pct + '%');
        $('#completed-items-count').text(r.completed_items || 0);
        $('#completed-required-count').text(r.completed_required_items || 0);
        $('#sidebar-progress').text(pct + '%');
        // Update status badge colour
        var badge = $('#status-badge');
        if (r.status == 'completed') { badge.removeClass('bg-secondary bg-info').addClass('bg-success').text('<?php echo app_lang("completed"); ?>'); }
        else if (r.status == 'in_progress') { badge.removeClass('bg-secondary bg-success').addClass('bg-info').text('<?php echo app_lang("in_progress"); ?>'); }
    }

    function markItemDone($item, done) {
        if (done) {
            $item.addClass('item-done');
            if (!$item.find('.completed-badge').length) {
                $item.find('.save-item-response, .admin-mark-complete').after('<span class="badge bg-success ms-2 completed-badge"><i data-feather="check-circle" class="icon-14"></i> <?php echo app_lang("completed"); ?></span>');
            }
            $item.find('.save-item-response').html('<i data-feather="check" class="icon-14"></i> <?php echo app_lang("update"); ?>');
            $item.find('.admin-mark-complete').replaceWith('<button type="button" class="btn btn-sm btn-outline-secondary admin-mark-incomplete" data-item-id="' + $item.data('item-id') + '"><i data-feather="x" class="icon-14"></i> <?php echo app_lang("mark_incomplete"); ?></button>');
        } else {
            $item.removeClass('item-done');
            $item.find('.completed-badge').remove();
            $item.find('.admin-mark-incomplete').replaceWith('<button type="button" class="btn btn-sm btn-outline-success admin-mark-complete" data-item-id="' + $item.data('item-id') + '"><i data-feather="check" class="icon-14"></i> <?php echo app_lang("mark_complete"); ?></button>');
        }
        if (typeof feather !== 'undefined') feather.replace();
    }

    // ─── Client: save button ─────────────────────────────────────────────────
    $(document).on('click', '.save-item-response', function() {
        var $btn = $(this);
        var itemId = $btn.data('item-id');
        var fieldType = $btn.data('field-type');
        var $item = $('.checklist-item[data-item-id="' + itemId + '"]');
        var responseText = '';

        if (fieldType === 'checkbox') {
            var checked = [];
            $item.find('.item-checkbox:checked').each(function() { checked.push($(this).val()); });
            responseText = JSON.stringify(checked);
        } else if (fieldType === 'radio') {
            responseText = $item.find('.item-response-radio:checked').val() || '';
        } else {
            responseText = $item.find('.item-response').val() || '';
        }

        // Required check
        var $field = $item.find('.item-response, .item-response-radio, .item-checkbox');
        if ($field.prop('required') && !responseText) {
            appAlert.error('<?php echo app_lang("field_required"); ?>');
            return;
        }

        $btn.prop('disabled', true);
        saveResponse(itemId, responseText, true, function(r) {
            $btn.prop('disabled', false);
            markItemDone($item, true);
            appAlert.success('<?php echo app_lang("record_saved"); ?>');
        });
    });

    // ─── Admin: mark complete ────────────────────────────────────────────────
    $(document).on('click', '.admin-mark-complete', function() {
        var itemId = $(this).data('item-id');
        var $item = $('.checklist-item[data-item-id="' + itemId + '"]');
        saveResponse(itemId, 'completed', true, function(r) {
            markItemDone($item, true);
        });
    });

    $(document).on('click', '.admin-mark-incomplete', function() {
        var itemId = $(this).data('item-id');
        var $item = $('.checklist-item[data-item-id="' + itemId + '"]');
        saveResponse(itemId, '', false, function(r) {
            markItemDone($item, false);
        });
    });

    // ─── File upload ─────────────────────────────────────────────────────────
    $(document).on('click', '.upload-file-btn', function() {
        var itemId = $(this).data('item-id');
        var $input = $('.file-upload-input[data-item-id="' + itemId + '"]');
        if (!$input.val()) {
            appAlert.error('<?php echo app_lang("please_select_a_file"); ?>');
            return;
        }

        var $btn = $(this);
        var $progress = $input.closest('.file-upload-area').find('.upload-progress');
        var formData = new FormData();
        var files = $input[0].files;

        for (var i = 0; i < files.length; i++) {
            formData.append('files[]', files[i]);
        }
        formData.append('onboarding_id', ONBOARDING_ID);
        formData.append('template_item_id', itemId);
        formData.append('<?php echo csrf_token(); ?>', '<?php echo csrf_hash(); ?>');

        $btn.prop('disabled', true);
        $progress.show();

        $.ajax({
            url: UPLOAD_FILE_URL,
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(result) {
                try { var r = (typeof result === 'string') ? JSON.parse(result) : result; } catch(e) { var r = {success:false}; }
                $btn.prop('disabled', false);
                $progress.hide();
                if (r.success) {
                    appAlert.success(r.message || '<?php echo app_lang("file_uploaded"); ?>');
                    updateProgress(r);
                    // Append new file links
                    var $container = $('#files-' + itemId);
                    if (r.files) {
                        $.each(r.files, function(i, f) {
                            $container.append('<div class="d-flex align-items-center mb-1 file-entry"><i data-feather="file" class="icon-14 me-2 text-primary"></i><a href="<?php echo get_uri("client_onboarding/download_file/"); ?>' + f.id + '" target="_blank" class="me-2">' + f.name + '</a><small class="text-muted">(' + Math.round(f.size/1024) + ' KB)</small></div>');
                        });
                    }
                    $input.val('');
                    var $item = $('.checklist-item[data-item-id="' + itemId + '"]');
                    markItemDone($item, true);
                    if (typeof feather !== 'undefined') feather.replace();
                } else {
                    appAlert.error(r.message || '<?php echo app_lang("error_occurred"); ?>');
                }
            },
            error: function() {
                $btn.prop('disabled', false);
                $progress.hide();
                appAlert.error('<?php echo app_lang("error_occurred"); ?>');
            }
        });
    });

    // Init feather icons
    if (typeof feather !== 'undefined') feather.replace();
});
</script>

<style>
.item-done > .form-group > label { text-decoration: none; }
.item-done { background: rgba(40,167,69,0.04); border-radius: 4px; padding: 8px; }
</style>
