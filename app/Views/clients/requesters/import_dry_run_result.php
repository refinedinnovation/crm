<?php
$summary = isset($summary) ? $summary : array();
$preview_rows = isset($preview_rows) ? $preview_rows : array();
$expected_headers = isset($expected_headers) ? $expected_headers : array();
$input_headers = isset($input_headers) ? $input_headers : array();
?>

<div class="card mt15">
    <div class="card-header fw-bold d-flex align-items-center justify-content-between">
        <span><i data-feather="clipboard" class="icon-16"></i> Dry Run Summary</span>
        <span class="text-off"><?php echo esc($client_info->company_name); ?></span>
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

        <div class="mb10">
            <div class="fw-bold mb5">Header Check</div>
            <div class="small text-off mb5">Expected: <?php echo esc(implode(", ", $expected_headers)); ?></div>
            <div class="small">Detected: <?php echo esc(implode(", ", $input_headers)); ?></div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-sm">
                <thead>
                    <tr>
                        <th>Line</th>
                        <th>Action</th>
                        <th>Email</th>
                        <th>Name</th>
                        <th>Title</th>
                        <th>Department</th>
                        <th>Line Manager</th>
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
                            <td><?php echo esc(get_array_value($row, "email")); ?></td>
                            <td><?php echo esc(trim(get_array_value($row, "first_name") . " " . get_array_value($row, "last_name"))); ?></td>
                            <td><?php echo esc(get_array_value($row, "title")); ?></td>
                            <td><?php echo esc(get_array_value($row, "department")); ?></td>
                            <td><?php echo esc(get_array_value($row, "line_manager")); ?></td>
                            <td><?php echo esc(get_array_value($row, "reason")); ?></td>
                            <td><?php echo esc(implode("; ", get_array_value($row, "warnings", array()))); ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
