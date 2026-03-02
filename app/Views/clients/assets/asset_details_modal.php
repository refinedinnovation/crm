<?php
$asset_name = $asset->asset_name ? $asset->asset_name : ("Asset #" . $asset->id);
$asset_status = strtoupper((string) $asset->status);
$status_badge = "<span class='badge bg-secondary'>" . ($asset_status ? $asset_status : "UNKNOWN") . "</span>";
if ($asset_status === "ONLINE") {
    $status_badge = "<span class='badge bg-success'>ONLINE</span>";
} else if ($asset_status === "OFFLINE") {
    $status_badge = "<span class='badge bg-danger'>OFFLINE</span>";
}

$patch_status = strtoupper((string) $details['patch_status']);
$patch_badge = "<span class='badge bg-secondary'>" . ($details['patch_status'] ? $details['patch_status'] : "-") . "</span>";
if (strpos($patch_status, "FULLY PATCHED") !== false) {
    $patch_badge = "<span class='badge bg-success'>" . $details['patch_status'] . "</span>";
} else if (strpos($patch_status, "PENDING") !== false || strpos($patch_status, "REBOOT") !== false) {
    $patch_badge = "<span class='badge bg-warning text-dark'>" . $details['patch_status'] . "</span>";
}

$display_client = $asset->client_name ? $asset->client_name : ($details['superops_client_name'] !== "-" ? $details['superops_client_name'] : "Unmapped");
?>

