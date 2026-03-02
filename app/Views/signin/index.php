<!DOCTYPE html>
<html lang="en">
    <head>
        <?php echo view('includes/head'); ?>
        <style type="text/css">
            body.signin-page {
                background: radial-gradient(circle at top left, #f4f7fc 0%, #dfe8f4 45%, #d4deeb 100%);
            }

            body.signin-page .scrollable-page {
                min-height: 100vh;
            }

            body.signin-page .form-signin {
                max-width: 1020px;
                margin: 4% auto;
            }

            body.signin-page .signin-card {
                border: 1px solid #cfd9e5;
                border-radius: 14px;
                box-shadow: 0 20px 42px rgba(17, 36, 67, 0.14);
                overflow: hidden;
            }

            body.signin-page .signin-portal-layout {
                display: grid;
                grid-template-columns: 1.05fr 1.4fr;
                min-height: 560px;
            }

            body.signin-page .signin-brand-panel {
                background: linear-gradient(165deg, #0f2947 0%, #12365e 55%, #1d4f84 100%);
                color: #eef4fb;
                padding: 42px 34px;
                display: flex;
                flex-direction: column;
                justify-content: center;
            }

            body.signin-page .signin-brand-heading {
                font-size: 30px;
                font-weight: 700;
                line-height: 1.15;
                letter-spacing: 0.3px;
                margin-bottom: 8px;
            }

            body.signin-page .signin-brand-mark {
                display: flex;
                align-items: center;
                gap: 14px;
                margin-bottom: 8px;
            }

            body.signin-page .signin-brand-icon-wrap {
                width: 44px;
                height: 44px;
                border-radius: 10px;
                border: 1px solid rgba(255, 255, 255, 0.28);
                background: rgba(255, 255, 255, 0.1);
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            body.signin-page .signin-brand-icon {
                width: 20px;
                height: 20px;
                color: #d7e8ff;
            }

            body.signin-page .signin-brand-name {
                font-size: 20px;
                font-weight: 700;
                letter-spacing: 0.2px;
                color: #ffffff;
                line-height: 1.1;
                margin-bottom: 1px;
            }

            body.signin-page .signin-brand-subheading {
                margin: 0 0 28px;
                color: rgba(233, 243, 255, 0.9);
                font-size: 15px;
                line-height: 1.45;
            }

            body.signin-page .signin-brand-list {
                display: grid;
                gap: 12px;
                margin-bottom: 26px;
            }

            body.signin-page .signin-brand-item {
                border: 1px solid rgba(255, 255, 255, 0.22);
                border-radius: 10px;
                padding: 11px 13px;
                font-weight: 600;
                letter-spacing: 0.2px;
                display: flex;
                align-items: center;
                gap: 9px;
                background: rgba(255, 255, 255, 0.08);
            }

            body.signin-page .signin-brand-item .brand-dot {
                width: 9px;
                height: 9px;
                border-radius: 50%;
                background: #fff;
                box-shadow: 0 0 0 4px rgba(255, 255, 255, 0.12);
            }

            body.signin-page .signin-brand-item.brand-refined .brand-dot {
                background: #90c2ff;
            }

            body.signin-page .signin-brand-item.brand-nuaforge .brand-dot {
                background: #9af0d2;
            }

            body.signin-page .signin-brand-item.brand-novation .brand-dot {
                background: #f9d396;
            }

            body.signin-page .signin-brand-meta {
                margin-top: auto;
                color: rgba(226, 237, 251, 0.88);
                font-size: 13px;
                line-height: 1.45;
            }

            body.signin-page .signin-auth-panel {
                background: #fdfefe;
            }

            body.signin-page .signin-card-header {
                background: linear-gradient(180deg, #f8fbff 0%, #edf3fa 100%);
                border-bottom: 1px solid #d7e1ed;
                padding: 26px 26px 16px;
            }

            body.signin-page .signin-logo {
                max-height: 62px;
                object-fit: contain;
            }

            body.signin-page .signin-card-title {
                margin: 0;
                font-size: 30px;
                font-weight: 700;
                color: #112f55;
                letter-spacing: 0.4px;
            }

            body.signin-page .signin-subtitle {
                margin: 8px 0 0;
                color: #5b708b;
                font-size: 14px;
                letter-spacing: 0.2px;
            }

            body.signin-page .signin-card .card-body {
                padding: 30px 34px 32px;
            }

            body.signin-page .signin-card .form-control {
                border: 1px solid #ccd8e6;
                background-color: #ffffff;
                border-radius: 8px;
                color: #1f2f42;
                padding: 11px 12px;
                transition: border-color 0.2s ease, box-shadow 0.2s ease;
            }

            body.signin-page .signin-card .form-control:focus {
                border-color: #2a5e9f;
                box-shadow: 0 0 0 3px rgba(42, 94, 159, 0.15);
            }

            body.signin-page .signin-card .btn-primary {
                background: linear-gradient(180deg, #1f4d88 0%, #163e70 100%);
                border-color: #163e70;
                border-radius: 8px;
                font-weight: 600;
                letter-spacing: 0.3px;
                padding: 10px 14px;
                box-shadow: 0 8px 18px rgba(22, 62, 112, 0.24);
            }

            body.signin-page .signin-card .btn-primary:hover,
            body.signin-page .signin-card .btn-primary:focus {
                background: linear-gradient(180deg, #1a4478 0%, #12355e 100%);
                border-color: #12355e;
            }

            body.signin-page .signin-card a {
                color: #1d4f8c;
                font-weight: 500;
            }

            @media (max-width: 991px) {
                body.signin-page .form-signin {
                    width: 92%;
                    margin: 5% auto;
                }

                body.signin-page .signin-portal-layout {
                    grid-template-columns: 1fr;
                }

                body.signin-page .signin-brand-panel {
                    padding: 26px 22px;
                }

                body.signin-page .signin-brand-heading {
                    font-size: 24px;
                }

                body.signin-page .signin-brand-name {
                    font-size: 18px;
                }

                body.signin-page .signin-card .card-body {
                    padding: 24px 22px 24px;
                }
            }
        </style>
    </head>
    <body class="public-view signin-page">
        <?php
        if (get_setting("show_background_image_in_signin_page") === "yes") {
            $background_url = get_file_from_setting("signin_page_background");
            ?>
            <style type="text/css">
                html, body {
                    background-image: url('<?php echo $background_url; ?>');
                    background-size:cover;
                }
            </style>
        <?php } ?>

        <div class="scrollable-page">
            <div class="form-signin">
                <?php
                if (isset($form_type) && $form_type == "request_reset_password") {
                    echo view("signin/reset_password_form");
                } else if (isset($form_type) && $form_type == "new_password") {
                    echo view('signin/new_password_form');
                } else {
                    echo view("signin/signin_form");
                }
                ?>
            </div>
        </div>

        <script>
            $(document).ready(function () {
                initScrollbar('.scrollable-page', {
                    setHeight: $(window).height() - 50
                });
            });
        </script>

        <?php echo view("includes/footer"); ?>
    </body>
</html>
