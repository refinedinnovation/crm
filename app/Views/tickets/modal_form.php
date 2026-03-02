<?php echo form_open(get_uri("tickets/save"), array("id" => "ticket-form", "class" => "general-form", "role" => "form")); ?>
<div id="new-ticket-dropzone" class="post-dropzone">
    <div class="modal-body clearfix">
        <div class="container-fluid">
            <input type="hidden" name="id" value="<?php echo $model_info->id; ?>" />

            <div class="form-group">
                <div class="row">
                    <label for="title" class=" col-md-3"><?php echo app_lang('title'); ?></label>
                    <div class=" col-md-9">
                        <?php
                        echo form_input(array(
                            "id" => "title",
                            "name" => "title",
                            "value" => $model_info->title,
                            "class" => "form-control",
                            "placeholder" => app_lang('title'),
                            "autofocus" => true,
                            "data-rule-required" => true,
                            "data-msg-required" => app_lang("field_required"),
                        ));
                        ?>
                    </div>
                </div>
            </div>

            <!-- client can't be changed during editing -->
            <?php if ($client_id || $model_info->client_id) { ?>
                <input type="hidden" name="client_id" value="<?php echo $client_id; ?>" />
            <?php } else if (!$model_info->creator_email) { ?>
                <div class="form-group">
                    <div class="row">
                        <label for="client_id" class=" col-md-3"><?php echo app_lang('client'); ?></label>
                        <div class="col-md-9">
                            <?php
                            echo form_input(array(
                                "id" => "client_id",
                                "name" => "client_id",
                                "value" => $model_info->client_id,
                                "class" => "form-control",
                                "placeholder" => app_lang('client'),
                                "data-rule-required" => true,
                                "data-msg-required" => app_lang("field_required"),
                            ));
                            ?>
                        </div>
                    </div>
                </div>
            <?php } ?>

            <?php if (!$requested_by_id && !$model_info->id) { ?>
                <?php if ($login_user->user_type == "staff") { ?>
                    <div class="form-group">
                        <div class="row">
                            <label for="requested_by_id" class=" col-md-3"><?php echo app_lang('requested_by'); ?></label>
                            <div class="col-md-9" id="requested-by-dropdown-section">
                                <?php
                                if ($project_id || $client_id) {
                                    echo form_dropdown("requested_by_id", $requested_by_dropdown, "", "class='select2'");
                                } else {
                                    echo form_input(array(
                                        "id" => "requested_by_id",
                                        "name" => "requested_by_id",
                                        "value" => $model_info->requested_by,
                                        "class" => "form-control",
                                        "placeholder" => app_lang('requested_by')
                                    ));
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                <?php } else if ($login_user->user_type == "client") { ?>
                    <input type="hidden" name="requested_by_id" value="<?php echo $login_user->id; ?>" />
                <?php } ?>
            <?php } else { ?>
                <input type="hidden" name="requested_by_id" value="<?php echo $requested_by_id; ?>" />
            <?php } ?>

            <div class="form-group">
                <div class="row">
                    <label for="asset_id" class=" col-md-3">Asset</label>
                    <div class="col-md-9" id="asset-dropdown-section">
                        <?php echo form_dropdown("asset_id", $assets_dropdown, $model_info->asset_id, "id='asset_id' class='select2'"); ?>
                    </div>
                </div>
            </div>

            <?php if ($show_project_reference == "1") { ?>
                <?php if ($project_id) { ?>
                    <input type="hidden" name="project_id" value="<?php echo $project_id; ?>" />
                <?php } else { ?>
                    <div class="form-group">
                        <div class="row">
                            <label for="project_id" class=" col-md-3"><?php echo app_lang('project'); ?></label>
                            <div class="col-md-9" id="porject-dropdown-section">
                                <?php
                                echo form_input(array(
                                    "id" => "project_id",
                                    "name" => "project_id",
                                    "value" => $model_info->project_id,
                                    "class" => "form-control",
                                    "placeholder" => app_lang('project')
                                ));
                                ?>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            <?php } ?>

            <div class="form-group">
                <div class="row">
                    <label for="ticket_type_id" class=" col-md-3"><?php echo app_lang('ticket_type'); ?></label>
                    <div class="col-md-9">
                        <?php
                        echo form_dropdown("ticket_type_id", $ticket_types_dropdown, $model_info->ticket_type_id, "class='select2'");
                        ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="impact" class=" col-md-3">Impact</label>
                    <div class="col-md-3">
                        <?php
                        $impact_options = array(
                            'low'    => app_lang('low'),
                            'medium' => app_lang('medium'),
                            'high'   => app_lang('high')
                        );
                        $current_impact = isset($model_info->impact) && $model_info->impact ? $model_info->impact : 'medium';
                        echo form_dropdown("impact", $impact_options, $current_impact, "id='impact' class='select2' data-rule-required='true' data-msg-required='Field required'");
                        ?>
                    </div>
                    <label for="urgency" class=" col-md-3">Urgency</label>
                    <div class="col-md-3">
                        <?php
                        $urgency_options = array(
                            'low'    => app_lang('low'),
                            'medium' => app_lang('medium'),
                            'high'   => app_lang('high')
                        );
                        $current_urgency = isset($model_info->urgency) && $model_info->urgency ? $model_info->urgency : 'medium';
                        echo form_dropdown("urgency", $urgency_options, $current_urgency, "id='urgency' class='select2' data-rule-required='true' data-msg-required='Field required'");
                        ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="priority" class=" col-md-3"><?php echo app_lang('priority'); ?></label>
                    <div class="col-md-9">
                        <?php
                        $priority_options = array(
                            'low'    => app_lang('low'),
                            'medium' => app_lang('medium'),
                            'high'   => app_lang('high'),
                            'urgent' => app_lang('urgent'),
                        );
                        $current_priority = isset($model_info->priority) && $model_info->priority ? $model_info->priority : 'medium';
                        echo form_dropdown("priority", $priority_options, $current_priority, "id='priority' class='select2'");
                        ?>
                        <small class="text-muted">Priority is auto-calculated from Impact x Urgency.</small>
                    </div>
                </div>
            </div>

            <?php
            $triage_l1_value = isset($model_info->triage_l1) ? $model_info->triage_l1 : "";
            $triage_l2_value = isset($model_info->triage_l2) ? $model_info->triage_l2 : "";
            $triage_l3_value = isset($model_info->triage_l3) ? $model_info->triage_l3 : "";
            ?>

            <?php if ($login_user->user_type === "staff") { ?>
                <div class="form-group">
                    <div class="row">
                        <label for="triage_l1" class=" col-md-3">Triage Level 1</label>
                        <div class="col-md-3">
                            <?php echo form_dropdown("triage_l1", array($triage_l1_value => $triage_l1_value), $triage_l1_value, "id='triage_l1' class='select2'"); ?>
                        </div>
                        <label for="triage_l2" class=" col-md-3">Triage Level 2</label>
                        <div class="col-md-3">
                            <?php echo form_dropdown("triage_l2", array($triage_l2_value => $triage_l2_value), $triage_l2_value, "id='triage_l2' class='select2'"); ?>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <div class="row">
                        <label for="triage_l3" class=" col-md-3">Triage Level 3</label>
                        <div class="col-md-9">
                            <?php echo form_dropdown("triage_l3", array($triage_l3_value => $triage_l3_value), $triage_l3_value, "id='triage_l3' class='select2'"); ?>
                            <small class="text-muted">Mandatory triage classification for management reporting.</small>
                        </div>
                    </div>
                </div>
            <?php } else { ?>
                <input type="hidden" id="triage_l1" name="triage_l1" value="<?php echo esc($triage_l1_value); ?>">
                <input type="hidden" id="triage_l2" name="triage_l2" value="<?php echo esc($triage_l2_value); ?>">
                <input type="hidden" id="triage_l3" name="triage_l3" value="<?php echo esc($triage_l3_value); ?>">
            <?php } ?>

            <?php
            $workflow_effective_at = isset($model_info->workflow_effective_at) ? $model_info->workflow_effective_at : "";
            if ($workflow_effective_at) {
                $workflow_effective_at = date("Y-m-d\TH:i", strtotime($workflow_effective_at));
            }
            ?>
            <div id="workforce-lifecycle-fields" class="hide">
                <div class="form-group">
                    <div class="row">
                        <label for="workflow_effective_at" class=" col-md-3">Effective Date/Time</label>
                        <div class="col-md-3">
                            <?php echo form_input(array("id" => "workflow_effective_at", "name" => "workflow_effective_at", "class" => "form-control", "type" => "datetime-local", "value" => $workflow_effective_at)); ?>
                        </div>
                        <label for="workflow_asset_handover" class=" col-md-3">Asset Handover Required</label>
                        <div class="col-md-3">
                            <?php
                            echo form_dropdown("workflow_asset_handover", array("" => "-", "1" => "Yes", "0" => "No"), isset($model_info->workflow_asset_handover) ? (string) $model_info->workflow_asset_handover : "", "id='workflow_asset_handover' class='select2'");
                            ?>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <div class="row">
                        <label for="workflow_manager" class=" col-md-3">Manager/Approver</label>
                        <div class="col-md-3">
                            <?php echo form_input(array("id" => "workflow_manager", "name" => "workflow_manager", "class" => "form-control", "value" => isset($model_info->workflow_manager) ? $model_info->workflow_manager : "")); ?>
                        </div>
                        <label for="workflow_department" class=" col-md-3">Department/Location</label>
                        <div class="col-md-3">
                            <?php echo form_input(array("id" => "workflow_department", "name" => "workflow_department", "class" => "form-control", "value" => isset($model_info->workflow_department) ? $model_info->workflow_department : "")); ?>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <div class="row">
                        <label for="workflow_role_pack" class=" col-md-3">Access Profile/Role Pack</label>
                        <div class="col-md-9">
                            <?php echo form_input(array("id" => "workflow_role_pack", "name" => "workflow_role_pack", "class" => "form-control", "value" => isset($model_info->workflow_role_pack) ? $model_info->workflow_role_pack : "")); ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="waiting_on" class=" col-md-3">Waiting On</label>
                    <div class="col-md-3">
                        <?php
                        echo form_dropdown("waiting_on", array("none" => "None", "client" => "Client", "vendor" => "Vendor", "internal" => "Internal"), isset($model_info->waiting_on) && $model_info->waiting_on ? $model_info->waiting_on : "none", "id='waiting_on' class='select2'");
                        ?>
                    </div>
                    <label for="next_action_due_at" class=" col-md-3">Next Action Due</label>
                    <div class="col-md-3">
                        <?php
                        $next_action_due_at = isset($model_info->next_action_due_at) && $model_info->next_action_due_at ? date("Y-m-d\TH:i", strtotime($model_info->next_action_due_at)) : "";
                        echo form_input(array("id" => "next_action_due_at", "name" => "next_action_due_at", "class" => "form-control", "type" => "datetime-local", "value" => $next_action_due_at));
                        ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="next_action" class=" col-md-3">Next Action</label>
                    <div class="col-md-9">
                        <?php echo form_input(array("id" => "next_action", "name" => "next_action", "class" => "form-control", "value" => isset($model_info->next_action) ? $model_info->next_action : "")); ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="vendor_name" class=" col-md-3">Vendor</label>
                    <div class="col-md-3">
                        <?php echo form_input(array("id" => "vendor_name", "name" => "vendor_name", "class" => "form-control", "value" => isset($model_info->vendor_name) ? $model_info->vendor_name : "")); ?>
                    </div>
                    <label for="vendor_reference" class=" col-md-3">Vendor Ref</label>
                    <div class="col-md-3">
                        <?php echo form_input(array("id" => "vendor_reference", "name" => "vendor_reference", "class" => "form-control", "value" => isset($model_info->vendor_reference) ? $model_info->vendor_reference : "")); ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="requester_upn" class=" col-md-3">Requester UPN</label>
                    <div class="col-md-3">
                        <?php echo form_input(array("id" => "requester_upn", "name" => "requester_upn", "class" => "form-control", "value" => isset($model_info->requester_upn) ? $model_info->requester_upn : "")); ?>
                    </div>
                    <label for="requester_department" class=" col-md-3">Requester Department</label>
                    <div class="col-md-3">
                        <?php echo form_input(array("id" => "requester_department", "name" => "requester_department", "class" => "form-control", "value" => isset($model_info->requester_department) ? $model_info->requester_department : "")); ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="requester_title" class=" col-md-3">Requester Title</label>
                    <div class="col-md-3">
                        <?php echo form_input(array("id" => "requester_title", "name" => "requester_title", "class" => "form-control", "value" => isset($model_info->requester_title) ? $model_info->requester_title : "")); ?>
                    </div>
                    <label for="requester_office_location" class=" col-md-3">Office Location</label>
                    <div class="col-md-3">
                        <?php echo form_input(array("id" => "requester_office_location", "name" => "requester_office_location", "class" => "form-control", "value" => isset($model_info->requester_office_location) ? $model_info->requester_office_location : "")); ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="requester_manager_name" class=" col-md-3">Line Manager</label>
                    <div class="col-md-3">
                        <?php echo form_input(array("id" => "requester_manager_name", "name" => "requester_manager_name", "class" => "form-control", "value" => isset($model_info->requester_manager_name) ? $model_info->requester_manager_name : "")); ?>
                    </div>
                    <label for="requester_manager_email" class=" col-md-3">Manager Email</label>
                    <div class="col-md-3">
                        <?php echo form_input(array("id" => "requester_manager_email", "name" => "requester_manager_email", "class" => "form-control", "value" => isset($model_info->requester_manager_email) ? $model_info->requester_manager_email : "")); ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="vendor_next_update_at" class=" col-md-3">Next Vendor Update</label>
                    <div class="col-md-9">
                        <?php
                        $vendor_next_update_at = isset($model_info->vendor_next_update_at) && $model_info->vendor_next_update_at ? date("Y-m-d\TH:i", strtotime($model_info->vendor_next_update_at)) : "";
                        echo form_input(array("id" => "vendor_next_update_at", "name" => "vendor_next_update_at", "class" => "form-control", "type" => "datetime-local", "value" => $vendor_next_update_at));
                        ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="resolution_root_cause" class=" col-md-3">Root Cause</label>
                    <div class="col-md-9">
                        <?php echo form_textarea(array("id" => "resolution_root_cause", "name" => "resolution_root_cause", "class" => "form-control", "rows" => 2, "value" => isset($model_info->resolution_root_cause) ? $model_info->resolution_root_cause : "")); ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="resolution_fix" class=" col-md-3">Fix Applied</label>
                    <div class="col-md-9">
                        <?php echo form_textarea(array("id" => "resolution_fix", "name" => "resolution_fix", "class" => "form-control", "rows" => 2, "value" => isset($model_info->resolution_fix) ? $model_info->resolution_fix : "")); ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="resolution_prevention" class=" col-md-3">Prevention</label>
                    <div class="col-md-9">
                        <?php echo form_textarea(array("id" => "resolution_prevention", "name" => "resolution_prevention", "class" => "form-control", "rows" => 2, "value" => isset($model_info->resolution_prevention) ? $model_info->resolution_prevention : "")); ?>
                    </div>
                </div>
            </div>

            <?php if (!$model_info->id) { ?>
                <!-- description can't be changed during editing -->
                <div class="form-group">
                    <div class="row">
                        <label for="description" class=" col-md-3"><?php echo app_lang('description'); ?></label>
                        <div class=" col-md-9">
                            <?php
                            echo form_textarea(array(
                                "id" => "description",
                                "name" => "description",
                                "class" => "form-control",
                                "placeholder" => app_lang('description'),
                                "data-rule-required" => true,
                                "data-msg-required" => app_lang("field_required"),
                                "data-rich-text-editor" => true
                            ));
                            ?>
                        </div>
                    </div>
                </div>
            <?php } ?>

            <!-- Assign to only visible to team members -->
            <?php if ($login_user->user_type == "staff") { ?>
                <div class="form-group">
                    <div class="row">
                        <label for="assigned_to" class=" col-md-3"><?php echo app_lang('assign_to'); ?></label>
                        <div class="col-md-9">
                            <?php
                            echo form_dropdown("assigned_to", $assigned_to_dropdown, $model_info->assigned_to, "class='select2'");
                            ?>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <div class="row">
                        <label for="ticket_labels" class=" col-md-3"><?php echo app_lang('labels'); ?></label>
                        <div class=" col-md-9">
                            <?php
                            echo form_input(array(
                                "id" => "ticket_labels",
                                "name" => "labels",
                                "value" => $model_info->labels,
                                "class" => "form-control",
                                "placeholder" => app_lang('labels')
                            ));
                            ?>
                        </div>
                    </div>
                </div>
            <?php } ?>

            <?php echo view("custom_fields/form/prepare_context_fields", array("custom_fields" => $custom_fields, "label_column" => "col-md-3", "field_column" => " col-md-9")); ?>

            <?php echo view("includes/dropzone_preview"); ?>
        </div>
    </div>

    <div class="modal-footer">

        <!-- file can't be uploaded during editing -->
        <?php
        if (!$model_info->id) {
            echo view("includes/upload_button");
        }
        ?>

        <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang('close'); ?></button>
        <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('save'); ?></button>
    </div>
</div>
<?php echo form_close(); ?>



<script type="text/javascript">
    $(document).ready(function() {
        var triageTaxonomy = <?php echo json_encode($triage_taxonomy); ?>;
        var isStaffUser = "<?php echo $login_user->user_type; ?>" === "staff";

        var editMode = "<?php echo $model_info->id; ?>";

        $("#ticket-form").appForm({
            onSubmit: function() {
                var isStaff = "<?php echo $login_user->user_type; ?>" === "staff";
                if (isStaff) {
                    if (!$("#triage_l1").val() || !$("#triage_l2").val() || !$("#triage_l3").val()) {
                        appAlert.error("Triage Level 1, 2 and 3 are mandatory.");
                        return false;
                    }

                    var isLifecycle = ($("#triage_l1").val() === "Workforce Lifecycle" && ($("#triage_l2").val() === "Onboarding" || $("#triage_l2").val() === "Offboarding"));
                    if (isLifecycle) {
                        if (!$("#workflow_effective_at").val() || !$("#workflow_manager").val() || !$("#workflow_department").val() || !$("#workflow_role_pack").val() || $("#workflow_asset_handover").val() === "") {
                            appAlert.error("Complete all onboarding/offboarding workflow fields.");
                            return false;
                        }
                    }
                }
                return true;
            },
            onSuccess: function(result) {
                appAlert.success(result.message, {
                    duration: 10000
                });
            }
        });
        setTimeout(function() {
            $("#title").focus();
        }, 200);
        $("#ticket-form .select2").select2();

        $("#ticket_labels").select2({
            multiple: true,
            data: <?php echo json_encode($label_suggestions); ?>
        });


        $('#project_id').select2({
            data: <?php echo json_encode($projects_suggestion); ?>
        });


        //load all client contacts of selected client

        $("#client_id").appDropdown({
            list_data: <?php echo $clients_dropdown; ?>,
            onChangeCallback: function(client_id, instance) {
                if (client_id) {
                    $('#requested_by_id').select2("destroy");
                    $("#requested_by_id").hide();
                    appLoader.show({
                        container: "#requested-by-dropdown-section",
                        zIndex: 1
                    });
                    appAjaxRequest({
                        url: "<?php echo get_uri("tickets/get_client_contact_suggestion") ?>" + "/" + client_id,
                        dataType: "json",
                        success: function(result) {
                            $("#requested_by_id").show().val("");
                            $('#requested_by_id').select2({
                                data: result
                            });
                            appLoader.hide();
                        }
                    });

                    $('#asset_id').select2("destroy");
                    $("#asset_id").hide();
                    appLoader.show({
                        container: "#asset-dropdown-section",
                        zIndex: 1
                    });
                    appAjaxRequest({
                        url: "<?php echo get_uri("tickets/get_client_asset_suggestion") ?>" + "/" + client_id,
                        dataType: "json",
                        success: function(result) {
                            $("#asset_id").show().val("");
                            $('#asset_id').select2({
                                data: result
                            });
                            appLoader.hide();
                        }
                    });

                    <?php if ($show_project_reference == "1") { ?>
                        $('#project_id').select2("destroy");
                        $("#project_id").hide();
                        appLoader.show({
                            container: "#porject-dropdown-section",
                            zIndex: 1
                        });
                        appAjaxRequest({
                            url: "<?php echo get_uri("tickets/get_project_suggestion") ?>" + "/" + client_id,
                            dataType: "json",
                            success: function(result) {
                                $("#project_id").show().val("");
                                $('#project_id').select2({
                                    data: result
                                });
                                appLoader.hide();
                            }
                        });
                    <?php } ?>
                }
            }
        });

        $('#requested_by_id').select2({
            data: <?php echo json_encode($requested_by_dropdown); ?>
        });

        if ("<?php echo $project_id; ?>") {
            $("#client_id").select2("readonly", true);
        }

        var calculatePriority = function() {
            var impact = ($("#impact").val() || "medium").toLowerCase();
            var urgency = ($("#urgency").val() || "medium").toLowerCase();
            var score = {low: 1, medium: 2, high: 3};
            var total = (score[impact] || 2) + (score[urgency] || 2);
            var priority = "medium";

            if (impact === "high" && urgency === "high") {
                priority = "urgent";
            } else if (total >= 5) {
                priority = "high";
            } else if (total <= 2) {
                priority = "low";
            }

            $("#priority").val(priority).trigger("change.select2");
        };

        $("#impact, #urgency").on("change", calculatePriority);
        calculatePriority();
        $("#priority").on("change", calculatePriority);

        var buildSelectOptions = function($select, options, selected) {
            $select.empty();
            $select.append($("<option>").val("").text("-"));
            $.each(options, function(index, item) {
                $select.append($("<option>").val(item).text(item));
            });
            if (selected) {
                $select.val(selected);
            }
            $select.trigger("change.select2");
        };

        var toggleWorkflowFields = function() {
            if (!isStaffUser) {
                $("#workforce-lifecycle-fields").addClass("hide");
                return;
            }
            var l1 = $("#triage_l1").val();
            var l2 = $("#triage_l2").val();
            var isLifecycle = (l1 === "Workforce Lifecycle" && (l2 === "Onboarding" || l2 === "Offboarding"));
            if (isLifecycle) {
                $("#workforce-lifecycle-fields").removeClass("hide");
            } else {
                $("#workforce-lifecycle-fields").addClass("hide");
            }
        };

        if ($("#triage_l1").is("select")) {
            var l1Options = Object.keys(triageTaxonomy || {});
            buildSelectOptions($("#triage_l1"), l1Options, "<?php echo addslashes($triage_l1_value); ?>");

            var populateL2 = function(selectedL2) {
                var l1 = $("#triage_l1").val();
                var l2Options = [];
                if (l1 && triageTaxonomy[l1]) {
                    l2Options = Object.keys(triageTaxonomy[l1]);
                }
                buildSelectOptions($("#triage_l2"), l2Options, selectedL2 || "");
            };

            var populateL3 = function(selectedL3) {
                var l1 = $("#triage_l1").val();
                var l2 = $("#triage_l2").val();
                var l3Options = [];
                if (l1 && l2 && triageTaxonomy[l1] && triageTaxonomy[l1][l2]) {
                    l3Options = triageTaxonomy[l1][l2];
                }
                buildSelectOptions($("#triage_l3"), l3Options, selectedL3 || "");
            };

            $("#triage_l1").on("change", function() {
                populateL2("");
                populateL3("");
                toggleWorkflowFields();
            });

            $("#triage_l2").on("change", function() {
                populateL3("");
                toggleWorkflowFields();
            });

            $("#triage_l3").on("change", toggleWorkflowFields);

            populateL2("<?php echo addslashes($triage_l2_value); ?>");
            populateL3("<?php echo addslashes($triage_l3_value); ?>");
            toggleWorkflowFields();
        } else {
            toggleWorkflowFields();
        }

    });
</script>