<style>
    .asset-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 10px 0 16px;
        border-bottom: 1px solid #e8edf5;
        margin-bottom: 16px;
    }

    .asset-modal-title {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .asset-modal-icon {
        width: 42px;
        height: 42px;
        border-radius: 10px;
        background: #f1f6ff;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #245b9f;
    }

    .asset-chip-row {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin: 10px 0 14px;
    }

    .asset-chip {
        border: 1px solid #d9e2ef;
        border-radius: 14px;
        padding: 4px 10px;
        font-size: 12px;
        color: #4f6074;
        background: #f8fbff;
    }

    .asset-panel {
        border: 1px solid #e4ebf5;
        border-radius: 10px;
        margin-bottom: 14px;
        background: #fff;
    }

    .asset-panel .panel-head {
        padding: 10px 12px;
        font-weight: 700;
        color: #23354a;
        border-bottom: 1px solid #eef3f9;
        display: flex;
        align-items: center;
        gap: 8px;
        background: #f8fbff;
    }

    .asset-kv {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px 18px;
        padding: 12px;
    }

    .asset-kv .item {
        min-height: 24px;
    }

    .asset-kv .key {
        color: #6f8096;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: .04em;
    }

    .asset-kv .val {
        color: #26384d;
        font-size: 15px;
        font-weight: 600;
        word-break: break-word;
    }

    .asset-raw {
        max-height: 260px;
        overflow: auto;
        background: #0f172a;
        color: #e2e8f0;
        border: 1px solid #1e293b;
        padding: 12px;
        border-radius: 8px;
        font-size: 12px;
    }
</style>

<div class="general-form">
    <div class="modal-body clearfix">
        <div class="asset-modal-head">
            <div class="asset-modal-title">
                <div class="asset-modal-icon">
                    <i data-feather="hard-drive" class="icon-18"></i>
                </div>
                <div>
                    <h3 class="mt0 mb5"><?php echo $asset_name; ?></h3>
                    <div class="text-off">SuperOps ID: <?php echo $asset->superops_asset_id ? $asset->superops_asset_id : "-"; ?></div>
                </div>
            </div>
            <div>
                <?php if ($asset->portal_url) { ?>
                    <?php echo anchor($asset->portal_url, "Open in SuperOps", array("target" => "_blank", "class" => "btn btn-default")); ?>
                <?php } ?>
            </div>
        </div>

        <div class="asset-chip-row">
            <span class="asset-chip"><i data-feather="activity" class="icon-12"></i> Status: <?php echo $status_badge; ?></span>
            <span class="asset-chip"><i data-feather="shield" class="icon-12"></i> Patch: <?php echo $patch_badge; ?></span>
            <span class="asset-chip"><i data-feather="briefcase" class="icon-12"></i> Client: <?php echo $display_client; ?></span>
            <span class="asset-chip"><i data-feather="map-pin" class="icon-12"></i> Site: <?php echo $details['superops_site_name']; ?></span>
            <span class="asset-chip"><i data-feather="clock" class="icon-12"></i> Synced: <?php echo $asset->synced_at ? format_to_datetime($asset->synced_at, false) : "-"; ?></span>
        </div>

        <?php echo form_open(get_uri("clients/save_asset_assignment"), array("id" => "asset-assignment-form", "class" => "general-form", "role" => "form")); ?>
        <input type="hidden" name="asset_id" value="<?php echo $asset->id; ?>" />
        <div class="asset-panel">
            <div class="panel-head"><i data-feather="link" class="icon-16"></i> Assignment</div>
            <div class="asset-kv">
                <div class="item">
                    <div class="key">Requester</div>
                    <div class="val"><?php echo form_dropdown("requester_id", $requesters_dropdown, $asset->requester_id, "class='select2 w100p'"); ?></div>
                </div>
                <div class="item">
                    <div class="key">Ticket</div>
                    <div class="val"><?php echo form_dropdown("ticket_id", $tickets_dropdown, $asset->ticket_id, "class='select2 w100p'"); ?></div>
                </div>
            </div>
            <div class="p12 pt0">
                <button type="submit" class="btn btn-primary"><i data-feather="save" class="icon-14"></i> Save assignment</button>
            </div>
        </div>
        <?php echo form_close(); ?>

        <div class="asset-panel">
            <div class="panel-head"><i data-feather="monitor" class="icon-16"></i> Device Profile</div>
            <div class="asset-kv">
                <div class="item"><div class="key">Type</div><div class="val"><?php echo $asset->asset_type ? $asset->asset_type : "-"; ?></div></div>
                <div class="item"><div class="key">Serial</div><div class="val"><?php echo $asset->serial_number ? $asset->serial_number : "-"; ?></div></div>
                <div class="item"><div class="key">Manufacturer</div><div class="val"><?php echo $details['manufacturer']; ?></div></div>
                <div class="item"><div class="key">Model</div><div class="val"><?php echo $details['model']; ?></div></div>
                <div class="item"><div class="key">Hostname</div><div class="val"><?php echo $details['host_name']; ?></div></div>
                <div class="item"><div class="key">Domain</div><div class="val"><?php echo $details['domain']; ?></div></div>
                <div class="item"><div class="key">OS</div><div class="val"><?php echo $details['os']; ?></div></div>
                <div class="item"><div class="key">OS Version</div><div class="val"><?php echo $details['os_version']; ?></div></div>
                <div class="item"><div class="key">CPU</div><div class="val"><?php echo $details['cpu']; ?></div></div>
                <div class="item"><div class="key">RAM</div><div class="val"><?php echo $details['ram']; ?></div></div>
                <div class="item"><div class="key">Disk</div><div class="val"><?php echo $details['disk']; ?></div></div>
                <div class="item"><div class="key">System Uptime</div><div class="val"><?php echo $details['system_uptime']; ?></div></div>
            </div>
        </div>

        <div class="asset-panel">
            <div class="panel-head"><i data-feather="wifi" class="icon-16"></i> Network & Security</div>
            <div class="asset-kv">
                <div class="item"><div class="key">Public IP</div><div class="val"><?php echo $details['public_ip']; ?></div></div>
                <div class="item"><div class="key">Private IP</div><div class="val"><?php echo $details['private_ip']; ?></div></div>
                <div class="item"><div class="key">Gateway</div><div class="val"><?php echo $details['gateway']; ?></div></div>
                <div class="item"><div class="key">MAC Address</div><div class="val"><?php echo $details['mac_address']; ?></div></div>
                <div class="item"><div class="key">BitLocker</div><div class="val"><?php echo $details['bitlocker_status']; ?></div></div>
                <div class="item"><div class="key">Patch Status</div><div class="val"><?php echo $details['patch_status']; ?></div></div>
                <div class="item"><div class="key">Agent Version</div><div class="val"><?php echo $details['agent_version']; ?></div></div>
                <div class="item"><div class="key">Site</div><div class="val"><?php echo $details['site']; ?></div></div>
            </div>
        </div>

        <div class="asset-panel">
            <div class="panel-head"><i data-feather="clock" class="icon-16"></i> Activity Timeline</div>
            <div class="asset-kv">
                <div class="item"><div class="key">Last Logged In By</div><div class="val"><?php echo $details['last_logged_in_by']; ?></div></div>
                <div class="item"><div class="key">Last Login Time</div><div class="val"><?php echo $details['last_login_time']; ?></div></div>
                <div class="item"><div class="key">Requester</div><div class="val"><?php echo $details['requester_name']; ?></div></div>
                <div class="item"><div class="key">Asset Age</div><div class="val"><?php echo $details['asset_age']; ?></div></div>
                <div class="item"><div class="key">Registered Time</div><div class="val"><?php echo $details['registered_time']; ?></div></div>
                <div class="item"><div class="key">Last Seen</div><div class="val"><?php echo $asset->last_seen_at ? format_to_datetime($asset->last_seen_at, false) : "-"; ?></div></div>
                <div class="item"><div class="key">Last Reported</div><div class="val"><?php echo $details['last_reported_time']; ?></div></div>
                <div class="item"><div class="key">Last Communicated</div><div class="val"><?php echo $details['last_communicated_time']; ?></div></div>
                <div class="item"><div class="key">Client Ref</div><div class="val"><?php echo $details['client_reference']; ?></div></div>
                <div class="item"><div class="key">SuperOps Client ID</div><div class="val"><?php echo $details['superops_client_id']; ?></div></div>
                <div class="item"><div class="key">SuperOps Site ID</div><div class="val"><?php echo $details['superops_site_id']; ?></div></div>
            </div>
        </div>

        <div class="asset-panel">
            <div class="panel-head"><i data-feather="code" class="icon-16"></i> Raw Payload</div>
            <div class="p12">
                <?php
                $raw_json_arr = json_decode((string) $asset->raw_json, true);
                $diag_keys = array(
                    "superops_enrichment_asset_error",
                    "superops_enrichment_summary_error",
                    "superops_enrichment_users_error",
                    "superops_enrichment_detail_error"
                );
                $diag_messages = array();
                if (is_array($raw_json_arr)) {
                    foreach ($diag_keys as $diag_key) {
                        $diag_val = get_array_value($raw_json_arr, $diag_key);
                        if ($diag_val) {
                            $diag_messages[] = $diag_key . ": " . $diag_val;
                        }
                    }
                }
                ?>
                <?php if ((int) get_setting("superops_show_diagnostics") === 1 && count($diag_messages)) { ?>
                    <div class="alert alert-warning mb10">
                        <strong>SuperOps enrichment diagnostics</strong><br />
                        <?php echo implode("<br />", array_map("esc", $diag_messages)); ?>
                    </div>
                <?php } ?>
                <pre class="asset-raw"><?php echo $raw_json_pretty; ?></pre>
            </div>
        </div>
    </div>

    <div class="modal-footer">
        <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather='x' class='icon-16'></span> <?php echo app_lang('close'); ?></button>
    </div>
</div>

<script>
    $("#asset-assignment-form .select2").select2();
    $("#asset-assignment-form").appForm({
        isModal: false,
        onSuccess: function (result) {
            appAlert.success(result.message, {duration: 8000});
            $("#superops-global-assets-table").appTable({reload: true});
        }
    });
    feather.replace();
</script>
