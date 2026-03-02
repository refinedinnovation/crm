<?php

namespace App\Libraries;

class Superops_sync {

    private $Settings_model;
    private $Superops_companies_model;
    private $Superops_assets_model;
    private $Superops_client_links_model;
    private $Superops_sync_logs_model;
    private $Clients_model;
    private $asset_details_query_cache = array();

    public function __construct() {
        $this->Settings_model = model("App\\Models\\Settings_model");
        $this->Superops_companies_model = class_exists("\\App\\Models\\Superops_companies_model") ? model("App\\Models\\Superops_companies_model") : null;
        $this->Superops_assets_model = class_exists("\\App\\Models\\Superops_assets_model") ? model("App\\Models\\Superops_assets_model") : null;
        $this->Superops_client_links_model = class_exists("\\App\\Models\\Superops_client_links_model") ? model("App\\Models\\Superops_client_links_model") : null;
        $this->Superops_sync_logs_model = class_exists("\\App\\Models\\Superops_sync_logs_model") ? model("App\\Models\\Superops_sync_logs_model") : null;
        $this->Clients_model = model("App\\Models\\Clients_model");
    }

    public function is_enabled() {
        return (int) get_setting("superops_enabled") === 1;
    }

    public function get_config($overrides = array()) {
        $config = array(
            "base_url" => rtrim((string) get_setting("superops_base_url"), "/"),
            "api_token" => decode_password(get_setting("superops_api_token"), "superops_api_token"),
            "subdomain" => trim((string) get_setting("superops_subdomain")),
            "companies_endpoint" => (string) get_setting("superops_companies_endpoint"),
            "assets_endpoint" => (string) get_setting("superops_assets_endpoint"),
            "companies_query" => (string) get_setting("superops_companies_query"),
            "assets_query" => (string) get_setting("superops_assets_query"),
            "graphql_endpoint" => (string) get_setting("superops_graphql_endpoint"),
            "auth_header" => (string) get_setting("superops_auth_header"),
            "auth_prefix" => (string) get_setting("superops_auth_prefix"),
            "timeout" => (int) get_setting("superops_timeout_seconds") ?: 30
        );

        if (is_array($overrides) && count($overrides)) {
            foreach ($overrides as $key => $value) {
                if (!array_key_exists($key, $config)) {
                    continue;
                }

                if ($key === "timeout") {
                    $config[$key] = (int) $value ?: 30;
                    continue;
                }

                if ($key === "api_token") {
                    if ($value !== null && $value !== "" && $value !== "******") {
                        $config[$key] = (string) $value;
                    }
                    continue;
                }

                if ($value !== null) {
                    $config[$key] = trim((string) $value);
                }
            }
        }

        return $config;
    }

    public function get_sync_options($overrides = array()) {
        $options = array(
            "mode" => "quick", // quick|deep
            "enrich_enabled" => (int) get_setting("superops_enrich_enabled") === 1 ? 1 : 0,
            "enrich_max_assets" => (int) get_setting("superops_enrich_max_assets") ?: 40,
            "enrich_budget_seconds" => (int) get_setting("superops_enrich_budget_seconds") ?: 18,
            "assets_page_size" => (int) get_setting("superops_assets_page_size") ?: 100,
            "assets_max_pages" => (int) get_setting("superops_assets_max_pages") ?: 30
        );

        $options["enrich_max_assets"] = max(1, min(500, (int) $options["enrich_max_assets"]));
        $options["enrich_budget_seconds"] = max(5, min(120, (int) $options["enrich_budget_seconds"]));
        $options["assets_page_size"] = max(10, min(200, (int) $options["assets_page_size"]));
        $options["assets_max_pages"] = max(1, min(200, (int) $options["assets_max_pages"]));

        if (is_array($overrides) && count($overrides)) {
            foreach ($overrides as $key => $value) {
                if (!array_key_exists($key, $options)) {
                    continue;
                }

                if ($key === "mode") {
                    $mode = strtolower(trim((string) $value));
                    if ($mode === "quick" || $mode === "deep") {
                        $options["mode"] = $mode;
                    }
                    continue;
                }

                if ($value === null || $value === "") {
                    continue;
                }

                $options[$key] = (int) $value;
            }
        }

        if ($options["mode"] === "deep") {
            $options["enrich_enabled"] = 1;
            $options["enrich_max_assets"] = max($options["enrich_max_assets"], 150);
            $options["enrich_budget_seconds"] = max($options["enrich_budget_seconds"], 45);
            $options["assets_max_pages"] = max($options["assets_max_pages"], 80);
        }

        return $options;
    }

    public function test_connection($overrides = array()) {
        $config = $this->get_config($overrides);
        $validation_error = $this->validate_config($config, true);
        if ($validation_error) {
            return array("success" => false, "message" => $validation_error);
        }

        $base_probe = $this->probe_endpoint($config["base_url"], $config);
        if (!$base_probe["success"]) {
            return array("success" => false, "message" => $base_probe["message"]);
        }

        if ((int) $base_probe["http_code"] === 404) {
            return array("success" => false, "message" => "SuperOps base URL returned 404. Check Base URL (EU should be https://euapi.superops.ai/msp).");
        }

        if ((int) $base_probe["http_code"] >= 500) {
            return array("success" => false, "message" => "SuperOps base URL returned server error (HTTP " . $base_probe["http_code"] . ").");
        }

        $assets_endpoint = trim((string) get_array_value($config, "assets_endpoint"));
        $graphql_mode = (trim((string) get_array_value($config, "assets_query")) !== "" || trim((string) get_array_value($config, "companies_query")) !== "");

        if ($graphql_mode) {
            return array("success" => true, "message" => "SuperOps connection successful. Host responded with HTTP " . $base_probe["http_code"] . ". REST assets endpoint check skipped (GraphQL mode enabled).");
        }

        if (!$assets_endpoint) {
            return array("success" => true, "message" => "SuperOps host is reachable (HTTP " . $base_probe["http_code"] . ").");
        }

        $assets_url = $this->build_url($config["base_url"], $assets_endpoint, array());
        $assets_probe = $this->probe_endpoint($assets_url, $config);
        if (!$assets_probe["success"]) {
            return array("success" => false, "message" => $assets_probe["message"]);
        }

        if ((int) $assets_probe["http_code"] === 404) {
            return array("success" => false, "message" => "Assets endpoint returned 404. Check Assets endpoint path (example: /api/v1/assets) and confirm your tenant supports this endpoint.");
        }

        if ((int) $assets_probe["http_code"] >= 400) {
            return array("success" => false, "message" => "Assets endpoint responded with HTTP " . $assets_probe["http_code"] . ". Connection works, but endpoint/auth config needs adjustment.");
        }

        return array("success" => true, "message" => "SuperOps connection successful. Host responded with HTTP " . $base_probe["http_code"] . ", assets endpoint responded with HTTP " . $assets_probe["http_code"] . ".");
    }

