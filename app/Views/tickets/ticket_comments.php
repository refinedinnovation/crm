<div class="ticket-conversation-toolbar">
    <div class="ticket-conversation-title">Conversations</div>
    <div class="ticket-conversation-filters">
        <label class="ticket-filter-option">
            <input type="checkbox" class="ticket-comment-filter" data-filter-type="reply" checked>
            <span><?php echo app_lang("replies"); ?></span>
        </label>
        <label class="ticket-filter-option">
            <input type="checkbox" class="ticket-comment-filter" data-filter-type="note" checked>
            <span><?php echo app_lang("notes"); ?></span>
        </label>
        <label class="ticket-filter-option">
            <input type="checkbox" class="ticket-comment-filter" data-filter-type="system" checked>
            <span><?php echo app_lang("notifications"); ?></span>
        </label>
    </div>
</div>

<?php
$closed_statuses_for_send = array("closed");
$closed_statuses_setting_for_send = trim((string) get_setting("ticket_closed_statuses"));
if ($closed_statuses_setting_for_send) {
    $closed_statuses_for_send = array();
    foreach (explode(",", $closed_statuses_setting_for_send) as $status_item) {
        $status_item = trim(strtolower(str_replace(array(" ", "-"), "_", $status_item)));
        if ($status_item) {
            $closed_statuses_for_send[] = $status_item;
        }
    }
    if (!in_array("closed", $closed_statuses_for_send, true)) {
        $closed_statuses_for_send[] = "closed";
    }
}
$is_ticket_currently_closed = in_array(strtolower((string) $ticket_info->status), $closed_statuses_for_send, true) ? 1 : 0;
?>

<?php
//for assending mode, show the comment box at the top
if (!$sort_as_decending) {
?>
    <div id="ticket-comments-list">
        <?php foreach ($comments as $comment) {
            echo view("tickets/comment_row", array("comment" => $comment));
        } ?>
    </div>
<?php
}
?>

<div id="comment-form-container" class="hidden-xs">
    <?php echo form_open(get_uri("tickets/save_comment"), array("id" => "comment-form", "class" => "general-form", "role" => "form")); ?>
    <div class="p15 d-flex">
        <div class="flex-shrink-0 hidden-xs">
            <div class="avatar avatar-xs mr15">
                <img src="<?php echo get_avatar($login_user->image); ?>" alt="..." />
            </div>
        </div>

        <div class="w-100">
            <div id="ticket-comment-dropzone" class="post-dropzone form-group">
                <input type="hidden" name="ticket_id" value="<?php echo $ticket_info->id; ?>">
                <input type="hidden" id="is-note" name="is_note" value="0">
                <input type="hidden" id="send-ticket-status" name="send_ticket_status" value="">
                <input type="hidden" id="send-close-code" name="send_close_code" value="">
                <input type="hidden" id="send-status-reason" name="send_status_reason" value="">
                <input type="hidden" id="send-reopen-reason" name="reopen_reason" value="">
                <input type="hidden" id="ticket-current-status" value="<?php echo esc(strtolower((string) $ticket_info->status)); ?>">
                <input type="hidden" id="ticket-current-is-closed" value="<?php echo $is_ticket_currently_closed; ?>">
                <?php
                echo form_textarea(array(
                    "id" => "description",
                    "name" => "description",
                    "class" => "form-control",
                    "style" => "height: 165px",
                    "value" => process_images_from_content(get_setting('user_' . $login_user->id . '_signature'), false),
                    "placeholder" => app_lang('write_a_comment'),
                    "data-rule-required" => true,
                    "data-msg-required" => app_lang("field_required"),
                    "data-rich-text-editor" => true,
                    // "data-keep-rich-text-editor-after-submit"=>"1",
                    "data-move-cursor-to-first" => "1",
                    "data-toolbar" => "mini_toolbar",
                    "data-encode_ajax_post_data" => "1"
                ));
                ?>
                <?php echo view("includes/dropzone_preview"); ?>
                <footer class="card-footer b-a clearfix ticket-view-footer-button">
                    <div class="float-start d-flex align-items-center gap-2">
                        <?php echo view("includes/upload_button"); ?>
                        <select name="attachment_type" id="comment-attachment-type" class="form-control form-control-sm">
                            <option value="general">General</option>
                            <option value="evidence">Evidence</option>
                            <option value="log">Log</option>
                            <option value="screenshot">Screenshot</option>
                            <option value="document">Document</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <?php
                    if ($login_user->user_type === "staff" && $view_type != "modal_view") {
                        echo modal_anchor(get_uri("tickets/insert_template_modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> <span class='hidden-xs'>" . app_lang('template') . "</span>", array("class" => "btn btn-default float-start round round-btn-xs ml10", "title" => app_lang('insert_template'), "data-post-ticket_type_id" => $ticket_info->ticket_type_id, "id" => "insert-template-btn"));
                    }
                    ?>

                    <div class="float-end d-flex align-items-center">
                        <?php if ($login_user->user_type === "staff") { ?>
                            <button id="save-as-note-button" class="btn btn-info text-white" type="button" data-bs-toggle="tooltip" title="<?php echo app_lang('client_will_not_see_any_notes') ?>"><i data-feather='message-circle' class='icon-16'></i><span class="hidden-xs ml5""><?php echo app_lang("save_as_note"); ?></span></button>
                        <?php } ?>
                        <div class="btn-group ml5">
                            <button id="save-ticket-comment-button" class="btn btn-primary" type="submit"><i data-feather='send' class='icon-16'></i><span class="ml5"><?php echo app_lang("send"); ?></span></button>
                            <?php if ($login_user->user_type === "staff" && isset($send_status_actions) && count($send_status_actions)) { ?>
                                <button type="button" class="btn btn-primary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
                                    <span class="visually-hidden">Toggle Dropdown</span>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <?php foreach ($send_status_actions as $status_action) { ?>
                                        <li>
                                            <a class="dropdown-item send-with-status-option" href="javascript:;" data-send-status="<?php echo esc($status_action["id"]); ?>" data-is-closed="<?php echo (int) $status_action["is_closed"]; ?>" data-requires-reason="<?php echo (int) get_array_value($status_action, "requires_reason"); ?>">
                                                <?php echo "Send & " . esc($status_action["label"]); ?>
                                            </a>
                                        </li>
                                    <?php } ?>
                                </ul>
                            <?php } ?>
                        </div>
                    </div>
                </footer>
            </div>
        </div>

    </div>
    <?php echo form_close(); ?>
</div>

<?php
//for decending mode, show the comment box at the bottom
if ($sort_as_decending) {
?>
    <div id="ticket-comments-list">
        <?php foreach ($comments as $comment) {
            echo view("tickets/comment_row", array("comment" => $comment));
        } ?>
    </div>
<?php
}
?>
