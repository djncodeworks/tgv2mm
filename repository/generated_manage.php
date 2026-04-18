<h1><?= $headline ?></h1>

  


<?= $begin_tag ?>
flashdata();
echo "<p>\n" .anchor('<?= $table_names['plural_lc_table'] ?>/create', 'Create New <?= $table_names['single_uc_table'] ?> Record' , ["class" => "button alt"]). "</p>\n";
if (empty($rows)) {
    echo '<p>There are currently no records to display.</p>';
    return;
}
echo Modules::run('pagination/display', $pagination_data);
<?= $end_tag ?>

<table>
    <thead>
        <tr>
<?= $headers ?>
        </tr>
    </thead>

    <tbody>
        <?= $same_line_begin_tag ?> 
<?= $loop_open ?><?= $same_line_end_tag ?> 
            <tr>   
<?= $cells ?>
<?= $action_cell ?>    
            </tr>
    <?= $same_line_begin_tag ?> } <?= $end_tag ?>
    </tbody>
</table>