    public function test_graphql_query($query, $variables = array(), $overrides = array()) {
        $config = $this->get_config($overrides);
        $validation_error = $this->validate_config($config, true);
        if ($validation_error) {
            return array("success" => false, "message" => $validation_error);
        }

        $query = trim((string) $query);
        if (!$query) {
            return array("success" => false, "message" => "GraphQL query is required.");
        }

        if (!is_array($variables)) {
            $variables = array();
        }

        $result = $this->request_graphql($query, $variables, $config);
        if (!$result["success"]) {
            return array("success" => false, "message" => get_array_value($result, "message"));
        }

        $data = get_array_value($result, "data");
        $data_node = is_array($data) ? get_array_value($data, "data") : array();

        $preview = $data_node;
        if (is_array($data_node) && count($data_node) > 0) {
            $first_key = array_key_first($data_node);
            if ($first_key !== null) {
                $preview = array($first_key => get_array_value($data_node, $first_key));
            }
        }

        return array(
            "success" => true,
            "message" => "Query executed successfully.",
            "http_code" => (int) get_array_value($result, "http_code"),
            "preview" => json_encode($preview, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
    }

    public function sync($triggered_by = 0, $run_type = "manual", $options = array()) {
        $config = $this->get_config();
        $sync_options = $this->get_sync_options($options);
        $validation_error = $this->validate_config($config);
        if ($validation_error) {
            $this->save_log("error", $run_type, $triggered_by, 0, 0, 0, $validation_error);
            return array("success" => false, "message" => $validation_error);
        }

        $db = db_connect();
        if (!$db->tableExists($db->prefixTable("superops_companies")) || !$db->tableExists($db->prefixTable("superops_assets")) || !$db->tableExists($db->prefixTable("superops_client_links")) || !$db->tableExists($db->prefixTable("superops_sync_logs"))) {
            $message = "SuperOps tables are missing. Run the SQL migration first.";
            $this->save_log("error", $run_type, $triggered_by, 0, 0, 0, $message);
            return array("success" => false, "message" => $message);
        }

        $companies = array();
        $companies_saved = 0;
        $links_created = 0;
        $companies_response = $this->request_companies($config);
        if ($companies_response["success"]) {
            $companies = $this->extract_graphql_list($companies_response["data"], array("getClientList", "getCompanyList", "getClients", "getCompanies"), array("clients", "companies", "items", "results"));
            if (!count($companies)) {
                $companies = $this->normalize_collection($companies_response["data"]);
            }

            foreach ($companies as $company_raw) {
                $company = $this->normalize_company($company_raw);
                if (!$company["superops_company_id"]) {
                    continue;
                }

                $save_data = array(
                    "superops_company_id" => $company["superops_company_id"],
                    "company_name" => $company["company_name"],
                    "domain" => $company["domain"],
                    "website" => $company["website"],
                    "raw_json" => json_encode($company_raw),
                    "synced_at" => get_current_utc_time()
                );
                $this->save_company($save_data);
                $companies_saved++;

                $links_created += $this->auto_link_client($company);
            }
        } else {
            log_message("notice", "SuperOps companies sync skipped: " . $companies_response["message"]);
        }

        $assets_response = $this->request_all_assets($config, $sync_options);
        if (!$assets_response["success"]) {
            $this->save_log("error", $run_type, $triggered_by, $companies_saved, 0, $links_created, $assets_response["message"]);
            return array("success" => false, "message" => $assets_response["message"]);
        }

        $assets = get_array_value($assets_response, "assets");
        $assets_saved = 0;
        $enriched_assets = 0;
        $enrichment_budget_seconds = (int) get_array_value($sync_options, "enrich_budget_seconds");
        $enrichment_max_assets = (int) get_array_value($sync_options, "enrich_max_assets");
        $enrichment_enabled = (int) get_array_value($sync_options, "enrich_enabled") === 1;
        $enrichment_started_at = microtime(true);
        $enrichment_runtime_disabled = false;
        $enrichment_disable_reason = "";
        foreach ($assets as $asset_raw) {
            $asset = $this->normalize_asset($asset_raw);
            if (!$asset["superops_asset_id"]) {
                continue;
            }

            $enriched_raw = $asset_raw;
            $time_spent = microtime(true) - $enrichment_started_at;
            $can_enrich = $enrichment_enabled && !$enrichment_runtime_disabled && $enriched_assets < $enrichment_max_assets && $time_spent < $enrichment_budget_seconds;
            if ($can_enrich) {
                $asset_was_enriched = false;

                $asset_detail_response = $this->request_asset_graphql_detail($config, $asset["superops_asset_id"]);
                if ($asset_detail_response["success"] && is_array(get_array_value($asset_detail_response, "data"))) {
                    $enriched_raw["superops_asset_detail"] = get_array_value($asset_detail_response, "data");
                    $enriched_assets++;
                    $asset_was_enriched = true;
                } else {
                    $enriched_raw["superops_enrichment_asset_error"] = (string) get_array_value($asset_detail_response, "message");
                }

                $summary_response = $this->request_asset_summary($config, $asset["superops_asset_id"]);
                if ($summary_response["success"] && is_array(get_array_value($summary_response, "data"))) {
                    $summary_data = get_array_value($summary_response, "data");
                    $enriched_raw["superops_summary"] = $summary_data;

                    $last_user_name = (string) $this->first_non_empty($summary_data, array("lastUserLog.name", "lastUserLog.displayName", "lastUserLog.userName"));
                    $last_user_time = (string) $this->first_non_empty($summary_data, array("lastUserLog.lastLoginTime", "lastUserLog.loginTime"));

                    if ($last_user_name) {
                        $enriched_raw["lastLoggedInBy"] = $last_user_name;
                    }
                    if ($last_user_time) {
                        $enriched_raw["lastLoginTime"] = $last_user_time;
                    }
                    $enriched_assets++;
                    $asset_was_enriched = true;
                } else {
                    $users_response = $this->request_asset_users($config, $asset["superops_asset_id"]);
                    if ($users_response["success"] && is_array(get_array_value($users_response, "data")) && count(get_array_value($users_response, "data"))) {
                        $user_list = get_array_value($users_response, "data");
                        $enriched_raw["superops_users"] = $user_list;
                        $first_user = get_array_value($user_list, 0);
                        if (is_array($first_user)) {
                            $last_user_name = (string) $this->first_non_empty($first_user, array("name", "displayName", "userName"));
                            $last_user_time = (string) $this->first_non_empty($first_user, array("lastLoginTime", "loginTime"));
                            if ($last_user_name) {
                                $enriched_raw["lastLoggedInBy"] = $last_user_name;
                            }
                            if ($last_user_time) {
                                $enriched_raw["lastLoginTime"] = $last_user_time;
                            }
                        }
                        $enriched_assets++;
                        $asset_was_enriched = true;
                    } else {
                        $enriched_raw["superops_enrichment_summary_error"] = (string) get_array_value($summary_response, "message");
                    }
                }

                $detail_response = $this->request_asset_detail_rest($config, $asset["superops_asset_id"]);
                if ($detail_response["success"] && is_array(get_array_value($detail_response, "data"))) {
                    $enriched_raw["superops_asset_detail"] = get_array_value($detail_response, "data");
                    $enriched_assets++;
                    $asset_was_enriched = true;
                } else {
                    $enriched_raw["superops_enrichment_detail_error"] = (string) get_array_value($detail_response, "message");
                }

                // If tenant rejects all enrichment paths, stop runtime enrichment for remaining assets.
                if (!$asset_was_enriched) {
                    $enrichment_runtime_disabled = true;
                    $enrichment_disable_reason = (string) $this->first_non_empty($enriched_raw, array(
                        "superops_enrichment_asset_error",
                        "superops_enrichment_summary_error",
                        "superops_enrichment_detail_error"
                    ));
                }
            }

            $linked_client_id = 0;
            if ($asset["superops_company_id"]) {
                $link = $this->get_link_by_superops_company($asset["superops_company_id"]);
                if ($link && $link->id) {
                    $linked_client_id = (int) $link->client_id;
                }
            }

            $save_data = array(
                "superops_asset_id" => $asset["superops_asset_id"],
                "superops_company_id" => $asset["superops_company_id"],
                "client_id" => $linked_client_id,
                "source_type" => "superops",
                "asset_name" => $asset["asset_name"],
                "asset_type" => $asset["asset_type"],
                "serial_number" => $asset["serial_number"],
                "status" => $asset["status"],
                "last_seen_at" => $asset["last_seen_at"],
                "portal_url" => $asset["portal_url"],
                "raw_json" => json_encode($enriched_raw),
                "synced_at" => get_current_utc_time()
            );
            $this->save_asset($save_data);
            $assets_saved++;
        }

        if ($enrichment_runtime_disabled && $enrichment_disable_reason) {
            log_message("notice", "SuperOps enrichment disabled for this sync run after repeated failures: " . $enrichment_disable_reason);
        }

        $summary = "Sync complete. Companies: {$companies_saved}, Assets: {$assets_saved}, New links: {$links_created}, Enriched: {$enriched_assets}. Mode: " . get_array_value($sync_options, "mode") . ".";
        $this->save_log("success", $run_type, $triggered_by, $companies_saved, $assets_saved, $links_created, $summary);

        return array(
            "success" => true,
            "message" => $summary,
            "companies" => $companies_saved,
            "assets" => $assets_saved,
            "links" => $links_created,
            "enriched" => $enriched_assets,
            "mode" => get_array_value($sync_options, "mode")
        );
    }

    public function enrich_asset_record($local_asset_id = 0, $superops_asset_id = "") {
        $db = db_connect();
        $assets_table = $db->prefixTable("superops_assets");
        if (!$db->tableExists($assets_table)) {
            return array("success" => false, "message" => "SuperOps assets table missing.");
        }

        $asset_row = null;
        if ($local_asset_id) {
            $asset_row = $db->query("SELECT * FROM $assets_table WHERE id=? AND deleted=0 LIMIT 1", array((int) $local_asset_id))->getRow();
        } else if ($superops_asset_id) {
            $asset_row = $db->query("SELECT * FROM $assets_table WHERE superops_asset_id=? AND deleted=0 LIMIT 1", array((string) $superops_asset_id))->getRow();
        }

        if (!$asset_row) {
            return array("success" => false, "message" => "Asset not found.");
        }

        $config = $this->get_config();
        $validation_error = $this->validate_config($config, true);
        if ($validation_error) {
            return array("success" => false, "message" => $validation_error);
        }

        $superops_asset_id = trim((string) $asset_row->superops_asset_id);
        if (!$superops_asset_id) {
            return array("success" => false, "message" => "Missing SuperOps asset id.");
        }

        $raw = json_decode((string) $asset_row->raw_json, true);
        if (!is_array($raw)) {
            $raw = array();
        }

        $changes = 0;
        $asset_detail_response = $this->request_asset_graphql_detail($config, $superops_asset_id);
        if ($asset_detail_response["success"] && is_array(get_array_value($asset_detail_response, "data"))) {
            $raw["superops_asset_detail"] = get_array_value($asset_detail_response, "data");
            $changes++;
        } else {
            $raw["superops_enrichment_asset_error"] = (string) get_array_value($asset_detail_response, "message");
        }

        $summary_response = $this->request_asset_summary($config, $superops_asset_id);
        if ($summary_response["success"] && is_array(get_array_value($summary_response, "data"))) {
            $raw["superops_summary"] = get_array_value($summary_response, "data");
            $changes++;
        } else {
            $raw["superops_enrichment_summary_error"] = (string) get_array_value($summary_response, "message");
        }

        $users_response = $this->request_asset_users($config, $superops_asset_id);
        if ($users_response["success"] && is_array(get_array_value($users_response, "data")) && count(get_array_value($users_response, "data"))) {
            $raw["superops_users"] = array_values(get_array_value($users_response, "data"));

            $first_user = get_array_value($raw["superops_users"], 0);
            if (is_array($first_user)) {
                $last_user_name = (string) $this->first_non_empty($first_user, array("name", "displayName", "userName"));
                $last_user_time = (string) $this->first_non_empty($first_user, array("lastLoginTime", "loginTime"));
                if ($last_user_name) {
                    $raw["lastLoggedInBy"] = $last_user_name;
                }
                if ($last_user_time) {
                    $raw["lastLoginTime"] = $last_user_time;
                }
            }
            $changes++;
        } else {
            $raw["superops_enrichment_users_error"] = (string) get_array_value($users_response, "message");
        }

        $detail_response = $this->request_asset_detail_rest($config, $superops_asset_id);
        if ($detail_response["success"] && is_array(get_array_value($detail_response, "data"))) {
            $raw["superops_asset_detail"] = get_array_value($detail_response, "data");
            $changes++;
        } else {
            $raw["superops_enrichment_detail_error"] = (string) get_array_value($detail_response, "message");
        }

        $normalized = $this->normalize_asset($raw);
        $save_data = array(
            "superops_asset_id" => $asset_row->superops_asset_id,
            "superops_company_id" => $normalized["superops_company_id"] ? $normalized["superops_company_id"] : $asset_row->superops_company_id,
            "client_id" => $asset_row->client_id,
            "source_type" => $asset_row->source_type ? $asset_row->source_type : "superops",
            "asset_name" => $normalized["asset_name"] ? $normalized["asset_name"] : $asset_row->asset_name,
            "asset_type" => $normalized["asset_type"] ? $normalized["asset_type"] : $asset_row->asset_type,
            "serial_number" => $normalized["serial_number"] ? $normalized["serial_number"] : $asset_row->serial_number,
            "status" => $normalized["status"] ? $normalized["status"] : $asset_row->status,
            "last_seen_at" => $normalized["last_seen_at"] ? $normalized["last_seen_at"] : $asset_row->last_seen_at,
            "portal_url" => $normalized["portal_url"] ? $normalized["portal_url"] : $asset_row->portal_url,
            "raw_json" => json_encode($raw),
            "synced_at" => get_current_utc_time()
        );
        $this->save_asset($save_data);

        if (!$changes) {
            return array("success" => false, "message" => "No additional asset details were returned by SuperOps.");
        }

        return array("success" => true, "message" => "Asset details refreshed from SuperOps.");
    }

    private function request_all_assets($config, $sync_options = array()) {
        $page_size = (int) get_array_value($sync_options, "assets_page_size");
        if ($page_size < 1) {
            $page_size = 100;
        }

        $max_pages = (int) get_array_value($sync_options, "assets_max_pages");
        if ($max_pages < 1) {
            $max_pages = 30;
        }

        $response = $this->request_assets($config, 1, $page_size);
        if (!$response["success"]) {
            return $response;
        }

        $assets = $this->extract_graphql_list(get_array_value($response, "data"), array("getAssetList", "getAssets"), array("assets", "items", "results"));
        if (!count($assets)) {
            $assets = $this->normalize_collection(get_array_value($response, "data"));
        }

        $all_assets = array();
        $all_assets = $this->merge_assets_unique($all_assets, $assets);

        $graphql_mode = (trim((string) get_array_value($config, "companies_query")) !== "" || trim((string) get_array_value($config, "assets_query")) !== "");
        if (!$graphql_mode) {
            return array("success" => true, "assets" => $all_assets);
        }

        $list_info = $this->extract_graphql_list_info(get_array_value($response, "data"), array("getAssetList", "getAssets"), array("listInfo", "pageInfo", "pagination"));
        if (!is_array($list_info) || !count($list_info)) {
            return array("success" => true, "assets" => $all_assets);
        }

        $has_more = (bool) get_array_value($list_info, "hasMore");
        $total_count = (int) get_array_value($list_info, "totalCount");
        $page = (int) get_array_value($list_info, "page");
        $page_size = (int) get_array_value($list_info, "pageSize");
        if ($page < 1) {
            $page = 1;
        }
        if ($page_size < 1) {
            $page_size = 100;
        }

        $count = 0;
        while ($count < $max_pages) {
            $needs_more_by_total = $total_count > 0 && count($all_assets) < $total_count;
            $needs_more_by_page = count($all_assets) > 0 && (count($all_assets) % $page_size === 0);
            if (!$has_more && !$needs_more_by_total && !$needs_more_by_page) {
                break;
            }

            $count++;
            $page++;

            $next = $this->request_assets_graphql_page($config, $page, $page_size);
            if (!$next["success"]) {
                return array("success" => false, "message" => $next["message"]);
            }

            $batch = $this->extract_graphql_list(get_array_value($next, "data"), array("getAssetList", "getAssets"), array("assets", "items", "results"));
            if (!count($batch)) {
                $batch = $this->normalize_collection(get_array_value($next, "data"));
            }
            if (!count($batch)) {
                break;
            }

            $before_count = count($all_assets);
            $all_assets = $this->merge_assets_unique($all_assets, $batch);
            $after_count = count($all_assets);
            if ($after_count === $before_count) {
                break; // no new assets; avoid looping on repeated page payloads
            }

            $next_list_info = $this->extract_graphql_list_info(get_array_value($next, "data"), array("getAssetList", "getAssets"), array("listInfo", "pageInfo", "pagination"));
            if (!is_array($next_list_info) || !count($next_list_info)) {
                $has_more = count($batch) >= $page_size;
                break;
            }

            $has_more = (bool) get_array_value($next_list_info, "hasMore");
            $next_total_count = (int) get_array_value($next_list_info, "totalCount");
            if ($next_total_count > 0) {
                $total_count = $next_total_count;
            }
            $page_size_new = (int) get_array_value($next_list_info, "pageSize");
            if ($page_size_new > 0) {
                $page_size = $page_size_new;
            }
        }

        return array("success" => true, "assets" => $all_assets);
    }

    public function remap_assets_for_client($client_id = 0, $superops_company_id = "") {
        if (!$client_id) {
            return;
        }

        $db = db_connect();
        $assets_table = $db->prefixTable("superops_assets");

        if ($superops_company_id) {
            $db->query("UPDATE $assets_table SET client_id=? WHERE superops_company_id=? AND deleted=0", array($client_id, $superops_company_id));
        } else {
            $db->query("UPDATE $assets_table SET client_id=0 WHERE client_id=? AND deleted=0", array($client_id));
        }
    }

    private function save_log($status, $run_type, $triggered_by, $company_count, $asset_count, $link_count, $message) {
        $log_data = array(
            "status" => $status,
            "run_type" => $run_type,
            "triggered_by" => (int) $triggered_by,
            "company_count" => (int) $company_count,
            "asset_count" => (int) $asset_count,
            "link_count" => (int) $link_count,
            "message" => (string) $message,
            "executed_at" => get_current_utc_time()
        );

        if ($this->Superops_sync_logs_model) {
            $this->Superops_sync_logs_model->ci_save($log_data);
            return;
        }

        $db = db_connect();
        $logs_table = $db->prefixTable("superops_sync_logs");
        if ($db->tableExists($logs_table)) {
            $db->table($logs_table)->insert($log_data);
        }
    }

    private function validate_config($config, $for_test_only = false) {
        if (!$this->is_enabled()) {
            return "SuperOps integration is disabled.";
        }
        if (!$config["base_url"]) {
            return "SuperOps base URL is required.";
        }
        if (!$config["api_token"]) {
            return "SuperOps API token is required.";
        }
        if (!$config["subdomain"]) {
            return "SuperOps subdomain is required (example: sodesk).";
        }

        if ($for_test_only) {
            return "";
        }

        if (!$config["companies_query"] && !$config["companies_endpoint"]) {
            return "SuperOps companies query or endpoint is required.";
        }
        if (!$config["assets_query"] && !$config["assets_endpoint"]) {
            return "SuperOps assets query or endpoint is required.";
        }
        return "";
    }

    private function probe_endpoint($url, $config = array()) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");
        curl_setopt($ch, CURLOPT_TIMEOUT, (int) get_array_value($config, "timeout") ?: 30);

        $headers = array(
            "Accept: application/json",
            $this->build_auth_header($config)
        );
        if (get_array_value($config, "subdomain")) {
            $headers[] = "CustomerSubDomain: " . get_array_value($config, "subdomain");
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $body = curl_exec($ch);
        $error = curl_error($ch);
        $http_code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($error || !$http_code) {
            return array(
                "success" => false,
                "http_code" => $http_code,
                "message" => "Unable to reach SuperOps API host. " . ($error ? $error : "No HTTP response.")
            );
        }

        if ($http_code === 401 || $http_code === 403) {
            return array(
                "success" => false,
                "http_code" => $http_code,
                "message" => "SuperOps authentication failed (HTTP {$http_code}). Check API token, auth header, auth prefix, and CustomerSubDomain."
            );
        }

        if ($http_code >= 500) {
            return array(
                "success" => false,
                "http_code" => $http_code,
                "message" => "SuperOps API returned server error (HTTP {$http_code})."
            );
        }

        return array(
            "success" => true,
            "http_code" => $http_code,
            "body_preview" => $body ? substr(trim(strip_tags((string) $body)), 0, 300) : ""
        );
    }

    private function request_companies($config) {
        $graphql_mode = (trim((string) get_array_value($config, "companies_query")) !== "" || trim((string) get_array_value($config, "assets_query")) !== "");
        $last_error = "";

        if ($config["companies_query"]) {
            $result = $this->request_graphql($config["companies_query"], array(), $config);
            if ($result["success"]) {
                return $result;
            }
            $last_error = $result["message"];
            log_message("notice", "SuperOps custom companies query failed, trying fallback: " . $result["message"]);
        }

        $fallback_queries = array(
            array(
                "query" => "query GetClients(\$input: ListInfoInput!) { getClientList(input: \$input) { clients { accountId name emailDomains } } }",
                "vars" => array("input" => array("page" => 1, "pageSize" => 200))
            ),
            array(
                "query" => "query GetClients { getClientList(input: { page: 1, pageSize: 200 }) { clients { accountId name emailDomains } } }",
                "vars" => array()
            )
        );

        foreach ($fallback_queries as $fallback) {
            $result = $this->request_graphql($fallback["query"], $fallback["vars"], $config);
            if ($result["success"]) {
                return $result;
            }
            $last_error = $result["message"];
            log_message("notice", "SuperOps fallback companies query failed: " . $result["message"]);
        }

        if (!$graphql_mode && $config["companies_endpoint"]) {
            return $this->request("GET", $config["companies_endpoint"], array(), $config);
        }

        return array("success" => false, "message" => $last_error ? $last_error : "SuperOps companies sync failed. Custom query and fallback GraphQL queries were rejected.");
    }

    private function request_assets($config, $page = 1, $page_size = 100) {
        $page = max(1, (int) $page);
        $page_size = max(1, min(200, (int) $page_size));
        $graphql_mode = (trim((string) get_array_value($config, "companies_query")) !== "" || trim((string) get_array_value($config, "assets_query")) !== "");
        $last_error = "";

        // Proven primary query path (same core query shape as working app).
        $proven_query = "query GetAssetList(\$input: ListInfoInput!) { getAssetList(input: \$input) { assets { assetId name hostName status platform patchStatus lastCommunicatedTime lastReportedTime client site } listInfo { page pageSize hasMore totalCount } } }";
        $proven_result = $this->request_graphql($proven_query, array("input" => array("page" => $page, "pageSize" => $page_size)), $config);
        if ($proven_result["success"]) {
            if ($this->payload_has_rich_asset_fields(get_array_value($proven_result, "data"))) {
                return $proven_result;
            }

            $dynamic_result = $this->request_assets_with_discovered_fields($config, $page, $page_size);
            if ($dynamic_result["success"]) {
                return $dynamic_result;
            }

            // Keep minimal payload as fallback.
            return $proven_result;
        }
        $last_error = get_array_value($proven_result, "message");

        if ($config["assets_query"]) {
            $result = $this->request_graphql($config["assets_query"], array(), $config);
            if ($result["success"]) {
                // If custom query is too thin, attempt richer fallback queries automatically.
                if ($this->payload_has_rich_asset_fields(get_array_value($result, "data"))) {
                    return $result;
                }
                log_message("notice", "SuperOps custom assets query succeeded but returned minimal fields; attempting richer fallback query tiers.");

                $dynamic_result = $this->request_assets_with_discovered_fields($config, $page, $page_size);
                if ($dynamic_result["success"]) {
                    return $dynamic_result;
                }
            }
            $last_error = $result["message"];
            log_message("notice", "SuperOps custom assets query failed, trying fallback: " . $result["message"]);
        }

        $fallback_queries = $this->get_assets_graphql_query_tiers($page, $page_size);

        foreach ($fallback_queries as $fallback) {
            $result = $this->request_graphql($fallback["query"], $fallback["vars"], $config);
            if ($result["success"]) {
                return $result;
            }
            $last_error = $result["message"];
            log_message("notice", "SuperOps fallback assets query failed: " . $result["message"]);
        }

        if (!$graphql_mode && $config["assets_endpoint"]) {
            return $this->request("GET", $config["assets_endpoint"], array(), $config);
        }

        return array("success" => false, "message" => $last_error ? $last_error : "SuperOps assets sync failed. Custom query and fallback GraphQL queries were rejected.");
    }

    private function payload_has_rich_asset_fields($payload) {
        $rows = $this->extract_graphql_list($payload, array("getAssetList", "getAssets"), array("assets", "items", "results"));
        if (!is_array($rows) || !count($rows)) {
            return false;
        }

        $sample = get_array_value($rows, 0);
        if (!is_array($sample)) {
            return false;
        }

        $rich_keys = array(
            "serialNumber", "serial", "manufacturer", "model", "osVersion", "domain", "publicIp", "gateway",
            "assetType", "type", "bitLockerStatus", "registeredTime", "assetAge"
        );

        foreach ($rich_keys as $key) {
            if (array_key_exists($key, $sample) && $sample[$key] !== "" && $sample[$key] !== null) {
                return true;
            }
        }

        return false;
    }

    private function request_assets_with_discovered_fields($config, $page = 1, $page_size = 100) {
        $fields = $this->discover_supported_asset_list_fields($config);
        if (!is_array($fields) || !count($fields)) {
            return array("success" => false, "message" => "No supported fields discovered for dynamic asset query.");
        }

        $selection = implode(" ", $fields);
        $query = "query GetAssetList(\$input: ListInfoInput!) { getAssetList(input: \$input) { assets { {$selection} } listInfo { page pageSize hasMore totalCount } } }";
        return $this->request_graphql($query, array("input" => array("page" => $page, "pageSize" => $page_size)), $config);
    }

    private function discover_supported_asset_list_fields($config) {
        $required = array("assetId", "name", "hostName", "status", "platform", "patchStatus", "lastCommunicatedTime", "lastReportedTime");
        $candidates = array(
            "serialNumber", "manufacturer", "model", "type", "assetType", "osVersion", "domain", "publicIp", "gateway",
            "systemUptime", "bitLockerStatus", "lastLoggedInBy", "requesterName", "assetAge", "registeredTime"
        );

        $supported = $required;

        foreach ($candidates as $field) {
            $q = "query GetAssetList(\$input: ListInfoInput!) { getAssetList(input: \$input) { assets { {$field} } } }";
            $res = $this->request_graphql($q, array("input" => array("page" => 1, "pageSize" => 1)), $config);
            if ($res["success"]) {
                $supported[] = $field;
            }
        }

        // client can be object or leaf based on tenant schema
        $client_object_q = "query GetAssetList(\$input: ListInfoInput!) { getAssetList(input: \$input) { assets { client { accountId name } } } }";
        $client_leaf_q = "query GetAssetList(\$input: ListInfoInput!) { getAssetList(input: \$input) { assets { client } } }";
        $site_object_q = "query GetAssetList(\$input: ListInfoInput!) { getAssetList(input: \$input) { assets { site { id name } } } }";
        $site_leaf_q = "query GetAssetList(\$input: ListInfoInput!) { getAssetList(input: \$input) { assets { site } } }";

        if ($this->request_graphql($client_object_q, array("input" => array("page" => 1, "pageSize" => 1)), $config)["success"]) {
            $supported[] = "client { accountId name }";
        } else if ($this->request_graphql($client_leaf_q, array("input" => array("page" => 1, "pageSize" => 1)), $config)["success"]) {
            $supported[] = "client";
        }

        if ($this->request_graphql($site_object_q, array("input" => array("page" => 1, "pageSize" => 1)), $config)["success"]) {
            $supported[] = "site { id name }";
        } else if ($this->request_graphql($site_leaf_q, array("input" => array("page" => 1, "pageSize" => 1)), $config)["success"]) {
            $supported[] = "site";
        }

        return array_values(array_unique($supported));
    }

    private function request_assets_graphql_page($config, $page = 1, $page_size = 100) {
        $page = max(1, (int) $page);
        $page_size = max(1, min(200, (int) $page_size));

        $queries = $this->get_assets_graphql_query_tiers($page, $page_size);

        $last_error = "";
        foreach ($queries as $item) {
            $response = $this->request_graphql($item["query"], $item["vars"], $config);
            if ($response["success"]) {
                return $response;
            }
            $last_error = $response["message"];
        }

        return array("success" => false, "message" => $last_error ? $last_error : "Unable to fetch paged assets from SuperOps.");
    }

    private function request_asset_summary($config, $asset_id) {
        $asset_id = trim((string) $asset_id);
        if (!$asset_id) {
            return array("success" => false, "message" => "Missing asset id.");
        }

        // First try full summary (best case).
        $full_queries = array(
            array(
                "query" => "query GetAssetSummary(\$input: AssetIdentifierInput!) { getAssetSummary(input: \$input) { cpu { cpuName physicalCore logicalCore architecture } memory { totalMemory usedMemory availableMemory memoryUsage } disk { disks { size freeSize driveUsage } } assetInterface { name mac ipv4Address ipv6Address mtu } lastUserLog { name lastLoginTime } } }",
                "vars" => array("input" => array("assetId" => $asset_id))
            ),
            array(
                "query" => "query GetAssetSummary(\$assetId: String!) { getAssetSummary(input: { assetId: \$assetId }) { cpu { cpuName physicalCore logicalCore architecture } memory { totalMemory usedMemory availableMemory memoryUsage } disk { disks { size freeSize driveUsage } } assetInterface { name mac ipv4Address ipv6Address mtu } lastUserLog { name lastLoginTime } } }",
                "vars" => array("assetId" => $asset_id)
            ),
            array(
                "query" => "query { getAssetSummary(input: { assetId: \"" . addslashes($asset_id) . "\" }) { cpu { cpuName physicalCore logicalCore architecture } memory { totalMemory usedMemory availableMemory memoryUsage } disk { disks { size freeSize driveUsage } } assetInterface { name mac ipv4Address ipv6Address mtu } lastUserLog { name lastLoginTime } } }",
                "vars" => array()
            ),
            array(
                "query" => "query GetAssetSummaryLite(\$input: AssetIdentifierInput!) { getAssetSummary(input: \$input) { lastUserLog { name lastLoginTime } } }",
                "vars" => array("input" => array("assetId" => $asset_id))
            )
        );

        $last_error = "";
        foreach ($full_queries as $item) {
            $response = $this->request_graphql($item["query"], $item["vars"], $config);
            if (!$response["success"]) {
                $last_error = $response["message"];
                continue;
            }

            $data = get_array_value($response, "data");
            $summary = get_array_value($data, "getAssetSummary");
            if (is_array($summary) && count($summary)) {
                return array("success" => true, "data" => $summary);
            }

        }

        // If full summary fails on this tenant/asset, query each block separately and merge.
        $partial_summary = array();
        $partial_errors = array();
        $partial_queries = array(
            "cpu" => array(
                array(
                    "query" => "query(\$input: AssetIdentifierInput!) { getAssetSummary(input: \$input) { cpu { cpuName physicalCore logicalCore architecture } } }",
                    "vars" => array("input" => array("assetId" => $asset_id))
                ),
                array(
                    "query" => "query { getAssetSummary(input: { assetId: \"" . addslashes($asset_id) . "\" }) { cpu { cpuName physicalCore logicalCore architecture } } }",
                    "vars" => array()
                )
            ),
            "memory" => array(
                array(
                    "query" => "query(\$input: AssetIdentifierInput!) { getAssetSummary(input: \$input) { memory { totalMemory usedMemory availableMemory memoryUsage } } }",
                    "vars" => array("input" => array("assetId" => $asset_id))
                ),
                array(
                    "query" => "query { getAssetSummary(input: { assetId: \"" . addslashes($asset_id) . "\" }) { memory { totalMemory usedMemory availableMemory memoryUsage } } }",
                    "vars" => array()
                )
            ),
            "disk" => array(
                array(
                    "query" => "query(\$input: AssetIdentifierInput!) { getAssetSummary(input: \$input) { disk { disks { size freeSize driveUsage } } } }",
                    "vars" => array("input" => array("assetId" => $asset_id))
                ),
                array(
                    "query" => "query { getAssetSummary(input: { assetId: \"" . addslashes($asset_id) . "\" }) { disk { disks { size freeSize driveUsage } } } }",
                    "vars" => array()
                )
            ),
            "assetInterface" => array(
                array(
                    "query" => "query(\$input: AssetIdentifierInput!) { getAssetSummary(input: \$input) { assetInterface { name mac ipv4Address ipv6Address mtu } } }",
                    "vars" => array("input" => array("assetId" => $asset_id))
                ),
                array(
                    "query" => "query { getAssetSummary(input: { assetId: \"" . addslashes($asset_id) . "\" }) { assetInterface { name mac ipv4Address ipv6Address mtu } } }",
                    "vars" => array()
                )
            ),
            "lastUserLog" => array(
                array(
                    "query" => "query(\$input: AssetIdentifierInput!) { getAssetSummary(input: \$input) { lastUserLog { name lastLoginTime } } }",
                    "vars" => array("input" => array("assetId" => $asset_id))
                ),
                array(
                    "query" => "query { getAssetSummary(input: { assetId: \"" . addslashes($asset_id) . "\" }) { lastUserLog { name lastLoginTime } } }",
                    "vars" => array()
                )
            )
        );

        foreach ($partial_queries as $section => $section_queries) {
            $section_ok = false;
            foreach ($section_queries as $item) {
                $response = $this->request_graphql($item["query"], $item["vars"], $config);
                if (!$response["success"]) {
                    $partial_errors[] = $section . ": " . $response["message"];
                    continue;
                }

                $data = get_array_value($response, "data");
                $summary = get_array_value($data, "getAssetSummary");
                if (is_array($summary) && array_key_exists($section, $summary) && get_array_value($summary, $section) !== null && get_array_value($summary, $section) !== "") {
                    $partial_summary[$section] = get_array_value($summary, $section);
                    $section_ok = true;
                    break;
                }
            }

            if (!$section_ok) {
                continue;
            }
        }

        if (count($partial_summary)) {
            return array("success" => true, "data" => $partial_summary);
        }

        $error_message = $last_error ? $last_error : "Asset summary query failed.";
        if (count($partial_errors)) {
            $error_message .= " Partial probes failed: " . implode(" | ", array_slice($partial_errors, 0, 6));
        }

        return array("success" => false, "message" => $error_message);
    }

    private function request_asset_users($config, $asset_id) {
        $asset_id = trim((string) $asset_id);
        if (!$asset_id) {
            return array("success" => false, "message" => "Missing asset id.");
        }

        $queries = array(
            array(
                "query" => "query GetAssetUserLog(\$assetId: String!) { getAssetUserLog(input: { assetId: \$assetId }) { userLogs { id name displayName userName lastLoginTime loginTime } } }",
                "vars" => array("assetId" => $asset_id)
            ),
            array(
                "query" => "query GetAssetUserLog(\$assetId: String!) { getAssetUserLog(assetId: \$assetId) { userLogs { id name displayName userName lastLoginTime loginTime } } }",
                "vars" => array("assetId" => $asset_id)
            ),
            array(
                "query" => "query GetAssetUsers(\$assetId: String!) { getAssetUsers(input: { assetId: \$assetId }) { users { id name displayName userName lastLoginTime loginTime } } }",
                "vars" => array("assetId" => $asset_id)
            )
        );

        $last_error = "";
        foreach ($queries as $item) {
            $response = $this->request_graphql($item["query"], $item["vars"], $config);
            if (!$response["success"]) {
                $last_error = $response["message"];
                continue;
            }

            $data = get_array_value($response, "data");
            $root = get_array_value($data, "getAssetUserLog");
            $rows = is_array($root) ? get_array_value($root, "userLogs") : null;

            if (!is_array($rows)) {
                $root = get_array_value($data, "getAssetUsers");
                $rows = is_array($root) ? get_array_value($root, "users") : null;
            }

            if (is_array($rows) && count($rows)) {
                return array("success" => true, "data" => array_values($rows));
            }
        }

        return array("success" => false, "message" => $last_error ? $last_error : "Asset user log query failed.");
    }

    private function request_asset_graphql_detail($config, $asset_id) {
        $asset_id = trim((string) $asset_id);
        if (!$asset_id) {
            return array("success" => false, "message" => "Missing asset id.");
        }

        $roots = array(
            array("name" => "getAsset", "arg_style" => "input"),
            array("name" => "getAsset", "arg_style" => "flat"),
            array("name" => "getAssetById", "arg_style" => "input"),
            array("name" => "getAssetById", "arg_style" => "flat")
        );

        // Try rich fixed query first.
        foreach ($roots as $root) {
            $arg = $root["arg_style"] === "input" ? "(input: { assetId: \$assetId })" : "(assetId: \$assetId)";
            $query = "query GetAsset(\$assetId: String!) { {$root["name"]}{$arg} { assetId name assetClass client site requester primaryMac loggedInUser serialNumber manufacturer model hostName publicIp gateway platform domain status sysUptime systemUptime lastCommunicatedTime agentVersion platformFamily platformCategory platformVersion patchStatus warrantyExpiryDate purchasedDate customFields lastReportedTime deviceCategory } }";
            $result = $this->request_graphql($query, array("assetId" => $asset_id), $config);
            if ($result["success"]) {
                $node = get_array_value(get_array_value($result, "data"), "data." . $root["name"]);
                if (is_array($node) && count($node)) {
                    return array("success" => true, "data" => $node);
                }
            }
        }

        // Dynamic field discovery fallback.
        $root_info = $this->discover_asset_root($config, $asset_id);
        if (!get_array_value($root_info, "success")) {
            return $root_info;
        }

        $root_name = get_array_value($root_info, "root_name");
        $arg_style = get_array_value($root_info, "arg_style");
        $cache_key = $root_name . ":" . $arg_style;
        $fields = get_array_value($this->asset_details_query_cache, $cache_key);
        if (!is_array($fields) || !count($fields)) {
            $fields = $this->discover_asset_fields($config, $asset_id, $root_name, $arg_style);
            if (!is_array($fields) || !count($fields)) {
                return array("success" => false, "message" => "Asset detail field discovery failed for root {$root_name}.");
            }
            $this->asset_details_query_cache[$cache_key] = $fields;
        }

        $arg = $arg_style === "input" ? "(input: { assetId: \$assetId })" : "(assetId: \$assetId)";
        $query = "query GetAssetDynamic(\$assetId: String!) { {$root_name}{$arg} { " . implode(" ", $fields) . " } }";
        $res = $this->request_graphql($query, array("assetId" => $asset_id), $config);
        if (!$res["success"]) {
            return array("success" => false, "message" => get_array_value($res, "message"));
        }

        $node = get_array_value(get_array_value($res, "data"), "data." . $root_name);
        if (!is_array($node) || !count($node)) {
            return array("success" => false, "message" => "Asset detail query returned empty object.");
        }

        return array("success" => true, "data" => $node);
    }

    private function discover_asset_root($config, $asset_id) {
        $candidates = array(
            array("root_name" => "getAsset", "arg_style" => "input"),
            array("root_name" => "getAsset", "arg_style" => "flat"),
            array("root_name" => "getAssetById", "arg_style" => "input"),
            array("root_name" => "getAssetById", "arg_style" => "flat")
        );

        foreach ($candidates as $candidate) {
            $root_name = $candidate["root_name"];
            $arg_style = $candidate["arg_style"];
            $arg = $arg_style === "input" ? "(input: { assetId: \$assetId })" : "(assetId: \$assetId)";
            $query = "query ProbeAssetRoot(\$assetId: String!) { {$root_name}{$arg} { __typename } }";
            $res = $this->request_graphql($query, array("assetId" => $asset_id), $config);
            if ($res["success"]) {
                return array("success" => true, "root_name" => $root_name, "arg_style" => $arg_style);
            }
        }

        return array("success" => false, "message" => "Unable to detect supported asset detail root in tenant schema.");
    }

    private function discover_asset_fields($config, $asset_id, $root_name, $arg_style) {
        $fields = array("assetId", "name", "status");
        $scalars = array(
            "primaryMac", "loggedInUser", "serialNumber", "manufacturer", "model", "hostName", "publicIp", "gateway",
            "platform", "domain", "systemUptime", "lastCommunicatedTime", "agentVersion", "platformFamily",
            "platformCategory", "platformVersion", "patchStatus", "warrantyExpiryDate", "purchasedDate", "lastReportedTime",
            "sysUptime", "customFields"
        );

        $arg = $arg_style === "input" ? "(input: { assetId: \$assetId })" : "(assetId: \$assetId)";

        foreach ($scalars as $field) {
            $query = "query ProbeAssetField(\$assetId: String!) { {$root_name}{$arg} { {$field} } }";
            $res = $this->request_graphql($query, array("assetId" => $asset_id), $config);
            if ($res["success"]) {
                $fields[] = $field;
            }
        }

        $objects = array(
            "assetClass" => array("id", "name"),
            "client" => array("accountId", "name"),
            "site" => array("id", "name"),
            "requester" => array("userId", "name"),
            "deviceCategory" => array("id", "name"),
            "customFields" => array("udf1text", "udf2date", "udf3dt")
        );

        foreach ($objects as $object_key => $subfields) {
            $supported_subfields = array();
            foreach ($subfields as $subfield) {
                $query = "query ProbeAssetObj(\$assetId: String!) { {$root_name}{$arg} { {$object_key} { {$subfield} } } }";
                $res = $this->request_graphql($query, array("assetId" => $asset_id), $config);
                if ($res["success"]) {
                    $supported_subfields[] = $subfield;
                }
            }
            if (count($supported_subfields)) {
                $fields[] = $object_key . " { " . implode(" ", $supported_subfields) . " }";
            }
        }

        return array_values(array_unique($fields));
    }

    private function request_asset_detail_rest($config, $asset_id) {
        $asset_id = trim((string) $asset_id);
        if (!$asset_id) {
            return array("success" => false, "message" => "Missing asset id.");
        }

        $paths = array(
            "/api/v1/assets/" . rawurlencode($asset_id),
            "/api/v1/asset/" . rawurlencode($asset_id),
            "/api/v1/assets/" . rawurlencode($asset_id) . "/summary",
            "/api/v1/asset/" . rawurlencode($asset_id) . "/summary",
            "/api/v1/assets/details/" . rawurlencode($asset_id)
        );

        $last_error = "";
        foreach ($paths as $path) {
            $result = $this->request("GET", $path, array(), $config);
            if (!$result["success"]) {
                $last_error = (string) get_array_value($result, "message");
                continue;
            }

            $data = get_array_value($result, "data");
            if (is_array($data) && count($data)) {
                return array("success" => true, "data" => $data);
            }
        }

        return array("success" => false, "message" => $last_error ? $last_error : "Asset detail REST lookup failed.");
    }

    private function request($method, $endpoint, $query = array(), $config = array()) {
        $url = $this->build_url($config["base_url"], $endpoint, $query);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_TIMEOUT, $config["timeout"]);

        $headers = array(
            "Accept: application/json",
            "Content-Type: application/json"
        );

        $headers[] = $this->build_auth_header($config);
        if (get_array_value($config, "subdomain")) {
            $headers[] = "CustomerSubDomain: " . get_array_value($config, "subdomain");
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $body = curl_exec($ch);
        $error = curl_error($ch);
        $http_code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($error) {
            return array("success" => false, "message" => "SuperOps API cURL error: " . $error);
        }

        if ($http_code >= 400 || !$body) {
            $body_preview = $body ? substr(trim(strip_tags((string) $body)), 0, 500) : "";
            return array("success" => false, "message" => "SuperOps API request failed ({$http_code}). " . $body_preview);
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            return array("success" => false, "message" => "SuperOps API returned non-JSON response.");
        }

        return array("success" => true, "data" => $decoded, "http_code" => $http_code);
    }

    private function get_assets_graphql_query_tiers($page = 1, $page_size = 200) {
        $page = max(1, (int) $page);
        $page_size = max(1, min(200, (int) $page_size));

        $field_tiers = array(
            // Rich tier (best effort with client/site object)
            "assetId name type status serialNumber hostName platform patchStatus osVersion domain publicIp gateway manufacturer model systemUptime bitLockerStatus lastLoggedInBy requesterName assetAge registeredTime lastCommunicatedTime lastReportedTime client { accountId name } site { id name }",
            // Rich tier (leaf client/site for tenants with scalar fields)
            "assetId name type status serialNumber hostName platform patchStatus osVersion domain publicIp gateway manufacturer model systemUptime bitLockerStatus lastLoggedInBy requesterName assetAge registeredTime lastCommunicatedTime lastReportedTime client site",
            // Medium tier
            "assetId name type status serialNumber hostName platform patchStatus osVersion domain manufacturer model requesterName assetAge registeredTime lastLoggedInBy lastCommunicatedTime lastReportedTime client site",
            // Safe tier
            "assetId name hostName status platform patchStatus lastCommunicatedTime lastReportedTime client site"
        );

        $queries = array();
        foreach ($field_tiers as $fields) {
            $queries[] = array(
                "query" => "query GetAssetList(\$input: ListInfoInput!) { getAssetList(input: \$input) { assets { {$fields} } listInfo { page pageSize hasMore totalCount } } }",
                "vars" => array("input" => array("page" => $page, "pageSize" => $page_size))
            );

            $queries[] = array(
                "query" => "query { getAssetList(input: { page: {$page}, pageSize: {$page_size} }) { assets { {$fields} } listInfo { page pageSize hasMore totalCount } } }",
                "vars" => array()
            );
        }

        return $queries;
    }

    private function request_graphql($query, $variables = array(), $config = array()) {
        $urls = array();
        $base_url = rtrim((string) get_array_value($config, "base_url"), "/");
        $graphql_url = $this->build_graphql_url($config);

        // Match working app route first: POST directly to base MSP endpoint.
        if ($base_url) {
            $urls[] = $base_url;
        }
        if ($graphql_url && $graphql_url !== $base_url) {
            $urls[] = $graphql_url;
        }

        $last_error = "SuperOps GraphQL request failed.";
        foreach ($urls as $url) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
            curl_setopt($ch, CURLOPT_TIMEOUT, $config["timeout"]);

            $headers = array(
                "Accept: application/json",
                "Content-Type: application/json"
            );

            $headers[] = $this->build_auth_header($config);
            if (get_array_value($config, "subdomain")) {
                $headers[] = "CustomerSubDomain: " . get_array_value($config, "subdomain");
            }

            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(array(
                "query" => $query,
                "variables" => (object) $variables
            )));

            $body = curl_exec($ch);
            $error = curl_error($ch);
            $http_code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($error) {
                $last_error = "SuperOps GraphQL cURL error on {$url}: " . $error;
                continue;
            }

            if ($http_code >= 400 || !$body) {
                $body_preview = $body ? substr(trim(strip_tags((string) $body)), 0, 700) : "";
                $last_error = "SuperOps GraphQL request failed ({$http_code}) on {$url}. " . $body_preview;
                continue;
            }

            $decoded = json_decode($body, true);
            if (!is_array($decoded)) {
                $last_error = "SuperOps GraphQL returned non-JSON response on {$url}.";
                continue;
            }

            if (isset($decoded["errors"]) && is_array($decoded["errors"]) && count($decoded["errors"])) {
                $first = get_array_value($decoded["errors"], 0);
                $msg = get_array_value($first, "message");
                $last_error = "SuperOps GraphQL error on {$url}: " . ($msg ? $msg : "Unknown error");
                continue;
            }

            return array("success" => true, "data" => $decoded, "http_code" => $http_code);
        }

        return array("success" => false, "message" => $last_error);
    }

