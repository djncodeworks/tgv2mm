<h1><?= $headline ?></h1>

<div class="doc-section">
  <span class="highlight-box">Step 1: Prepare your SQL</span>
  <ul class="description">
    <li>Write one or more valid CREATE TABLE SQL statements.</li>
    <li>Each statement should begin with CREATE TABLE `tablename` (...) ending after the alter table statements.</li>
  </ul>
    <ul class="description">
    <li>IMPORTANT id must be: id   Not like: employee_id.</li>
  </ul>
  <div class="code-block">
    CREATE TABLE `employees` (<br>
    &nbsp;&nbsp;`id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,<br>
    &nbsp;&nbsp;`name` varchar(100) NOT NULL,<br>
    &nbsp;&nbsp;`email` varchar(100),<br>
    &nbsp;&nbsp;`created_at` datetime DEFAULT CURRENT_TIMESTAMP,<br>
    &nbsp;&nbsp;`updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP<br>
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
  </div>
</div>

<div class="doc-section">
  <span class="highlight-box">Step 2: Paste into TGv2MM</span>
  <ul class="description">
    <li>Open the TGv2MM interface by navigating to localhost/your-app/TGv2MM/index.</li>
    <li>Paste your SQL into the textarea.</li>
  </ul>
</div>

<div class="doc-section">
  <span class="highlight-box">Step 3: Click the Submit</span>
  <ul class="description">
    <li>The TGv2MM generates the module code.</li>
  </ul>
</div>

<div class="doc-section">
  <span class="highlight-box">Step 4: Output - Module Generation</span>
  <ul class="description">
    <li>Each module — one for each CREATE TABLE — generates:</li>
    <li>Assets folder assets/api/your_module.json file.</li>
    <li>Controllers folder controllers/your_module.php with full CRUD methods.</li>
    <li>Views folder views/create.php, manage.php, show.php.</li>
  </ul>
</div>

<div class="doc-section">
  <span class="highlight-box">Step 5: Review and Modify</span>
  <ul class="description">
    <li>Review your generated module.</li>
    <li>Please check your Create form inputs and validation.</li>
    <li>TGv2MM gives you a strong head start!</li>
  </ul>
</div>
<div class="start">
  <a href="TGv2MM/" class="TGv2MM-button">Click to Start the Trongate Module Maker</a>
</div>
<style>
  .highlight-box {
    display: inline-block;
    background-color: #346688ff;
    color: black;
    padding: 6px 12px;
    border-radius: 8px;
    border: 3px solid #000;
    margin-bottom: 10px;
    color: #fff;
    -webkit-text-stroke: 1px black;
    font-weight: bold;
    font-size: large;
  }

  .doc-section {
    background-color: #b8bfc4ff;
    border: 3px solid #000;
    border-radius: 12px;
    padding: 20px 20px 20px 40px;
    margin-bottom: 24px;
    line-height: 1.6;
  }

  .doc-section ul.description {
    background-color: #cfe9fcff;
    border: 3px solid #000;
    border-radius: 12px;
    padding-left: 100px;
    margin: 8px 0;
    font-weight: bold;
    list-style-type: disc;
  }

  code {
    background-color: #f0f0f0;
    padding: 2px 6px;
    border-radius: 4px;
    font-family: monospace;
  }

  .code-block {
    background-color: #f8f9fa;
    border: 2px solid #000;
    padding: 20px;
    padding-left: 150px;
    border-radius: 8px;
    width: 60%;
    font-family: monospace;
    overflow-x: auto;
    margin: 0 auto; /* This centers the block horizontally */
  }

  .start {
    text-align: center;
    -webkit-text-stroke: 1px black; 
    margin-top: 30px;
    margin-bottom: 30px;
  }

    .TGv2MM-button {
    background-color: #0b6a26ff;
    color: #fff;
    border: 3px solid #000;
    padding: 12px 24px;
    font-size: 20px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: bold;
    font-size: 30px;
    transition: background-color 0.3s, transform 0.2s;
  }

  .TGv2MM-button:hover {
    background-color: #4cc781ff;
    transform: scale(1.05);
  }

</style>
