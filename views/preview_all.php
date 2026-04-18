<h1><?= $headline ?></h1>

<?php if (!empty($sql_run_results)): ?>
<div class="sql-run-results">
    <h2>🗄️ Database SQL Results</h2>
    <?php foreach ($sql_run_results as $i => $result): ?>
        <?php if ($result['success']): ?>
            <div class="sql-result sql-ok">
                <span class="sql-badge ok">✅ OK</span>
                <code><?= htmlspecialchars(mb_strimwidth($result['sql'], 0, 120, '…')) ?></code>
            </div>
        <?php else: ?>
            <div class="sql-result sql-fail">
                <span class="sql-badge fail">❌ Failed</span>
                <code><?= htmlspecialchars(mb_strimwidth($result['sql'], 0, 120, '…')) ?></code>
                <p class="sql-error"><?= htmlspecialchars($result['error']) ?></p>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

<style>
    .sql-run-results {
        background: #f0f8ff;
        border: 2px solid #3d719c;
        border-radius: 10px;
        padding: 16px 20px;
        margin-bottom: 24px;
    }
    .sql-run-results h2 { margin-top: 0; }
    .sql-result {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        padding: 8px 10px;
        border-radius: 6px;
        margin-bottom: 8px;
        font-size: 0.9rem;
    }
    .sql-ok  { background: #e6f9ec; border: 1px solid #5cb85c; }
    .sql-fail { background: #fdecea; border: 1px solid #d9534f; }
    .sql-badge {
        font-weight: bold;
        white-space: nowrap;
    }
    .sql-result code {
        font-family: monospace;
        word-break: break-all;
    }
    .sql-error {
        width: 100%;
        margin: 4px 0 0 0;
        color: #a94442;
        font-weight: bold;
    }
</style>
<?php endif; ?>

<?php foreach ($results as $result): ?>
<h2>✅ Module '<?= $result['table'] ?>' Generated!</h2>

<h3>Controller</h3>
<pre style="background: #f9f9f9; border: 1px solid #ccc; padding: 1em; overflow-x: auto;">
<?= htmlspecialchars($result['controller_code']) ?>
</pre>

<h3>Model</h3>
<pre style="background: #f9f9f9; border: 1px solid #ccc; padding: 1em; overflow-x: auto;">
<?= htmlspecialchars($result['model_code']) ?>
</pre>

<h3>api.json</h3>
<pre style="background: #f9f9f9; border: 1px solid #ccc; padding: 1em; overflow-x: auto;">
<?= $result['json_output'] ?>
</pre>

<h3>create.php</h3>
<pre style="background: #f9f9f9; border: 1px solid #ccc; padding: 1em; overflow-x: auto;">
<?= htmlspecialchars($result['create_view']) ?>
</pre>

<h3>manage.php</h3>
<pre style="background: #f9f9f9; border: 1px solid #ccc; padding: 1em; overflow-x: auto;">
<?= htmlspecialchars($result['manage_view']) ?>
</pre>

<h3>show.php</h3>
<pre style="background: #f9f9f9; border: 1px solid #ccc; padding: 1em; overflow-x: auto;">
<?= htmlspecialchars($result['show_view']) ?>
</pre>

<h3>not_found.php</h3>
<pre style="background: #f9f9f9; border: 1px solid #ccc; padding: 1em; overflow-x: auto;">
<?= htmlspecialchars($result['not_found_view']) ?>
</pre>

<h3>confirm_delete.php</h3>
<pre style="background: #f9f9f9; border: 1px solid #ccc; padding: 1em; overflow-x: auto;">
<?= htmlspecialchars($result['confirm_delete_view']) ?>
</pre>

<hr>
<?php endforeach; ?>

<p><?= anchor('tgv2mm', '← Back to Generator', ['class' => 'button alt']) ?></p>