    private function build_url($base_url, $endpoint, $query = array()) {
        $endpoint = trim((string) $endpoint);
        if (strpos($endpoint, "http") === 0) {
            $url = $endpoint;
        } else {
            $endpoint = "/" . ltrim($endpoint, "/");
            $url = $base_url . $endpoint;
        }

        if ($query && is_array($query)) {
            $url .= (strpos($url, "?") === false ? "?" : "&") . http_build_query($query);
        }

        return $url;
    }

    private function normalize_collection($payload) {
        if (!is_array($payload)) {
            return array();
        }

        if (isset($payload[0]) && is_array($payload[0])) {
            return $payload;
        }

        $keys = array("data", "items", "results", "value", "records", "assets", "companies");
        foreach ($keys as $key) {
            $items = get_array_value($payload, $key);
            if (is_array($items)) {
                return $items;
            }
        }

        return array();
    }

    private function build_graphql_url($config) {
        $endpoint = trim((string) get_array_value($config, "graphql_endpoint"));
        if (!$endpoint) {
            return (string) $config["base_url"];
        }

        $base_url = rtrim((string) $config["base_url"], "/");
        $endpoint_path = "/" . ltrim($endpoint, "/");
        $base_path = (string) parse_url($base_url, PHP_URL_PATH);
        $base_path = $base_path ? rtrim($base_path, "/") : "";

        // Avoid duplicate path segments like /msp + /msp/graphql => /msp/msp/graphql
        if ($base_path && strpos($endpoint_path, $base_path . "/") === 0) {
            $endpoint_path = substr($endpoint_path, strlen($base_path));
            if (!$endpoint_path) {
                return $base_url;
            }
            $endpoint_path = "/" . ltrim($endpoint_path, "/");
        }

        return $this->build_url($base_url, $endpoint_path, array());
    }

