<?php

// Require the helper
require_once __DIR__ . '/tgv2mmtemplatehelper.php';

/**
 * tgv2mm (Trongate Module Maker)
 *
 * This module is for generating Trongate modules
 * from one or more SQL CREATE TABLE statements.
 *
 */
class Tgv2mm extends Trongate {

    public function readme(): void {
        $data['headline'] = 'How to Use tgv2mm';
        $data['view_module'] = 'tgv2mm';
        $data['view_file'] = 'readme';
        $this->templates->admin($data);
    }

    /**
     * Renders the tgv2mm homepage with a form for SQL input.
     *
     * @return void
     */
    public function index(): void {
        $data['headline'] = 'Generate Module Maker';
        $data['headline2'] = 'Please enter SQL create statement';
        $data['form_location'] = 'tgv2mm/submit';
        $data['view_module'] = 'tgv2mm';
        $data['view_file'] = 'createsql';

        $this->templates->admin($data);
    }

    /**
     * Handles the submission of the SQL input form.
     * - Detects whether the SQL includes one or multiple CREATE TABLE statements.
     * - Routes to the appropriate generator module accordingly.
     *
     * @return void
     */
    public function submit(): void {
        //$this->trongate_security->make_sure_allowed();

        $action = $_POST['submit'] ?? '';
        $sql = trim(post('gen_sql', true));
    
        if ($action !== 'Submit') {
            $this->index();
            return;
        }

        $statements = $this->model->split_create_statements($sql);

        $count_statements = count($statements);

        if ($count_statements === 0) {
            $data['error'] = 'No valid CREATE TABLE statement found in your SQL.';
            $data['headline'] = 'Generate Module Maker';
            $data['headline2'] = 'Please enter SQL create statement';
            $data['form_location'] = 'tgv2mm/submit';
            $data['view_module'] = 'tgv2mm';
            $data['view_file'] = 'createsql';
            $this->templates->admin($data);
            return;
        }
            
        $results = [];
        foreach ($statements as $statement) {
            $parsed = $this->model->parse_create_table($statement);
            $parsed = $this->model->make_table_names($parsed);
            $parsed = $this->model->add_form_control($parsed);
            $parsed = $this->model->build_validation_rules($parsed);
            $parsed = $this->model->build_form_fields($parsed);

            $results[] = $this->generate_module($parsed);
        }

        // Run SQL against database if the user opted in
        $sql_run_results = null;
        if (post('run_sql', true) === '1') {
            $sql_run_results = $this->model->execute_sql_statements($sql);
        }

            $data = [
                'headline'        => '✅ ' . count($results) . ' Module(s) Generated!',
                'results'         => $results,
                'sql_run_results' => $sql_run_results,
                'view_module'     => 'tgv2mm',
                'view_file'       => 'preview_all',
            ];

            $this->templates->admin($data);
    }

