<?php

namespace App\Controllers;

use App\Libraries\Cron_job;

class Cron extends App_Controller {

    private $cron_job;

    function __construct() {
        parent::__construct();
        $this->cron_job = new Cron_job();
    }

    function run_imap() {
        // Cron controller extends App_Controller; enforce admin access explicitly here.
        $login_user_id = $this->Users_model->login_user_id();
        $login_user = $this->Users_model->get_access_info($login_user_id);
        if (!$login_user_id || !$login_user || empty($login_user->is_admin)) {
            app_redirect("forbidden");
        }

        ini_set('max_execution_time', 120);

        if (!function_exists('imap_open')) {
            echo json_encode(array("success" => false, "message" => "PHP IMAP extension is not enabled on this server. Please enable it via your hosting control panel (cPanel → PHP Extensions → imap)."));
            return;
        }

        try {
            $this->cron_job->run_imap("manual", (int) $login_user_id);
            echo json_encode(array("success" => true, "message" => app_lang('imap_fetch_complete')));
        } catch (\Throwable $e) {
            log_message('error', 'IMAP run_imap failed: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            echo json_encode(array("success" => false, "message" => $e->getMessage()));
        }
    }

    function index() {
        ini_set('max_execution_time', 300); //execute maximum 300 seconds

        $last_cron_job_time = get_setting('last_cron_job_time');

        $minimum_cron_interval_seconds = get_setting('minimum_cron_interval_seconds');
        if (!$minimum_cron_interval_seconds) {
            $minimum_cron_interval_seconds = 300; //5 minutes
        }

        $current_time = strtotime(get_current_utc_time());

        if ($last_cron_job_time == "" || ($current_time > ($last_cron_job_time * 1 + $minimum_cron_interval_seconds))) {
            $this->cron_job->run();
            app_hooks()->do_action("app_hook_after_cron_run");
            $this->Settings_model->save_setting("last_cron_job_time", $current_time);
            echo "Cron job executed.";
        } else {
            $start = new \DateTime(date("Y-m-d H:i:s", $last_cron_job_time * 1 + $minimum_cron_interval_seconds));
            $end = new \DateTime();
            $diff = $end->diff($start);
            $format = "%i minutes, %s seconds.";

            if ($diff->i <= 0) {
                $format = "%s seconds.";
            }
            echo "Please try after " . $end->diff($start)->format($format);
        }
    }
}

/* End of file Cron.php */
/* Location: ./app/controllers/Cron.php */