    private function build_auth_header($config) {
        $header_name = trim((string) get_array_value($config, "auth_header"));
        if (!$header_name) {
            $header_name = "Authorization";
        }

        $token = (string) get_array_value($config, "api_token");
        $prefix = trim((string) get_array_value($config, "auth_prefix"));

        if ($prefix !== "") {
            return $header_name . ": " . trim($prefix . " " . $token);
        }

        return $header_name . ": " . $token;
    }

    private function extract_graphql_list($payload, $root_candidates = array(), $list_candidates = array()) {
        if (!is_array($payload)) {
            return array();
        }

        $data = get_array_value($payload, "data");
        if (is_array($data)) {
            $payload = $data;
        }

        foreach ($root_candidates as $root_key) {
            $node = get_array_value($payload, $root_key);
            if (!is_array($node)) {
                continue;
            }

            if (isset($node[0]) && is_array($node[0])) {
                return $node;
            }

            foreach ($list_candidates as $list_key) {
                $rows = get_array_value($node, $list_key);
                if (is_array($rows)) {
                    return $rows;
                }
            }
        }

        foreach ($payload as $value) {
            if (is_array($value)) {
                if (isset($value[0]) && is_array($value[0])) {
                    return $value;
                }
                $nested = $this->extract_graphql_list($value, $root_candidates, $list_candidates);
                if (count($nested)) {
                    return $nested;
                }
            }
        }

        return array();
    }

