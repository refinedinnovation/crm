<?php
$summary = isset($ticket_checklist_summary) ? $ticket_checklist_summary : array("total" => 0, "completed" => 0, "required_total" => 0, "required_completed" => 0, "percent" => 0);
$items = isset($ticket_checklist_items) ? $ticket_checklist_items : array();
$templates = isset($ticket_checklist_templates) ? $ticket_checklist_templates : array();
$can_edit = isset($login_user) && $login_user->user_type === "staff";
?>
<div class="card">
    <div class="card-header fw-bold d-flex align-items-center justify-content-between">
        <span><i data-feather="check-circle" class="icon-16"></i> &nbsp;<?php echo app_lang("checklists"); ?></span>
        <span class="badge bg-light text-dark"><?php echo (int) $summary["completed"]; ?>/<?php echo (int) $summary["total"]; ?> done</span>
    </div>
    <div class="card-body">
        <div class="mb15">
            <div class="d-flex justify-content-between mb5">
                <span class="text-off">Completion</span>
                <strong><?php echo (int) $summary["percent"]; ?>%</strong>
            </div>
            <div class="progress" style="height:8px;">
                <div class="progress-bar" role="progressbar" style="width: <?php echo (int) $summary["percent"]; ?>%;" aria-valuenow="<?php echo (int) $summary["percent"]; ?>" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
            <div class="mt5 text-off small">Required: <?php echo (int) $summary["required_completed"]; ?>/<?php echo (int) $summary["required_total"]; ?></div>
        </div>

        <?php if ($can_edit) { ?>
            <div class="row mb10">
                <div class="col-md-8">
                    <select id="ticket-checklist-template-select" class="form-control">
                        <option value="">- Add template checklist -</option>
                        <?php foreach ($templates as $template) { ?>
                            <option value="<?php echo (int) $template->id; ?>"><?php echo esc($template->title); ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="button" class="btn btn-default w-100" id="ticket-add-template-checklist-btn"><i data-feather="plus-circle" class="icon-16"></i> Add template</button>
                </div>
            </div>

            <div class="row mb15">
                <div class="col-md-8">
                    <input type="text" id="ticket-checklist-custom-title" class="form-control" placeholder="Add custom checklist item">
                </div>
                <div class="col-md-2">
                    <label class="checkbox-inline mt10">
                        <input type="checkbox" id="ticket-checklist-custom-required" checked> Required
                    </label>
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-default w-100" id="ticket-add-custom-checklist-btn"><i data-feather="plus" class="icon-16"></i> Add</button>
                </div>
            </div>
        <?php } ?>

        <div id="ticket-checklist-items-list">
            <?php if (!count($items)) { ?>
                <div class="text-off p10 b-a rounded">No checklist items yet.</div>
            <?php } else { ?>
                <?php foreach ($items as $item) { ?>
                    <?php
                    $checked = ((int) $item->is_checked === 1);
                    $required = ((int) $item->is_required === 1);
                    ?>
                    <div class="list-group-item mb5 checklist-item-row b-a rounded text-break d-flex align-items-center justify-content-between" id="ticket-checklist-item-row-<?php echo (int) $item->id; ?>">
                        <div class="d-flex align-items-center">
                            <?php if ($can_edit) { ?>
                                <a href="javascript:;" class="ticket-checklist-toggle" data-id="<?php echo (int) $item->id; ?>" data-value="<?php echo $checked ? 0 : 1; ?>">
                                    <span class="<?php echo $checked ? "checkbox-checked" : "checkbox-blank"; ?> mr10 mt-1 float-start"></span>
                                </a>
                            <?php } else { ?>
                                <span class="<?php echo $checked ? "checkbox-checked" : "checkbox-blank"; ?> mr10 mt-1 float-start"></span>
                            <?php } ?>
                            <div>
                                <span class="font-13 <?php echo $checked ? "text-line-through text-off" : ""; ?>"><?php echo esc($item->title); ?></span>
                                <?php if ($required) { ?>
                                    <span class="badge bg-danger ms5">Req</span>
                                <?php } ?>
                                <?php if ($checked && $item->completed_by_name) { ?>
                                    <div class="text-off small">Completed by <?php echo esc($item->completed_by_name); ?> <?php echo $item->completed_at ? ("on " . format_to_datetime($item->completed_at)) : ""; ?></div>
                                <?php } ?>
                            </div>
                        </div>
                        <?php if ($can_edit) { ?>
                            <a href="javascript:;" class="ticket-checklist-delete text-off" data-id="<?php echo (int) $item->id; ?>"><i data-feather="x" class="icon-16"></i></a>
                        <?php } ?>
                    </div>
                <?php } ?>
            <?php } ?>
        </div>
    </div>
</div>
