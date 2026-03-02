<div class="card signin-card bg-white mb15">
    <div class="signin-portal-layout">
        <div class="signin-brand-panel">
            <div class="signin-brand-mark">
                <span class="signin-brand-icon-wrap"><i data-feather="shield" class="signin-brand-icon"></i></span>
                <div>
                    <div class="signin-brand-name">SupportOps</div>
                    <div class="signin-brand-heading">Client Portal</div>
                </div>
            </div>
            <p class="signin-brand-subheading">Unified access across your partner ecosystem</p>

            <div class="signin-brand-list">
                <div class="signin-brand-item brand-refined">
                    <span class="brand-dot"></span>
                    <span>Projects and Delivery</span>
                </div>
                <div class="signin-brand-item brand-nuaforge">
                    <span class="brand-dot"></span>
                    <span>Service Operations</span>
                </div>
                <div class="signin-brand-item brand-novation">
                    <span class="brand-dot"></span>
                    <span>Reporting and Insights</span>
                </div>
            </div>

            <div class="signin-brand-meta">Secure workspace for projects, files, and updates.</div>
        </div>

        <div class="signin-auth-panel">
            <div class="signin-card-header text-center">
                <?php if (get_setting("show_logo_in_signin_page") === "yes") { ?>
                    <img class="signin-logo p20 mw100p" src="<?php echo get_logo_url(); ?>" />
                <?php } else { ?>
                    <h2 class="signin-card-title"><?php echo app_lang('signin'); ?></h2>
                <?php } ?>
                <p class="signin-subtitle">Secure access to your workspace</p>
            </div>

            <div class="card-body p30 rounded-bottom">
                <?php echo form_open("signin/authenticate", array("id" => "signin-form", "class" => "general-form", "role" => "form")); ?>

                <?php
                $session = \Config\Services::session();
                $signin_validation_errors = $session->getFlashdata("signin_validation_errors");
                if ($signin_validation_errors && is_array($signin_validation_errors)) {
                    ?>
                    <div class="alert alert-danger" role="alert">
                        <?php foreach ($signin_validation_errors as $validation_error) { ?>
                            <i data-feather="alert-circle" class="icon-16"></i>
                            <?php echo $validation_error; ?>
                            <br />
                        <?php } ?>
                    </div>
                <?php } ?>
                <div class="form-group">
                    <?php
                    echo form_input(array(
                        "id" => "email",
                        "name" => "email",
                        "class" => "form-control p10",
                        "placeholder" => app_lang('email'),
                        "autofocus" => true,
                        "data-rule-required" => true,
                        "data-msg-required" => app_lang("field_required"),
                        "data-rule-email" => true,
                        "data-msg-email" => app_lang("enter_valid_email")
                    ));
                    ?>
                </div>
                <div class="form-group">
                    <?php
                    echo form_password(array(
                        "id" => "password",
                        "name" => "password",
                        "class" => "form-control p10",
                        "placeholder" => app_lang('password'),
                        "data-rule-required" => true,
                        "data-msg-required" => app_lang("field_required")
                    ));
                    ?>
                </div>
                <input type="hidden" name="redirect" value="<?php
                if (isset($redirect)) {
                    echo $redirect;
                }
                ?>" />


                <?php echo view("signin/re_captcha"); ?>

                <button class="w-100 btn btn-lg btn-primary" type="submit"><?php echo app_lang('signin'); ?></button>

                <?php echo form_close(); ?>
                <div class="mt5"><?php echo anchor("signin/request_reset_password", app_lang("forgot_password")); ?></div>

                <?php if (!get_setting("disable_client_signup")) { ?>
                    <div class="mt20"><?php echo app_lang("you_dont_have_an_account") ?> &nbsp; <?php echo anchor("signup", app_lang("signup")); ?></div>
                <?php } ?>

                <?php
                app_hooks()->do_action('app_hook_signin_extension');
                ?>
            </div>
        </div>
    </div>
</div>


<script type="text/javascript">
    $(document).ready(function () {
        $("#signin-form").appForm({ajaxSubmit: false, isModal: false});
    });
</script>    