    private function extract_graphql_list_info($payload, $root_candidates = array(), $info_candidates = array()) {
        if (!is_array($payload)) {
            return array();
        }

        $data = get_array_value($payload, "data");
        if (is_array($data)) {
            $payload = $data;
        }

        foreach ($root_candidates as $root_key) {
            $node = get_array_value($payload, $root_key);
            if (!is_array($node)) {
                continue;
            }

            foreach ($info_candidates as $info_key) {
                $info = get_array_value($node, $info_key);
                if (is_array($info)) {
                    return $info;
                }
            }
        }

        return array();
    }

    private function merge_assets_unique($existing = array(), $incoming = array()) {
        $index = array();
        foreach ($existing as $item) {
            $id = (string) ($this->first_non_empty($item, array("assetId", "id", "asset_id", "deviceId", "device_id")));
            if ($id !== "") {
                $index[$id] = true;
            }
        }

        foreach ($incoming as $item) {
            $id = (string) ($this->first_non_empty($item, array("assetId", "id", "asset_id", "deviceId", "device_id")));
            if ($id !== "") {
                if (isset($index[$id])) {
                    continue;
                }
                $index[$id] = true;
            }
            $existing[] = $item;
        }

        return $existing;
    }

    private function normalize_company($raw) {
        $company_id = (string) ($this->first_non_empty($raw, array("accountId", "id", "companyId", "company_id", "customerId", "customer_id")));
        $company_name = (string) ($this->first_non_empty($raw, array("name", "companyName", "company_name", "customerName", "customer_name")));
        $website = (string) ($this->first_non_empty($raw, array("website", "url", "portalUrl", "portal_url")));
        $domain = (string) ($this->first_non_empty($raw, array("domain", "emailDomain", "email_domain")));
        if (!$domain) {
            $email_domains = $this->first_non_empty($raw, array("emailDomains", "email_domains"));
            if (is_array($email_domains) && count($email_domains)) {
                $domain = (string) get_array_value($email_domains, 0);
            }
        }

        if (!$domain && $website) {
            $domain = $this->extract_domain($website);
        }

        return array(
            "superops_company_id" => trim($company_id),
            "company_name" => trim($company_name),
            "website" => trim($website),
            "domain" => strtolower(trim($domain))
        );
    }

