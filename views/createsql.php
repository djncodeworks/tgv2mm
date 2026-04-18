<h1><?= $headline ?></h1>
<h2><?= $error ?? '' ?></h2>
<div class="card">
    <div class="card-heading">
        <h3><?= $headline2 ?></h3>
    </div>
    <div class="card_body">
        <?php
        echo form_open('tgv2mm/submit', ['id' => 'tgv2mm-form']);

        echo form_label('CREATE TABLE SQL:', ['for' => 'gen_sql']);
        echo form_textarea('gen_sql', '', [
            'placeholder' => 'Paste your CREATE TABLE SQL here...',
            'rows' => 10,
            'style' => 'width: 100%;']);
        ?>
            <div class="run-sql-row">
                <?= form_checkbox('run_sql', '1', false, ['id' => 'run_sql']) ?>
                <?= form_label('Also run SQL against the database', ['for' => 'run_sql', 'class' => 'run-sql-label']) ?>
            </div>
            <div class="submit-row">
                <?= form_submit('submit', 'Submit', ['id' => 'tgv2mm-submit']) ?>
            </div>
    </div>
</div>

<style>
    #tgv2mm-submit {
        border: 2px solid black;
        border-radius: 8px;     /* Adjust value for more/less roundness */
        padding: 8px 16px;       /* Optional: space inside the button */
        cursor: pointer;
    }


    .card-heading {
        background-color: #3d719c;
        padding: 8px;
        margin-top: 8px;
        border-radius: 8px;
        border: 3pt solid #000;
        text-align: center;
         color: white;
        text-shadow: 
            -1px -1px 0 #000,  
            1px -1px 0 #000,
            -1px  1px 0 #000,
            1px  1px 0 #000;
    }

    .card_body {
        background-color: rgba(130, 132, 133, 1);
        padding: 0px;
        margin-top: 30px;
        padding-left: 20px;
        padding-right: 10px;
        padding-bottom: 10px;
        border-radius: 8px;
        border: 3pt solid #000;
    }
    
    .radio {
        display: flex;
        justify-content: center; /* horizontally center container */
        margin-top: 0px;
    }

    .radiobtn {
        display: flex;
        flex-direction: column;
        border-radius: 8px;
        border: 3pt solid #000;
        align-items: center; /* center items horizontally */
        gap: 12px;
        width: 300px;
    }

    .radiobtn .row {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .run-sql-row {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-top: 12px;
        margin-bottom: 12px;
    }

    .run-sql-row input[type="checkbox"] {
        width: 20px;
        height: 20px;
        margin: 0;
        cursor: pointer;
        accent-color: #3d719c;
    }

    .run-sql-label {
        font-size: 1.1rem !important;
        color: #fff2a8 !important;
        font-weight: bold;
        cursor: pointer;
        text-shadow: 
            -1px -1px 0 #000,  
            1px -1px 0 #000,
            -1px  1px 0 #000,
            1px  1px 0 #000 !important;
    }

    .submit-row {
        display: flex;
        justify-content: center; /* Center horizontally */
        align-items: center;     /* Center vertically if needed */
        margin-top: -10px;
    }

    .radiobtn input[type="radio"] {
        width: 16px;
        height: 16px;
        margin: 0;
        vertical-align: middle;
    }

    .radiobtn label {
        margin: 0;
        padding: 0;
        font-size: 16px;
        color: black; /* optional if label text color needed */
        display: inline-block;
        width: 250px; /* adjust as needed */
        font-weight: bold; /* optional: make it stand out */
    }

    h3 {
        font-size: 24px;
    }

    label {
        font-size: 1.5rem;      /* Or use 16px / 18px etc. */
        color: white;
        text-shadow: 
            -1px -1px 0 #000,  
            1px -1px 0 #000,
            -1px  1px 0 #000,
            1px  1px 0 #000;
    }
</style>
