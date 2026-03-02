<?php
$approvals = isset($approvals) ? $approvals : array();
$approvers_dropdown = isset($approvers_dropdown) ? $approvers_dropdown : array();
$can_request = isset($login_user) && $login_user->user_type === "staff";
?>
<div class="card">
    <div class="card-header fw-bold d-flex align-items-center justify-content-between">
        <span><i data-feather="thumbs-up" class="icon-16"></i> &nbsp;Approvals</span>
    </div>
    <div class="card-body">
        <?php if ($can_request) { ?>
            <div class="row mb10">
                <div class="col-md-5">
                    <?php echo form_dropdown("approval_approver_id", array("" => "- Select requester approver -") + $approvers_dropdown, "", "class='select2' id='approval-approver-id'"); ?>
                </div>
                <div class="col-md-5">
                    <input type="text" id="approval-request-note" class="form-control" placeholder="Request note (optional)">
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-default w-100" id="ticket-request-approval-btn" data-ticket-id="<?php echo (int) $ticket_info->id; ?>"><i data-feather="send" class="icon-14"></i> Request</button>
                </div>
            </div>
            <?php if (!count($approvers_dropdown)) { ?>
                <div class="text-warning small mb10">No other active requesters available for this client.</div>
            <?php } ?>
        <?php } ?>

        <?php if (!count($approvals)) { ?>
            <div class="text-off">No approvals requested.</div>
        <?php } else { ?>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Approver</th>
                            <th>Status</th>
                            <th>Requested</th>
                            <th>Decision</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($approvals as $approval) { ?>
                            <?php
                            $status = strtolower((string) $approval->status);
                            $badge_class = "bg-secondary";
                            if ($status === "approved") {
                                $badge_class = "bg-success";
                            } else if ($status === "rejected") {
                                $badge_class = "bg-danger";
                            } else if ($status === "pending") {
                                $badge_class = "bg-warning";
                            }
                            $can_decide = ($login_user->is_admin || (int) $approval->approver_id === (int) $login_user->id) && $status === "pending";
                            ?>
                            <tr>
                                <td><?php echo esc($approval->approver_name ? $approval->approver_name : ("User #" . $approval->approver_id)); ?></td>
                                <td><span class="badge <?php echo $badge_class; ?>"><?php echo ucfirst($status); ?></span></td>
                                <td>
                                    <?php echo format_to_datetime($approval->requested_at); ?>
                                    <?php if ($approval->request_note) { ?>
                                        <div class="text-off small"><?php echo esc($approval->request_note); ?></div>
                                    <?php } ?>
                                </td>
                                <td>
                                    <?php if ($approval->decided_at) { ?>
                                        <?php echo format_to_datetime($approval->decided_at); ?>
                                        <?php if ($approval->decision_note) { ?>
                                            <div class="text-off small"><?php echo esc($approval->decision_note); ?></div>
                                        <?php } ?>
                                    <?php } else { ?>
                                        <span class="text-off">-</span>
                                    <?php } ?>
                                </td>
                                <td class="text-end">
                                    <?php if ($can_decide) { ?>
                                        <button type="button" class="btn btn-success btn-sm js-ticket-approve" data-approval-id="<?php echo (int) $approval->id; ?>">Approve</button>
                                        <button type="button" class="btn btn-danger btn-sm js-ticket-reject" data-approval-id="<?php echo (int) $approval->id; ?>">Reject</button>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </div>
</div>

<script>
    $(document).ready(function () {
        $("#approval-approver-id").select2();
    });
</script>
