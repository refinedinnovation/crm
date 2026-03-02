<?php
// Section items keyed by section_id for easy access
$items_by_section = array();
foreach ($items as $item) {
    $items_by_section[$item->section_id][] = $item;
}
?>

<div class="card">
    <div class="card-header">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h4 class="mb-0">
                    <i data-feather="<?php echo $template->icon; ?>" class="icon-18 me-2" style="color: <?php echo $template->color; ?>"></i>
                    <?php echo $template->title; ?>
                </h4>
                <?php if ($template->description): ?>
                    <small class="text-muted"><?php echo $template->description; ?></small>
                <?php endif; ?>
            </div>
            <div class="col-md-4 text-end">
                <?php echo modal_anchor(get_uri("onboarding_templates/modal_form"), "<i data-feather='settings' class='icon-16'></i> " . app_lang('edit_settings'), array("class" => "btn btn-default btn-sm me-2", "title" => app_lang('edit_settings'), "data-post-id" => $template->id)); ?>
                <?php echo modal_anchor(get_uri("onboarding_templates/section_modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> " . app_lang('add_section'), array("class" => "btn btn-primary btn-sm", "title" => app_lang('add_section'), "data-post-template_id" => $template->id)); ?>
            </div>
        </div>
    </div>

    <div class="card-body p-0">
        <?php if (empty($sections)): ?>
            <div class="text-center p-5">
                <i data-feather="layers" class="icon-48 text-muted mb-3"></i>
                <h5 class="text-muted"><?php echo app_lang('no_sections_yet'); ?></h5>
                <p class="text-muted"><?php echo app_lang('add_section_to_get_started'); ?></p>
                <?php echo modal_anchor(get_uri("onboarding_templates/section_modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> " . app_lang('add_first_section'), array("class" => "btn btn-primary mt-2", "title" => app_lang('add_section'), "data-post-template_id" => $template->id)); ?>
            </div>
        <?php else: ?>
            <div id="sections-container" class="p-3">
                <?php foreach ($sections as $section): ?>
                    <?php
                    $section_items = isset($items_by_section[$section->id]) ? $items_by_section[$section->id] : array();
                    ?>
                    <div class="card mb-3 section-card" id="section-<?php echo $section->id; ?>">
                        <div class="card-header bg-light d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center">
                                <i data-feather="menu" class="icon-16 me-2 text-muted section-drag-handle" style="cursor:grab;" title="<?php echo app_lang('drag_to_reorder'); ?>"></i>
                                <div>
                                    <strong><?php echo $section->title; ?></strong>
                                    <?php if ($section->description): ?>
                                        <br><small class="text-muted"><?php echo $section->description; ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="d-flex gap-1">
                                <span class="badge bg-secondary me-2"><?php echo count($section_items); ?> <?php echo app_lang('items'); ?></span>
                                <?php echo modal_anchor(get_uri("onboarding_templates/item_modal_form"), "<i data-feather='plus' class='icon-14'></i>", array("class" => "btn btn-sm btn-primary", "title" => app_lang('add_item'), "data-post-section_id" => $section->id, "data-post-template_id" => $template->id)); ?>
                                <?php echo modal_anchor(get_uri("onboarding_templates/section_modal_form"), "<i data-feather='edit-2' class='icon-14'></i>", array("class" => "btn btn-sm btn-default", "title" => app_lang('edit'), "data-post-id" => $section->id, "data-post-template_id" => $template->id)); ?>
                                <?php echo js_anchor("<i data-feather='trash-2' class='icon-14'></i>", array('class' => 'btn btn-sm btn-default delete', 'title' => app_lang('delete'), "data-id" => $section->id, "data-action-url" => get_uri("onboarding_templates/delete_section"), "data-action" => "delete")); ?>
                            </div>
                        </div>

                        <div class="card-body p-0">
                            <div class="items-container" id="items-section-<?php echo $section->id; ?>" data-section-id="<?php echo $section->id; ?>">
                                <?php if (empty($section_items)): ?>
                                    <div class="text-center p-3 text-muted no-items-msg">
                                        <small><?php echo app_lang('no_items_in_section'); ?> &mdash; <?php echo modal_anchor(get_uri("onboarding_templates/item_modal_form"), app_lang('add_item'), array("class" => "text-primary", "title" => app_lang('add_item'), "data-post-section_id" => $section->id, "data-post-template_id" => $template->id)); ?></small>
                                    </div>
                                <?php else: ?>
                                    <table class="table table-sm mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th width="30"></th>
                                                <th><?php echo app_lang('item'); ?></th>
                                                <th width="120"><?php echo app_lang('type'); ?></th>
                                                <th width="80" class="text-center"><?php echo app_lang('required'); ?></th>
                                                <th width="100" class="text-center"><?php echo app_lang('actions'); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($section_items as $item): ?>
                                            <tr class="item-row" id="item-<?php echo $item->id; ?>" data-id="<?php echo $item->id; ?>">
                                                <td class="text-muted item-drag-handle" style="cursor:grab;vertical-align:middle;">
                                                    <i data-feather="menu" class="icon-14"></i>
                                                </td>
                                                <td style="vertical-align:middle;">
                                                    <strong><?php echo $item->title; ?></strong>
                                                    <?php if ($item->description): ?>
                                                        <br><small class="text-muted"><?php echo $item->description; ?></small>
                                                    <?php endif; ?>
                                                    <?php if ($item->field_type == 'select' || $item->field_type == 'radio' || $item->field_type == 'checkbox') : ?>
                                                        <?php if ($item->field_options): ?>
                                                            <br><small class="text-info"><i data-feather="list" class="icon-12"></i> <?php echo str_replace("\n", ", ", trim($item->field_options)); ?></small>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </td>
                                                <td style="vertical-align:middle;">
                                                    <?php
                                                    $type_icons = array(
                                                        'text' => 'type',
                                                        'textarea' => 'align-left',
                                                        'email' => 'mail',
                                                        'url' => 'link',
                                                        'date' => 'calendar',
                                                        'number' => 'hash',
                                                        'file' => 'file',
                                                        'multifile' => 'paperclip',
                                                        'select' => 'chevron-down',
                                                        'checkbox' => 'check-square',
                                                        'radio' => 'circle',
                                                        'heading' => 'bold',
                                                        'paragraph' => 'align-left',
                                                    );
                                                    $icon = isset($type_icons[$item->field_type]) ? $type_icons[$item->field_type] : 'help-circle';
                                                    ?>
                                                    <span class="badge badge-light">
                                                        <i data-feather="<?php echo $icon; ?>" class="icon-12"></i>
                                                        <?php echo ucfirst($item->field_type); ?>
                                                    </span>
                                                </td>
                                                <td class="text-center" style="vertical-align:middle;">
                                                    <?php if ($item->is_required): ?>
                                                        <span class="text-danger" title="<?php echo app_lang('required'); ?>">&#10003;</span>
                                                    <?php else: ?>
                                                        <span class="text-muted">&mdash;</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center" style="vertical-align:middle;">
                                                    <?php echo modal_anchor(get_uri("onboarding_templates/item_modal_form"), "<i data-feather='edit-2' class='icon-14'></i>", array("class" => "btn btn-sm btn-default", "title" => app_lang('edit'), "data-post-id" => $item->id, "data-post-section_id" => $section->id, "data-post-template_id" => $template->id)); ?>
                                                    <?php echo js_anchor("<i data-feather='trash-2' class='icon-14'></i>", array('class' => 'btn btn-sm btn-default delete', 'title' => app_lang('delete'), "data-id" => $item->id, "data-action-url" => get_uri("onboarding_templates/delete_item"), "data-action" => "delete")); ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="p-3 pt-0">
                <?php echo modal_anchor(get_uri("onboarding_templates/section_modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> " . app_lang('add_section'), array("class" => "btn btn-default", "title" => app_lang('add_section'), "data-post-template_id" => $template->id)); ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script type="text/javascript">
$(document).ready(function () {
    // Re-init feather icons after dynamic content load
    if (typeof feather !== 'undefined') {
        feather.replace();
    }
});
</script>
