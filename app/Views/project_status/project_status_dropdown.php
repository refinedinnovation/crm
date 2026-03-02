<?php

$statuses = array();
foreach ($project_statuses as $status) {

    $is_selected = false;

    if (isset($selected_status_id) && $selected_status_id) {
        //if there is any specific status selected, select only the status.
        if ($selected_status_id == $status->id) {
            $is_selected = true;
        }
    } else if (!empty($exclude_completed_by_default)) {
        $status_key = strtolower((string) $status->key_name);
        $status_title = strtolower((string) $status->title);
        $is_selected = ($status_key !== "completed" && $status_title !== "completed");
    }

    $statuses[] = array("text" => ($status->title_language_key ? app_lang($status->title_language_key) : $status->title), "value" => $status->id, "isChecked" => $is_selected);
}

echo json_encode($statuses);