    private function normalize_asset($raw) {
        $asset_id = (string) ($this->first_non_empty($raw, array("assetId", "id", "asset_id", "deviceId", "device_id")));
        $company_id = (string) ($this->first_non_empty($raw, array("companyId", "company_id", "customerId", "customer_id", "clientId", "client_id")));
        if (!$company_id) {
            $company_id = (string) $this->get_nested_value($raw, "client.accountId");
        }
        if (!$company_id) {
            $company_id = (string) $this->get_nested_value($raw, "company.accountId");
        }
        if (!$company_id) {
            $company_id = (string) $this->first_non_empty($raw, array("client", "site"));
        }
        $asset_name = (string) ($this->first_non_empty($raw, array("name", "assetName", "asset_name", "deviceName", "device_name", "hostname")));
        $asset_type = (string) ($this->first_non_empty($raw, array("type", "assetType", "asset_type", "deviceType", "device_type")));
        $serial = (string) ($this->first_non_empty($raw, array("serial", "serialNumber", "serial_number", "serviceTag", "service_tag")));
        $status = (string) ($this->first_non_empty($raw, array("status", "state", "healthStatus", "health_status")));
        $last_seen = (string) ($this->first_non_empty($raw, array("lastSeen", "last_seen", "lastCheckIn", "last_check_in", "lastCommunicatedTime", "lastReportedTime", "updatedAt", "updated_at")));
        $portal_url = (string) ($this->first_non_empty($raw, array("url", "portalUrl", "portal_url", "assetUrl", "asset_url")));

        return array(
            "superops_asset_id" => trim($asset_id),
            "superops_company_id" => trim($company_id),
            "asset_name" => trim($asset_name),
            "asset_type" => trim($asset_type),
            "serial_number" => trim($serial),
            "status" => trim($status),
            "last_seen_at" => trim($last_seen),
            "portal_url" => trim($portal_url)
        );
    }

