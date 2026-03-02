<?php echo form_open(get_uri("client_mailbox_settings/save_template_override"), array("id" => "client-email-template-form", "class" => "general-form", "role" => "form")); ?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <input type="hidden" name="id" value="<?php echo $model_info->id; ?>" />

        <div class="form-group">
            <div class="row">
                <label class="col-md-3"><?php echo app_lang("client"); ?></label>
                <div class="col-md-9">
                    <?php echo form_dropdown("client_id", $clients_dropdown, array($model_info->client_id), "class='select2 validate-hidden' id='template_client_id' data-rule-required='true' data-msg-required='" . app_lang("field_required") . "'"); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Template</label>
                <div class="col-md-9">
                    <?php echo form_dropdown("template_name", $template_dropdown, array($model_info->template_name), "class='select2 validate-hidden' id='template_name' data-rule-required='true' data-msg-required='" . app_lang("field_required") . "'"); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3"><?php echo app_lang("language"); ?></label>
                <div class="col-md-9">
                    <?php echo form_dropdown("language", $language_dropdown, array($model_info->language), "class='select2' id='template_language'"); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3"><?php echo app_lang("subject"); ?></label>
                <div class="col-md-9">
                    <?php
                    echo form_textarea(array(
                        "id" => "email_subject",
                        "name" => "email_subject",
                        "value" => $model_info->email_subject,
                        "class" => "form-control",
                        "placeholder" => app_lang("subject")
                    ));
                    ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Message</label>
                <div class="col-md-9">
                    <?php
                    echo form_textarea(array(
                        "id" => "message",
                        "name" => "message",
                        "value" => $model_info->message,
                        "class" => "form-control",
                        "placeholder" => "HTML message override",
                        "data-rich-text-editor" => true
                    ));
                    ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label class="col-md-3">Signature</label>
                <div class="col-md-9">
                    <?php
                    echo form_textarea(array(
                        "id" => "signature",
                        "name" => "signature",
                        "value" => $model_info->signature,
                        "class" => "form-control",
                        "placeholder" => "Optional signature override",
                        "data-rich-text-editor" => true
                    ));
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang("close"); ?></button>
    <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang("save"); ?></button>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function() {
        $("#client-email-template-form .select2").select2();

        $("#client-email-template-form").appForm({
            onSuccess: function(result) {
                $("#client-email-template-table").appTable({
                    newData: result.data,
                    dataId: result.id
                });
            }
        });
    });
</script>

