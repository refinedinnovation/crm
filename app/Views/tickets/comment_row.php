<?php
$is_system_message = (!$comment->created_by || $comment->created_by == 999999999) ? 1 : 0;
$comment_type = $comment->is_note ? "note" : ($is_system_message ? "system" : "reply");
$is_requester_message = (!$comment->is_note && !$is_system_message && $comment->user_type !== "staff") ? 1 : 0;
$is_admin_message = (!$comment->is_note && !$is_system_message && $comment->user_type === "staff" && (int) ($comment->is_admin ?? 0) === 1) ? 1 : 0;
$comment_role_class = "ticket-comment-staff";
if ($comment->is_note) {
    $comment_role_class = "ticket-comment-note";
} else if ($is_requester_message) {
    $comment_role_class = "ticket-comment-requester";
} else if ($is_system_message) {
    $comment_role_class = "ticket-comment-system";
}

$role_label = "Engineer";
$role_icon = "tool";
$role_badge_class = "ticket-role-engineer";
if ($is_system_message) {
    $role_label = "System";
    $role_icon = "cpu";
    $role_badge_class = "ticket-role-system";
} else if ($comment->is_note) {
    $role_label = "Private Note";
    $role_icon = "lock";
    $role_badge_class = "ticket-role-note";
} else if ($is_requester_message) {
    $role_label = "Requester";
    $role_icon = "user";
    $role_badge_class = "ticket-role-requester";
} else if ($is_admin_message) {
    $role_label = "Admin";
    $role_icon = "shield";
    $role_badge_class = "ticket-role-admin";
}