    private function auto_link_client($company) {
        if (!$company["superops_company_id"]) {
            return 0;
        }

        $existing_link = $this->get_link_by_superops_company($company["superops_company_id"]);
        if ($existing_link && $existing_link->id) {
            return 0;
        }

        $clients = $this->Clients_model->get_all_where(array("deleted" => 0))->getResult();
        $normalized_company_name = $this->normalize_string($company["company_name"]);
        $company_domain = strtolower(trim($company["domain"]));

        foreach ($clients as $client) {
            $client_name = $this->normalize_string($client->company_name);
            $client_domain = $this->extract_domain((string) $client->website);
            if (!$client_domain && isset($client->contact_email)) {
                $client_domain = $this->extract_domain((string) $client->contact_email);
            }

            $name_match = $normalized_company_name && $client_name && $normalized_company_name === $client_name;
            $domain_match = $company_domain && $client_domain && $company_domain === $client_domain;

            if ($name_match || $domain_match) {
                $save_data = array(
                    "client_id" => (int) $client->id,
                    "superops_company_id" => $company["superops_company_id"],
                    "mapping_source" => "auto",
                    "updated_by" => 0,
                    "updated_at" => get_current_utc_time()
                );
                $this->save_link($save_data);

                return 1;
            }
        }

        return 0;
    }

