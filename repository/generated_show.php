<h1><?= out($headline) ?></h1>
<?= flashdata() ?>
<div class="card">
    <div class="card-heading">
        <?= out($table_names['single_uc_table']) ?> Details
    </div>
    <div class="card-body">
        <div class="text-right mb-3">
<?= $back_link ?>
<?= $edit_link ?>
<?= $delete_link ?>
        </div>
        <div class="detail-grid">
<?= $detail_rows ?>
            <div class="detail-block">

            </div>
        </div>
    </div>
</div>
