<h1><?= $headline ?></h1>
<div class="card">
    <div class="card-heading">
        <?= $table_names['plural_uc_table'] ?> Details</div>
    <div class="card-body">
        <?= $begin_tag ?>
        echo form_open($form_location, array('class' => 'highlight-errors'));

<?= $form_fields ?>

        echo '<div class="text-center">';
        echo anchor($cancel_url, 'Cancel', ['class' => 'button alt']);
        echo form_submit('submit', 'Submit');
        echo '</div>';

        echo form_close();
        <?= $end_tag ?>
    </div>
</div>