    /**
     * Generates a complete Trongate module from parsed CREATE TABLE info.
     *
     * @param array $parsed The parsed table and fields array from the SQL input.
     * @param string $sql   The original CREATE TABLE SQL string.
     * @return void
     */
    public function generate_module(array $parsed): array {
        // Check permissions
        //$this->trongate_security->make_sure_allowed();
    
        if (empty($parsed['table']) || empty($parsed['fields'])) {
            throw new InvalidArgumentException('Invalid parsed data: table and fields are required.');
        }

        // Generate module components
        $controller_code = $this->build_controller_file($parsed);
        $model_code = $this->build_model_file($parsed);
        $api_code = $this->build_api_code($parsed);
        $create_view = $this->build_create_view_code($parsed);      
        $manage_view = $this->build_manage_view_code($parsed);
        $show_view = $this->build_show_view_code($parsed);
        $not_found_view = $this->build_not_found_view_code($parsed);
        $confirm_delete_view = $this->build_confirm_delete_view_code($parsed);
     

        // Define module paths
        $table_names = $parsed['table_names'];
        $table = $parsed['table_names']['plural_uc_table']; // or just $parsed['table']
        $plural_lc_table = $parsed['table_names']['plural_lc_table'];  // Changed from single to plural
        $module_path = APPPATH . "modules/$plural_lc_table/";
        $assets_path = $module_path . "assets/";
        $controller_path = $module_path;
        $views_path = $module_path . "views/";

        // Write api.json in assets dir.
        if (!is_dir($assets_path)) {
            mkdir($assets_path, 0755, true);
        }
        $json_output = json_encode($api_code, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        file_put_contents($assets_path . 'api.json', $json_output);


        // Write controller and model files
        if (!is_dir($controller_path)) {
            mkdir($controller_path, 0755, true);
        }
        file_put_contents($controller_path . $table . ".php", $controller_code);
        file_put_contents($controller_path . $table . "_model.php", $model_code);

        // Write view files in view directory
        if (!is_dir($views_path)) {
            mkdir($views_path, 0755, true);
        }
        file_put_contents($views_path . "create.php", $create_view);
        file_put_contents($views_path . "manage.php", $manage_view);
        file_put_contents($views_path . "show.php", $show_view);
        file_put_contents($views_path . "not_found.php", $not_found_view);
        file_put_contents($views_path . "confirm_delete.php", $confirm_delete_view);

        // Update admin navigation if missing
        $this->model->inject_nav_item($table_names);

        return [
            'headline'            => "✅ Module '$table' Generated!",
            'table'               => $table,
            'plural_uc_table'     => $table,
            'json_output'         => $json_output,
            'controller_code'     => $controller_code,
            'model_code'          => $model_code,
            'create_view'         => $create_view,
            'manage_view'         => $manage_view,
            'show_view'           => $show_view,
            'not_found_view'      => $not_found_view,
            'confirm_delete_view' => $confirm_delete_view,
        ];

    }

    /**
     * Build the controller PHP file code from parsed SQL data.
     *
     * @param array $parsed Parsed SQL data containing:
     *                      - table_names
     *                      - fields
     *                      - validation_rules
     *
     * @return string Generated controller PHP code.
     */
    public function build_controller_file(array $parsed): string {
        
        // Ensure parsed has everything we need
        if (empty($parsed['table_names']) || empty($parsed['fields']) || !isset($parsed['validation_rules'])) {
            throw new InvalidArgumentException('Parsed array must contain table_names, fields, and validation_rules.');
        }

        // Build the template data array for rendering
        $template_data = [
            'begin_tag'        => "<?php\n",
            'end_tag'          => '?>\n',
            'table_names'      => $parsed['table_names'],        // plural/singular variants
            'fields'           => $parsed['fields'],             // raw fields info
            'validation_rules' => $parsed['validation_rules'],   // string of validation code
        ];

        // Render the controller template
        $template_helper = new tgv2mmtemplatehelper();
        $controller_code = $template_helper->render_template(
            'generated_controller.php',
            $template_data
        );

        $controller_code = str_replace('BEGIN_PHP_TAG', '<?php', $controller_code);
        
        return $controller_code;
    }

    /**
     * Build the generated model file from template
     *
     * Converts parsed SQL table data into a complete model file
     * and returns it as a string.
     *
     * @param array $parsed Parsed table info including table_names and fields
     *
     * @return string Generated model PHP code
     *
     * @throws Exception If the template file is not found
     */
    public function build_model_file(array $parsed): string {
        // Ensure table_names exists
        if (empty($parsed['table_names']) || !is_array($parsed['table_names'])) {
            throw new InvalidArgumentException('Parsed array must contain table_names.');
        }

        // Build template data
        $template_data = [
            'begin_tag'   => "<?php\n",
            'end_tag'     => '?>\n',
            'checkbox_conversions' => $parsed['checkbox_conversions'] ?? '',
            'table'       => $parsed['table'],        // string table name
            'table_names' => $parsed['table_names'],  // plural/singular variants
            'fields'      => $parsed['fields'] ?? [], // optional, for checkbox handling
        ];

        // Render template
        $template_helper = new tgv2mmtemplatehelper();
        $model_code = $template_helper->render_template(
            'generated_model.php',
            $template_data
        );

        $model_code = str_replace('BEGIN_PHP_TAG', '<?php', $model_code);

        return $model_code;
    }

    /**
     * Generate API code from template
     *
     * @param array $parsed Parsed table info including table_names and fields
     * @return string Generated API code as PHP
     *
     * @throws Exception If template file is not found
     */
    public function build_api_code(array $parsed): array {
        $table = $parsed['table_names']['plural_lc_table'];
        
        return [
            "Get" => [
                "url_segments" => "api/get/$table",
                "request_type" => "GET",
                "description" => "Fetch rows from table",
                "enableParams" => true,
                "authorization" => [
                    "roles" => ["admin"]
                ]
            ],
            "Get By Post" => [
                "url_segments" => "api/get/$table",
                "request_type" => "POST",
                "description" => "Fetch rows from table using POST request.",
                "enableParams" => true,
                "authorization" => [
                    "roles" => ["admin"]
                ]
            ],
            "Find One" => [
                "url_segments" => "api/get/$table/{id}",
                "request_type" => "GET",
                "description" => "Fetch one row",
                "required_fields" => [
                    [
                        "name" => "id",
                        "label" => "ID"
                    ]
                ],
                "authorization" => [
                    "roles" => ["admin"]
                ]
            ],
            "Exists" => [
                "url_segments" => "api/exists/$table/{id}",
                "request_type" => "GET",
                "description" => "Check if instance exists",
                "required_fields" => [
                    [
                        "name" => "id",
                        "label" => "ID"
                    ]
                ],
                "authorization" => [
                    "roles" => ["admin"]
                ]
            ],
            "Count" => [
                "url_segments" => "api/count/$table",
                "request_type" => "GET",
                "description" => "Count number of records",
                "enableParams" => true
            ],
            "Count By Post" => [
                "url_segments" => "api/count/$table",
                "request_type" => "POST",
                "description" => "Count number of records using POST request",
                "enableParams" => true,
                "authorization" => [
                    "roles" => ["admin"]
                ]
            ],
            "Create" => [
                "url_segments" => "api/create/$table",
                "request_type" => "POST",
                "description" => "Insert database record",
                "enableParams" => true,
                "authorization" => [
                    "roles" => ["admin"]
                ]
            ],
            "Insert Batch" => [
                "url_segments" => "api/batch/$table",
                "request_type" => "POST",
                "description" => "Insert multiple records",
                "enableParams" => true,
                "authorization" => [
                    "roles" => ["admin"]
                ]
            ],
            "Update" => [
                "url_segments" => "api/update/$table/{id}",
                "request_type" => "PUT",
                "description" => "Update a database record",
                "enableParams" => true,
                "required_fields" => [
                    [
                        "name" => "id",
                        "label" => "ID"
                    ]
                ],
                "authorization" => [
                    "roles" => ["admin"]
                ]
            ],
            "Destroy" => [
                "url_segments" => "api/destroy/$table",
                "request_type" => "DELETE",
                "description" => "Delete row or rows",
                "enableParams" => true,
                "authorization" => [
                    "roles" => ["admin"]
                ]
            ],
            "Delete One" => [
                "url_segments" => "api/delete/$table/{id}",
                "request_type" => "DELETE",
                "description" => "Delete one row",
                "required_fields" => [
                    [
                        "name" => "id",
                        "label" => "ID"
                    ]
                ],
                "authorization" => [
                    "roles" => ["admin"]
                ]
            ]
        ];
    }

    /**
     * Generates the PHP code for the "create" view form using a template.
     *
     * @param array $parsed Parsed table structure with table_names and fields
     * @return string Rendered PHP code for the create view
     *
     * @throws InvalidArgumentException If required keys are missing in $parsed
     */
    public function build_create_view_code(array $parsed): string {
        // Ensure table_names exist
        if (empty($parsed['table_names']) || !is_array($parsed['table_names'])) {
            throw new InvalidArgumentException('Parsed array must contain table_names.');
        }

        // Ensure fields exist
        if (empty($parsed['fields']) || !is_array($parsed['fields'])) {
            throw new InvalidArgumentException('Parsed array must contain fields.');
        }

        // Ensure form fields are built and added to parsed array
    
        $form_fields = $parsed['form_fields'];

        $table_names = $parsed['table_names'];

        // Default headline and form location (can be overridden in controller)
        $headline = '';
        $form_location = '';

        // Build template data array
        $template_data = [
            'headline'         => '<?= $headline ?>',
            'form_location'    => '<?= $form_location ?>',
            'begin_tag'        => "<?php\n",
            'end_tag'          => "?>\n",
            'table'            => $parsed['table'],
            'table_names'      => $table_names,
            'form_fields'      => $form_fields,
            'validation_rules' => $parsed['validation_rules'] ?? '',
        ];

        // Render template using template helper
        $template_helper = new tgv2mmtemplatehelper();
        $create_view_code = $template_helper->render_template('generated_create.php', $template_data);

        return $create_view_code;
    }

    /**
     * Generates the PHP/HTML content for the `manage.php` view using a template.
     *
     * Uses the parsed table data including table names and fields.
     *
     * @param array $parsed Parsed table structure with 'table', 'fields', and 'table_names'
     * @return string Rendered PHP code for the manage view
     */
    public function build_manage_view_code(array $parsed): string {
        $table_names = $parsed['table_names'];

        // Build table headers and cells
        $headers = '';
        $cells   = '';
        $loop_open = "           foreach (\$rows as \$row) {";

    foreach ($parsed['fields'] as $field) {
        $name = $field['name'];

        // Skip fields marked as 'skip'
        if (!empty($field['skip'])) {
            continue;
        }

        $label = $field['label'] ?? ucwords(str_replace('_', ' ', $name));
        $headers .= "            <th>{$label}</th>\n";
        $cells   .= "                <td><?= out(\$row->{$name}) ?></td>\n";
    }
    $headers .= "            <th>Action</th>\n";
    $action_cell = "                <td style=\"text-align: center;\"><?= anchor('{$table_names['plural_lc_table']}/show/' . \$row->id, 'View') ?></td>\n";


        // Template data
        $template_data = [
            'headline' => 'Manage ' . $table_names['plural_uc_table'],
            'table_names' => $table_names,
            'begin_tag'   => "<?php\n",
            'end_tag'     => "?>\n",
            'same_line_begin_tag'   => "<?php",
            'same_line_end_tag'   => "?>",
            'headers'     => $headers,
            'cells'       => $cells,
            'action_cell' => $action_cell,
            'loop_open'   => $loop_open,
        ];

        $template_helper = new tgv2mmtemplatehelper();
        $manage_view_code = $template_helper->render_template('generated_manage.php', $template_data);

        return $manage_view_code;
    }

    /**
     * Generates the PHP/HTML content for the `show.php` view.
     *
     * Builds dynamic detail rows from parsed table fields and renders
     * the final view using the TGMM template helper.
     *
     * @param array $parsed Parsed CREATE TABLE structure
     * @return string Rendered show view PHP/HTML
     */
    private function build_show_view_code(array $parsed): string {
        $table_names = $parsed['table_names'];

        // Build dynamic detail rows
        $detail_rows = '';
        foreach ($parsed['fields'] as $field) {
            $name = $field['name'];

            // Skip fields marked as 'skip'
            if (!empty($field['skip'])) {
                continue;
            }

            $label = $field['label'] ?? ucwords(str_replace('_', ' ', $name));

            $detail_rows .= "            <div class=\"detail-row\">\n";
            $detail_rows .= "                <div class=\"detail-label\">{$label}</div>\n";
            $detail_rows .= "                <div class=\"detail-value\"><?= out(\${$name} ?? '') ?></div>\n";
            $detail_rows .= "            </div>\n\n";
        } // <-- foreach closes here

        $update_id = ""; 
        $back_url = $this->get_back_url();

        // Template data
        $template_data = [
            'headline'      => 'Manage ' . $table_names['single_uc_table'],
            'table_names'   => $table_names,
            'detail_rows'   => $detail_rows,
            'update_id'     => $update_id, 
            'back_url'      => $back_url,
            'back_link'     => "            <?= anchor(\$back_url, 'Back', array('class' => 'button alt')) ?>\n",
            'edit_link'     => "            <?= anchor(BASE_URL . '" . $table_names['plural_lc_table'] . "/create/' . \$update_id, 'Edit', array('class' => 'button')) ?>\n",
            'delete_link'   => "            <?= anchor('" . $table_names['plural_lc_table'] . "/confirm_delete/' . \$update_id, 'Delete', array('class' => 'button danger')) ?>\n",        'begin_tag'     => "<?php\n",
            'end_tag'       => "?>\n",
            'same_line_begin_tag' => "<?php",
            'same_line_end_tag'   => "?>",
        ];

        $template_helper = new tgv2mmtemplatehelper();
        $show_view_code  = $template_helper->render_template(
            'generated_show.php',
            $template_data
        );

        return $show_view_code;
    }

    /**
     * Builds the 'not found' view code.
     *
     * @return string The complete PHP view code for the not found page.
     */
    public function build_not_found_view_code(array $parsed): string {

        $table_names = $parsed['table_names'];
        $message ='';
        $headline = '';

        // Template data
        $template_data = [
            'headline' => '<?= $headline ?>',
            'message' => '$message',
            'back_label' => 'Go Back',
            'anchor' => '<?= anchor($back_url, $back_label, array(\'class\' => \'button alt\')) ?>',
        ];

        $template_helper = new tgv2mmtemplatehelper();
        $not_found_view = $template_helper->render_template('generated_not_found.php', $template_data);
        
        return $not_found_view;
    }
    
    /**
     * Builds the 'confirm delete' view code.
     *
     * @param array $parsed The parsed table data.
     * @return string The complete PHP view code for the delete confirmation page.
     */
    public function build_confirm_delete_view_code(array $parsed): string {
        $table_names = $parsed['table_names'];
        $form_code = '';
        // Template data
        $template_data = [
            'headline' => 'Are You Sure?',
            'card_heading' => 'Confirm Delete',
            'form_code' => '            <?php
            echo form_open($form_location);
                    echo form_hidden(\'update_id\', $update_id);
                    echo anchor(\'' . $table_names['plural_lc_table'] . '/create/\'.$update_id, \'Cancel\', array(\'class\' => \'button alt\'));
                    echo form_submit(\'submit\', \'Delete Now\', array(\'class\' => \'danger\'));
            echo form_close();
            ?>' . "\n",
            'message' => 'You are about to delete a ' . $table_names['single_lc_table'] . ' record. This cannot be undone.',
            'cancel_anchor' => '<?= anchor(\'' . $table_names['plural_lc_table'] . '/create/\'.$update_id, \'Cancel\', array(\'class\' => \'button alt\')) ?>',
        ];

        $template_helper = new tgv2mmtemplatehelper();
        $confirm_delete_view = $template_helper->render_template('generated_confirm_delete.php', $template_data);
        
        return $confirm_delete_view;
    }
 
    /**
     * Determine appropriate back URL for navigation
     * 
     * Uses previous URL if it was the manage page, otherwise defaults to manage.
     * 
     * @return string URL for back button
     */
    private function get_back_url(): string {
        $previous_url = previous_url();
        if ($previous_url !== '' && strpos($previous_url, BASE_URL . 'tasks/manage') === 0) {
            return $previous_url;
        }
        return BASE_URL;
    }

}