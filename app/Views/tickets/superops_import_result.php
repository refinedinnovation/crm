<?php
$summary = isset($summary) ? $summary : array();
$preview_rows = isset($preview_rows) ? $preview_rows : array();
$client_id = isset($client_id) ? (int) $client_id : 0;
?>

<div class="card mt15">
    <div class="card-header fw-bold">
        <i data-feather="clipboard" class="icon-16"></i> SuperOps Ticket Dry Run Summary
        <?php if ($client_id > 0) { ?>
            <span class="text-off fw-normal">- Client #<?php echo $client_id; ?></span>
        <?php } ?>
    </div>
    <div class="card-body">
        <div class="row text-center mb15">
            <div class="col-md-3">
                <div class="border rounded p10">
                    <div class="text-off small">Rows</div>
                    <div class="fw-bold"><?php echo (int) get_array_value($summary, "rows_total"); ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="border rounded p10">
                    <div class="text-off small">Would Create</div>
                    <div class="fw-bold text-success"><?php echo (int) get_array_value($summary, "create_count"); ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="border rounded p10">
                    <div class="text-off small">Would Update</div>
                    <div class="fw-bold text-primary"><?php echo (int) get_array_value($summary, "update_count"); ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="border rounded p10">
                    <div class="text-off small">Would Skip</div>
                    <div class="fw-bold text-danger"><?php echo (int) get_array_value($summary, "skip_count"); ?></div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-sm">
                <thead>
                    <tr>
                        <th>Line</th>
                        <th>Action</th>
                        <th>Source Ticket</th>
                        <th>Title</th>
                        <th>Client ID</th>
                        <th>Status</th>
                        <th>Priority</th>
                        <th>Requester</th>
                        <th>Reason</th>
                        <th>Warnings</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($preview_rows as $row) { ?>
                        <?php
                        $action = get_array_value($row, "action");
                        $action_class = "secondary";
                        if ($action === "create") {
                            $action_class = "success";
                        } else if ($action === "update") {
                            $action_class = "primary";
                        } else if ($action === "skip") {
                            $action_class = "danger";
                        }
                        ?>
                        <tr>
                            <td><?php echo (int) get_array_value($row, "line"); ?></td>
                            <td><span class="badge bg-<?php echo $action_class; ?>"><?php echo esc(strtoupper((string) $action)); ?></span></td>
                            <td><?php echo esc(get_array_value($row, "source_ticket_id")); ?></td>
                            <td><?php echo esc(get_array_value($row, "title")); ?></td>
                            <td><?php echo (int) get_array_value($row, "client_id"); ?></td>
                            <td><?php echo esc(get_array_value($row, "status")); ?></td>
                            <td><?php echo esc(get_array_value($row, "priority")); ?></td>
                            <td><?php echo esc(get_array_value($row, "requester_email")); ?></td>
                            <td><?php echo esc(get_array_value($row, "reason")); ?></td>
                            <td><?php echo esc(implode("; ", get_array_value($row, "warnings", array()))); ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