    private function first_non_empty($array, $keys = array()) {
        foreach ($keys as $key) {
            $value = null;
            if (strpos($key, ".") !== false) {
                $value = $this->get_nested_value($array, $key);
            } else if (isset($array[$key])) {
                $value = $array[$key];
            }

            if ($value !== "" && $value !== null) {
                return $value;
            }
        }
        return "";
    }

    private function get_nested_value($array, $path = "") {
        if (!is_array($array) || !$path) {
            return "";
        }

        $keys = explode(".", $path);
        $cursor = $array;
        foreach ($keys as $key) {
            if (!is_array($cursor) || !array_key_exists($key, $cursor)) {
                return "";
            }
            $cursor = $cursor[$key];
        }
        return $cursor;
    }

    private function normalize_string($value) {
        $value = strtolower(trim((string) $value));
        $value = preg_replace('/[^a-z0-9]+/', '', $value);
        return $value;
    }

    private function extract_domain($value) {
        $value = trim((string) $value);
        if (!$value) {
            return "";
        }

        if (strpos($value, "@") !== false) {
            $parts = explode("@", $value);
            return strtolower(trim((string) end($parts)));
        }

        if (!preg_match('/^https?:\/\//i', $value)) {
            $value = "https://" . $value;
        }

        $host = parse_url($value, PHP_URL_HOST);
        if (!$host) {
            return "";
        }

        return strtolower(preg_replace('/^www\./i', '', $host));
    }

    private function save_company($save_data) {
        if ($this->Superops_companies_model) {
            $existing = $this->Superops_companies_model->get_one_where(array("superops_company_id" => $save_data["superops_company_id"], "deleted" => 0));
            $this->Superops_companies_model->ci_save($save_data, $existing && $existing->id ? $existing->id : 0);
            return;
        }

        $db = db_connect();
        $table = $db->prefixTable("superops_companies");
        if (!$db->tableExists($table)) {
            return;
        }
        $existing = $db->query("SELECT id FROM $table WHERE superops_company_id=? AND deleted=0 LIMIT 1", array($save_data["superops_company_id"]))->getRow();
        if ($existing && $existing->id) {
            $db->table($table)->where("id", $existing->id)->update($save_data);
        } else {
            $db->table($table)->insert($save_data);
        }
    }

    private function save_asset($save_data) {
        if ($this->Superops_assets_model) {
            $existing = $this->Superops_assets_model->get_one_where(array("superops_asset_id" => $save_data["superops_asset_id"], "deleted" => 0));
            if ($existing && $existing->id) {
                $save_data = $this->merge_asset_save_data_with_existing($save_data, $existing);
            }
            $this->Superops_assets_model->ci_save($save_data, $existing && $existing->id ? $existing->id : 0);
            return;
        }

        $db = db_connect();
        $table = $db->prefixTable("superops_assets");
        if (!$db->tableExists($table)) {
            return;
        }
        $existing = $db->query("SELECT id FROM $table WHERE superops_asset_id=? AND deleted=0 LIMIT 1", array($save_data["superops_asset_id"]))->getRow();
        if ($existing && $existing->id) {
            $existing_full = $db->query("SELECT * FROM $table WHERE id=? LIMIT 1", array($existing->id))->getRow();
            if ($existing_full) {
                $save_data = $this->merge_asset_save_data_with_existing($save_data, $existing_full);
            }
            $db->table($table)->where("id", $existing->id)->update($save_data);
        } else {
            $db->table($table)->insert($save_data);
        }
    }

    private function merge_asset_save_data_with_existing($incoming, $existing_row) {
        if (!is_array($incoming) || !$existing_row) {
            return $incoming;
        }

        $existing_raw = json_decode((string) get_array_value((array) $existing_row, "raw_json"), true);
        $incoming_raw = json_decode((string) get_array_value($incoming, "raw_json"), true);

        if (is_array($existing_raw) && is_array($incoming_raw)) {
            $incoming["raw_json"] = json_encode($this->merge_non_empty_recursive($existing_raw, $incoming_raw));
        }

        $incoming["asset_type"] = $this->prefer_non_empty(get_array_value($incoming, "asset_type"), get_array_value((array) $existing_row, "asset_type"));
        $incoming["serial_number"] = $this->prefer_non_empty(get_array_value($incoming, "serial_number"), get_array_value((array) $existing_row, "serial_number"));
        $incoming["portal_url"] = $this->prefer_non_empty(get_array_value($incoming, "portal_url"), get_array_value((array) $existing_row, "portal_url"));

        return $incoming;
    }

    private function merge_non_empty_recursive($existing, $incoming) {
        if (!is_array($existing)) {
            return $incoming;
        }
        if (!is_array($incoming)) {
            return $existing;
        }

        $result = $existing;
        foreach ($incoming as $key => $value) {
            if (is_array($value)) {
                $existing_value = array_key_exists($key, $result) ? $result[$key] : array();
                if (is_array($existing_value) && isset($value[0])) {
                    // For list arrays, prefer incoming when non-empty; otherwise keep existing.
                    if (count($value)) {
                        $result[$key] = $value;
                    } else if (!array_key_exists($key, $result)) {
                        $result[$key] = $value;
                    }
                } else {
                    $result[$key] = $this->merge_non_empty_recursive(is_array($existing_value) ? $existing_value : array(), $value);
                }
                continue;
            }

            if ($value !== null && $value !== "") {
                $result[$key] = $value;
            } else if (!array_key_exists($key, $result)) {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    private function prefer_non_empty($primary, $fallback) {
        if ($primary !== null && $primary !== "") {
            return $primary;
        }
        return $fallback;
    }

    private function get_link_by_superops_company($superops_company_id) {
        if ($this->Superops_client_links_model) {
            return $this->Superops_client_links_model->get_one_by_superops_company($superops_company_id);
        }

        $db = db_connect();
        $table = $db->prefixTable("superops_client_links");
        if (!$db->tableExists($table)) {
            return null;
        }
        return $db->query("SELECT * FROM $table WHERE superops_company_id=? AND deleted=0 LIMIT 1", array($superops_company_id))->getRow();
    }

    private function save_link($save_data) {
        if ($this->Superops_client_links_model) {
            $existing = $this->Superops_client_links_model->get_one_by_superops_company($save_data["superops_company_id"]);
            $this->Superops_client_links_model->ci_save($save_data, $existing && $existing->id ? $existing->id : 0);
            return;
        }

        $db = db_connect();
        $table = $db->prefixTable("superops_client_links");
        if (!$db->tableExists($table)) {
            return;
        }
        $existing = $db->query("SELECT id FROM $table WHERE superops_company_id=? AND deleted=0 LIMIT 1", array($save_data["superops_company_id"]))->getRow();
        if ($existing && $existing->id) {
            $db->table($table)->where("id", $existing->id)->update($save_data);
        } else {
            $db->table($table)->insert($save_data);
        }
    }
}