$avatar_value = trim((string) ($comment->created_by_avatar ?? ""));
$has_custom_avatar = ($avatar_value && !in_array(strtolower($avatar_value), array("avatar.jpg", "default_avatar.jpg"), true));
$source_key = strtolower(trim((string) ($comment->source ?? "")));
if (!$source_key) {
    if ($is_system_message) {
        $source_key = "system";
    } else if ($is_requester_message) {
        $source_key = "portal";
    } else {
        $source_key = "web";
    }
}
$source_label = "Web";
$source_icon = "globe";
if ($source_key === "email") {
    $source_label = "Email";
    $source_icon = "mail";
} else if ($source_key === "portal") {
    $source_label = "Portal";
    $source_icon = "monitor";
} else if ($source_key === "system") {
    $source_label = "System";
    $source_icon = "cpu";
} else if ($source_key === "api") {
    $source_label = "API";
    $source_icon = "code";
}
$attachment_type = strtolower(trim((string) ($comment->attachment_type ?? "general")));
$attachment_type_map = array(
    "general" => array("label" => "General", "icon" => "paperclip"),
    "evidence" => array("label" => "Evidence", "icon" => "shield"),
    "log" => array("label" => "Log", "icon" => "file-text"),
    "screenshot" => array("label" => "Screenshot", "icon" => "image"),
    "document" => array("label" => "Document", "icon" => "file"),
    "other" => array("label" => "Other", "icon" => "tag")
);
if (!isset($attachment_type_map[$attachment_type])) {
    $attachment_type = "general";
}
?>
<div id="ticket-comment-<?php echo $comment->id; ?>" data-comment-type="<?php echo $comment_type; ?>" class="b-b m0 text-break comment-highlight-section comment-container ticket-comment-container ticket-comment-item <?php echo $comment_role_class; ?>">
    <div class="ticket-comment-row d-flex">
        <div class="ticket-comment-avatar-col flex-shrink-0">
            <?php if ($has_custom_avatar && !$is_system_message) { ?>
                <span class="avatar avatar-sm ticket-comment-avatar-image">
                    <img src="<?php echo get_avatar($comment->created_by_avatar); ?>" alt="..." />
                </span>
            <?php } else { ?>
                <span class="ticket-role-avatar <?php echo $role_badge_class; ?>">
                    <i data-feather="<?php echo $role_icon; ?>" class="icon-16"></i>
                </span>
            <?php } ?>
        </div>
        <div class="ticket-comment-content w-100">
            <div class="ticket-comment-header">
                <?php
                if ($comment->created_by == 999999999) {
                    //user is an app boot for auto reply tickets
                    echo "<span class='dark strong'>" . get_setting('app_title') . "</span>";
                } else if (!$comment->created_by && $comment->creator_email) {
                    //user is an undefined client from email
                    echo "<span class='dark strong'>" . $comment->creator_name . " [" . app_lang("unknown_client") . "]" . "</span>";
                } else {
                    if ($comment->user_type === "staff") {
                        echo get_team_member_profile_link($comment->created_by, $comment->created_by_user, array("class" => "dark strong"));
                    } else {
                        echo get_client_contact_profile_link($comment->created_by, $comment->created_by_user, array("class" => "dark strong"));
                    }
                }
                ?>
                <span class="ticket-role-badge <?php echo $role_badge_class; ?>"><?php echo $role_label; ?></span>
                <span class="ticket-source-badge" title="Logged via">
                    <i data-feather="<?php echo $source_icon; ?>" class="icon-12"></i>
                    <?php echo $source_label; ?>
                </span>
                <?php if ($attachment_type !== "general") { ?>
                    <span class="ticket-source-badge" title="Attachment class">
                        <i data-feather="<?php echo $attachment_type_map[$attachment_type]["icon"]; ?>" class="icon-12"></i>
                        <?php echo $attachment_type_map[$attachment_type]["label"]; ?>
                    </span>
                <?php } ?>
                <small><span class="text-off ticket-comment-time"><?php echo format_to_relative_time($comment->created_at); ?></span></small>
                <?php if ($comment->is_note) { ?>
                    <span class="ticket-comment-type-badge"><?php echo app_lang("note"); ?></span>
                <?php } else if ($is_system_message) { ?>
                    <span class="ticket-comment-type-badge">System</span>
                <?php } ?>

                <?php if ($login_user->user_type == "staff") { ?>
                    <span class="float-end dropdown comment-dropdown">
                        <div class="text-off dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="true">
                            <i data-feather="chevron-down" class="icon-16 clickable"></i>
                        </div>
                        <ul class="dropdown-menu dropdown-menu-end" role="menu">

                            <?php
                            $pin_status = "";
                            $unpin_status = "";

                            if ($comment->pinned_comment_status) {
                                $pin_status = "hide";
                                $unpin_status = "";
                            } else {
                                $pin_status = "";
                                $unpin_status = "hide";
                            }
                            ?>

                            <?php if ($comment->is_note) { ?>
                                <li role="presentation"><a href="javascript:;" title="<?php echo app_lang('insert_into_editor') ?>" class="insert-into-editor-button dropdown-item"><span data-feather="clipboard" class="icon-16"></span> <?php echo app_lang('insert_into_editor'); ?></a></li>
                            <?php } else { ?>
                                <li role="presentation"><?php echo js_anchor("<i data-feather='map-pin' class='icon-16'></i> " . app_lang('pin_comment'), array("id" => "pin-comment-button-$comment->id", "class" => "dropdown-item pin-comment-button $pin_status", 'title' => app_lang('pin_comment'), "data-action-url" => get_uri("tickets/pin_comment/" . $comment->id), "data-pin-comment-id" => $comment->id)); ?> </li>
                                <li role="presentation"><?php echo ajax_anchor(get_uri("tickets/pin_comment/" . $comment->id . "/" . $comment->ticket_id), "<i data-feather='map-pin' class='icon-16'></i> " . app_lang('unpin_comment'), array("id" => "unpin-comment-button-$comment->id", "class" => "dropdown-item unpin-comment-button $unpin_status", 'title' => app_lang('unpin_comment'), "data-pin-comment-id" => $comment->id, "data-fade-out-on-success" => "#pinned-comment-$comment->id")); ?> </li>
                            <?php } ?>

                            <li role="presentation"><?php echo ajax_anchor(get_uri("tickets/delete_comment/$comment->id"), "<i data-feather='x' class='icon-16'></i> " . app_lang('delete'), array("class" => "dropdown-item", "title" => app_lang('delete'), "data-fade-out-on-success" => "#ticket-comment-$comment->id")); ?> </li>
                        </ul>
                    </span>
                <?php } ?>

                <?php if (!$comment->created_by && $comment->creator_email) { ?>
                    <div class="block text-off"><?php echo $comment->creator_email; ?></div>
                <?php } ?>
            </div>

            <?php if ($comment->is_note) {
                echo "<textarea id='ticket-comment-description' class='hide'>" . $comment->description . "</textarea>";
            } ?>

            <p class="ticket-comment-body">
                <?php
                $files = array();
                if ($comment->files) {
                    $files = unserialize($comment->files);
                }

                $comment_description = "";
                if ($comment->description) {
                    $comment_description = custom_nl2br(link_it(process_images_from_content($comment->description)), true);

                    if ($source_key === "email") {
                        // Email signatures often include large/irrelevant inline graphics.
                        // Keep those files as attachments, but don't render inline images in message body.
                        $comment_description = preg_replace('/<img\b[^>]*>/i', '', $comment_description);
                        $comment_description = preg_replace('/<svg\b[^>]*>.*?<\/svg>/is', '', $comment_description);
                    } else {
                        foreach ($files as $key => $attachment) {
                            if (
                                !get_array_value($attachment, "content_id") ||
                                !str_contains($comment_description, "cid:" . get_array_value($attachment, "content_id"))
                            ) {
                                continue;
                            }

                            $url = get_source_url_of_file($attachment, get_setting("timeline_file_path"), "thumbnail");
                            $comment_description = str_replace("cid:" . get_array_value($attachment, "content_id"), $url, $comment_description);

                            // don't show this file anymore as attachment
                            unset($files[$key]);
                        }
                    }
                }

                echo $comment_description;
                ?>
            </p>

            <div class="comment-image-box clearfix">

                <?php
                if ($files) {
                    $total_files = count($files);
                    if ($source_key !== "email") {
                        echo view("includes/timeline_preview", array("files" => $files));
                    }

                    if ($total_files) {
                        $download_caption = app_lang('download');
                        if ($total_files > 1) {
                            $download_caption = sprintf(app_lang('download_files'), $total_files);
                        }
                        echo "<i data-feather='paperclip' class='icon-16'></i>";
                        echo anchor(get_uri("tickets/download_comment_files/" . $comment->id), $download_caption, array("class" => "float-end", "title" => $download_caption));
                    }
                }

                ?>
            </div>
        </div>
    </div>
</div>
