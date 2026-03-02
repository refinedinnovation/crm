<div class="modal-body clearfix">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="mb-3">
                    <h4 class="d-flex align-items-center">
                        <i data-feather="<?php echo $template->icon; ?>" class="icon-24 me-2" style="color: <?php echo $template->color; ?>"></i>
                        <?php echo $template->title; ?>
                    </h4>
                    <?php if ($template->description): ?>
                        <p class="text-muted"><?php echo nl2br($template->description); ?></p>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <span class="badge badge-light me-2">
                        <i data-feather="layers" class="icon-14"></i> <?php echo count($sections); ?> <?php echo app_lang('sections'); ?>
                    </span>
                    <?php
                    $total_items = 0;
                    $required_items = 0;
                    foreach ($sections as $section) {
                        $section_items = array_filter($items, function($item) use ($section) {
                            return $item->section_id == $section->id;
                        });
                        $total_items += count($section_items);
                        foreach ($section_items as $item) {
                            if ($item->is_required) {
                                $required_items++;
                            }
                        }
                    }
                    ?>
                    <span class="badge badge-light me-2">
                        <i data-feather="list" class="icon-14"></i> <?php echo $total_items; ?> <?php echo app_lang('items'); ?>
                    </span>
                    <span class="badge badge-light">
                        <i data-feather="alert-circle" class="icon-14"></i> <?php echo $required_items; ?> <?php echo app_lang('required'); ?>
                    </span>
                </div>

                <hr/>

                <!-- Sections and Items Preview -->
                <?php foreach ($sections as $section): ?>
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h5 class="mb-0"><?php echo $section->title; ?></h5>
                            <?php if ($section->description): ?>
                                <small class="text-muted"><?php echo nl2br($section->description); ?></small>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <ul class="list-unstyled mb-0">
                                <?php
                                $section_items = array_filter($items, function($item) use ($section) {
                                    return $item->section_id == $section->id;
                                });

                                foreach ($section_items as $item):
                                ?>
                                    <li class="mb-2">
                                        <div class="d-flex align-items-start">
                                            <div class="flex-grow-1">
                                                <strong>
                                                    <?php echo $item->title; ?>
                                                    <?php if ($item->is_required): ?>
                                                        <span class="text-danger">*</span>
                                                    <?php endif; ?>
                                                </strong>

                                                <span class="badge badge-light ms-2">
                                                    <?php
                                                    switch($item->field_type) {
                                                        case 'text': echo '<i data-feather="type" class="icon-12"></i> Text'; break;
                                                        case 'textarea': echo '<i data-feather="align-left" class="icon-12"></i> Textarea'; break;
                                                        case 'email': echo '<i data-feather="mail" class="icon-12"></i> Email'; break;
                                                        case 'url': echo '<i data-feather="link" class="icon-12"></i> URL'; break;
                                                        case 'date': echo '<i data-feather="calendar" class="icon-12"></i> Date'; break;
                                                        case 'file': echo '<i data-feather="file" class="icon-12"></i> File'; break;
                                                        case 'multifile': echo '<i data-feather="paperclip" class="icon-12"></i> Multiple Files'; break;
                                                        case 'select': echo '<i data-feather="list" class="icon-12"></i> Select'; break;
                                                        case 'checkbox': echo '<i data-feather="check-square" class="icon-12"></i> Checkbox'; break;
                                                        case 'radio': echo '<i data-feather="circle" class="icon-12"></i> Radio'; break;
                                                        default: echo $item->field_type;
                                                    }
                                                    ?>
                                                </span>

                                                <?php if ($item->description): ?>
                                                    <br/>
                                                    <small class="text-muted"><?php echo nl2br($item->description); ?></small>
                                                <?php endif; ?>

                                                <?php if ($item->field_type == 'file' || $item->field_type == 'multifile'): ?>
                                                    <br/>
                                                    <small class="text-muted">
                                                        <i data-feather="info" class="icon-12"></i>
                                                        <?php echo app_lang('allowed_types'); ?>: <?php echo $item->allowed_file_types; ?> |
                                                        <?php echo app_lang('max_size'); ?>: <?php echo $item->max_file_size; ?>KB
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endforeach; ?>

            </div>
        </div>
    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang('close'); ?></button>
    <?php echo modal_anchor(get_uri("onboarding_templates/modal_form"), "<i data-feather='edit' class='icon-16'></i> " . app_lang('edit'), array("class" => "btn btn-primary", "title" => app_lang('edit_template'), "data-post-id" => $template->id)); ?>
</div>
