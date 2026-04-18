<?php
    /**
     * tgv2mm Model - Handles data operations for task records
     * 
     * Demonstrates proper data conversion patterns, especially for checkboxes,
     * and separation of concerns between database operations and presentation logic.
     */
    class Tgv2mm_model extends Model {

    /**
     * Splits a raw SQL dump into individual CREATE TABLE statements.
     *
     * Handles full phpMyAdmin-style SQL dumps by extracting only the
     * CREATE TABLE statements and discarding everything else including
     * ALTER TABLE, SET, COMMIT, and conditional comments.
     *
     * Each returned statement has ENGINE, CHARSET, and COLLATE clauses
     * stripped, leaving a clean CREATE TABLE block ready for parsing.
     *
     * @param string $sql Raw SQL input potentially containing multiple
     *                    CREATE TABLE statements and other SQL noise.
     *
     * @return array<int, string> Array of cleaned CREATE TABLE statements,
     *                            one per table, ready for parse_create_table().
     */
    public function split_create_statements(string $sql): array {
        // Normalize whitespace
        $sql = preg_replace('/\s+/', ' ', $sql);
  
        // Split on semicolons
        $raw_statements = explode(';', $sql);

        // Keep only CREATE TABLE statements
        $statements = array_filter($raw_statements, function(string $statement): bool {
            return stripos(trim($statement), 'CREATE TABLE') !== false;
        });
        // Clean each statement
        $statements = array_map(function(string $statement): string {
            // Remove everything before CREATE TABLE
            $pos = stripos($statement, 'CREATE TABLE');
            if ($pos !== false) {
                $statement = substr($statement, $pos);
            }
            // Remove ENGINE=..., CHARSET=..., COLLATE=... to end
            $statement = preg_replace('/\)\s*[^)]*$/i', ')', $statement);
            return trim($statement);
        }, $statements);

        return array_values($statements);
    }

    /**
     * Add standardized table name variants to the parsed SQL data.
     *
     * Generates plural and singular table name variations (lowercase and
     * ucfirst formats) and stores them under a dedicated `table_names` key.
     *
     * Example:
     * $parsed['table'] = 'employees';
     *
     * Resulting structure:
     * $parsed['table_names'] = [
     *     'plural_lc_table'  => 'employees',
     *     'plural_uc_table'  => 'Employees',
     *     'single_lc_table'  => 'employee',
     *     'single_uc_table'  => 'Employee',
     * ];
     *
     * @param array<string, mixed> $parsed Parsed SQL data containing at least a 'table' key.
     *
     * @return array<string, mixed> Modified parsed array including 'table_names'.
     *
     * @throws InvalidArgumentException If table name is missing or invalid.
     */
    public function make_table_names(array $parsed): array {
        if (empty($parsed['table']) || !is_string($parsed['table'])) {
            throw new InvalidArgumentException(
                'Parsed array must contain a valid table name string.'
            );
        }

        $plural_lc_table = strtolower($parsed['table']);
        $plural_uc_table = ucfirst($plural_lc_table);

        $single_lc_table = str_ends_with($plural_lc_table, 's')
            ? substr($plural_lc_table, 0, -1)
            : $plural_lc_table;
        $single_uc_table = ucfirst($single_lc_table);

        $parsed['table_names'] = [
            'plural_lc_table'  => $plural_lc_table,
            'plural_uc_table'  => $plural_uc_table,
            'single_lc_table'  => $single_lc_table,
            'single_uc_table'  => $single_uc_table,
        ];

        return $parsed;
    }

    /**
     * Parses a CREATE TABLE SQL statement into a normalized structure
     * suitable for TGMM module generation.
     *
     * - Extracts table name
     * - Parses column definitions
     * - Normalizes MySQL data types
     * - Uses convention: `id` is the primary key
     * - Ignores keys, indexes, constraints, and ALTER TABLE statements
     *
     * @param string $statement A single CREATE TABLE SQL statement.
     * @return array{
     *     table: string,
     *     fields: array<int, array{
     *         name: string,
     *         type: string,
     *         raw_type: string,
     *         length: int|null,
     *         scale: int|null,
     *         not_null: bool,
     *         auto_increment: bool,
     *         default: string|null,
     *         primary_key: bool
     *     }>
     * }
     *
     * @throws Exception If no valid fields are parsed.
     */
    public function parse_create_table(string $statement): array {
        // Known MySQL / MariaDB data types for normalization
        $known_types = [
            'TINYINT', 'SMALLINT', 'MEDIUMINT', 'INT', 'INTEGER', 'BIGINT',
            'DECIMAL', 'NUMERIC', 'FLOAT', 'DOUBLE', 'BIT',
            'CHAR', 'VARCHAR', 'TINYTEXT', 'TEXT', 'MEDIUMTEXT', 'LONGTEXT',
            'BINARY', 'VARBINARY', 'TINYBLOB', 'BLOB', 'MEDIUMBLOB', 'LONGBLOB',
            'ENUM', 'SET',
            'DATE', 'DATETIME', 'TIMESTAMP', 'TIME', 'YEAR',
            'JSON'
        ];

        // Normalize whitespace
        $statement = trim(preg_replace('/\s+/', ' ', $statement));

        // Extract table name
        if (!preg_match('/CREATE\s+TABLE\s+`?(\w+)`?\s*\(/i', $statement, $matches)) {
            throw new Exception('Invalid CREATE TABLE statement.');
        }

        $table = strtolower($matches[1]);
        $fields = [];

        // Extract column block (handles nested parentheses)
        $start = strpos($statement, '(');
        $open = 1;
        $end = $start;

        while ($open > 0 && $end < strlen($statement) - 1) {
            $end++;
            if ($statement[$end] === '(') {
                $open++;
            } elseif ($statement[$end] === ')') {
                $open--;
            }
        }

        $columns_str = substr($statement, $start + 1, $end - $start - 1);

        // Split columns safely (ignore commas inside parentheses)
        $lines = preg_split('/,(?![^\(]*\))/', $columns_str);

        foreach ($lines as $line) {
            $line = trim($line);

            // Skip constraints, keys, indexes
            if (preg_match('/^(PRIMARY KEY|UNIQUE|KEY|INDEX|CONSTRAINT|FOREIGN KEY|CHECK|FULLTEXT|SPATIAL)/i', $line)) {
                continue;
            }

            // Match column definition
            if (!preg_match('/^`?(\w+)`?\s+([a-zA-Z0-9_\(\),\'"]+)(.*)$/i', $line, $matches)) {
                continue;
            }

            $name = strtolower($matches[1]);
            $raw_type = strtoupper($matches[2]);
            $rest = strtoupper($matches[3]);

            // Normalize base type
            $base_type = preg_match('/^([A-Z]+)/', $raw_type, $t)
                ? $t[1]
                : $raw_type;

            $type = in_array($base_type, $known_types, true)
                ? $base_type
                : 'UNKNOWN';

            // Length / scale
            $length = null;
            $scale = null;
            if (preg_match('/\((\d+)(?:,(\d+))?\)/', $raw_type, $lm)) {
                $length = (int) $lm[1];
                if (isset($lm[2])) {
                    $scale = (int) $lm[2];
                }
            }

            // Convention-based primary key detection
            $is_primary = ($name === 'id');

            // Flags
            $not_null = $is_primary || strpos($rest, 'NOT NULL') !== false;
            $auto_increment = $is_primary || strpos($rest, 'AUTO_INCREMENT') !== false;

            // Default value
            $default = null;
            if (!$is_primary && preg_match('/DEFAULT\s+([^\s]+)/i', $rest, $dm)) {
                $value = trim($dm[1], "'\"");
                $default = (strtoupper($value) === 'NULL') ? null : $value;
            }

            $fields[] = [
                'name'           => $name,
                'type'           => $type,
                'raw_type'       => $raw_type,
                'length'         => $length,
                'scale'          => $scale,
                'not_null'       => $not_null,
                'auto_increment' => $auto_increment,
                'default'        => $default,
                'primary_key'    => $is_primary,
            ];
        }

        if (empty($fields)) {
            throw new Exception('No valid fields parsed from CREATE TABLE statement.');
        }

        return [
            'table'  => $table,
            'fields' => $fields,
        ];
    }

    /**
     * Adds form control metadata to parsed CREATE TABLE data.
     *
     * This method enriches each field with UI-related information used
     * during view generation. For the beta version:
     * - The primary `id` field is skipped and marked as hidden.
     * - All other fields default to `form_input`.
     *
     * @param array $parsed Parsed CREATE TABLE structure.
     *                      Expected keys:
     *                      - table (string)
     *                      - fields (array)
     *
     * @return array The parsed structure with added form_control, label, and skip keys.
     */
    public function add_form_control(array $parsed): array {

        if (!isset($parsed['fields']) || !is_array($parsed['fields'])) {
            return $parsed;
        }

        foreach ($parsed['fields'] as $index => $field) {

            // Skip primary id field
            if (($field['name'] ?? '') === 'id') {
                $parsed['fields'][$index]['skip'] = true;
                $parsed['fields'][$index]['form_control'] = 'form_hidden';
                $parsed['fields'][$index]['label'] = 'Id';
                continue;
            }

            // Default form control for beta
            $parsed['fields'][$index]['form_control'] = 'form_input';
            $parsed['fields'][$index]['skip'] = false;

            // Generate a human-readable label
            $parsed['fields'][$index]['label'] = ucwords(
                str_replace('_', ' ', (string) $field['name'])
            );
        }

        return $parsed;
    }



    /**
 * Build validation rules for controller submit() method
 * and store them in the parsed array.
 *
 * Loops through parsed fields and generates `$this->validation->set_rules()`
 * calls for each field, based on type, length, required status, etc.
 * System-managed fields such as `created_at` and `updated_at` are skipped
 * automatically.
 *
 * @param array $parsed Parsed SQL data with 'fields' key.
 *
 * @return array Parsed SQL data with 'validation_rules' key added.
 */
public function build_validation_rules(array $parsed): array {
    // Start with empty string
    $validation_rules = '';

    // Fields that are managed by the system and should never be validated
    $skip_fields = ['created_at', 'updated_at'];

    // Ensure 'fields' exists and is an array
    if (!empty($parsed['fields']) && is_array($parsed['fields'])) {

        foreach ($parsed['fields'] as $field) {

            // Skip invalid or incomplete field definitions
            if (!is_array($field) || empty($field['name']) || empty($field['type'])) {
                continue;
            }

            // Skip if marked as skip
            if (!empty($field['skip'])) {
                continue;
            }

            $name  = $field['name'];
            $type  = strtolower($field['type']);
            $label = $field['label'] ?? ucwords(str_replace('_', ' ', $name));

            // Skip system-managed timestamp fields
            if (in_array($name, $skip_fields)) {
                continue;
            }

            $rule_parts = [];

            // Required
            if (!empty($field['not_null'])) {
                $rule_parts[] = 'required';
            }

            // Type-based rules
            switch ($type) {
                case 'int':
                case 'bigint':
                    $rule_parts[] = 'integer';
                    break;

                case 'decimal':
                case 'float':
                case 'double':
                    $rule_parts[] = 'numeric';
                    break;

                case 'date':
                    $rule_parts[] = 'valid_date';
                    break;

                case 'datetime':
                case 'timestamp':
                    $rule_parts[] = 'valid_datetime_local';
                    break;

                default:
                    // Strings
                    if (!empty($field['length'])) {
                        $rule_parts[] = 'min_length[1]';
                        $rule_parts[] = 'max_length[' . $field['length'] . ']';
                    }
            }

            // Email heuristic
            if (str_contains($name, 'email')) {
                $rule_parts[] = 'valid_email';
            }

            // Combine rules
            $rule_string = implode('|', $rule_parts);

            // Append to generated code string
            $validation_rules .= "        \$this->validation->set_rules('{$name}', '{$label}', '{$rule_string}');\n";
        }
    }

    // Store validation rules directly in parsed array
    $parsed['validation_rules'] = $validation_rules;

    return $parsed;
}

    /**
     * Builds PHP form field code for create/edit views.
     *
     * Iterates over parsed table fields and generates PHP echo statements
     * for Trongate form helpers (inputs, textareas, checkboxes).
     *
     * Audit and system fields (id, created_at, updated_at) are automatically
     * excluded to allow the database to manage them via defaults.
     *
     * Field handling rules:
     * - Integer / numeric types           → number input
     * - date                              → date input
     * - datetime / timestamp              → skipped (audit fields)
     * - Boolean-like fields               → checkbox
     * - Text or long varchar (>255 chars) → textarea
     * - Email / URL / password            → specialized input types
     *
     * @param array<string, mixed> $parsed Parsed table metadata; must contain a 'fields' key
     *
     * @return array<string, mixed> Updated parsed array with 'form_fields' key
     */
    public function build_form_fields(array $parsed): array {
        $form_fields = '';

        // Validate fields input
        if (empty($parsed['fields']) || !is_array($parsed['fields'])) {
            $parsed['form_fields'] = '';
            return $parsed;
        }

        // Fields that should never appear in forms
        $excluded_fields = [
            'created_at',
            'updated_at',
        ];

        foreach ($parsed['fields'] as $field) {
            // Skip explicitly skipped fields
            if (!empty($field['skip'])) {
                continue;
            }

            $name      = (string) ($field['name'] ?? '');
            $type      = strtolower((string) ($field['type'] ?? ''));
            $maxlength = $field['length'] ?? null;
            $label     = $field['label']
                ?? ucwords(str_replace('_', ' ', $name));

            // Skip audit/system fields
            if (in_array($name, $excluded_fields, true)) {
                continue;
            }

            // Determine input behavior
            $input_type   = 'text';
    
            $use_textarea = false;

            if (in_array($type, ['int', 'bigint', 'decimal', 'float', 'double'], true)) {
                $input_type = 'number';
            } elseif ($type === 'date') {
                $input_type = 'date';
            } elseif ($type === 'time') {
                $input_type = 'time';
            } elseif (in_array($type, ['datetime', 'timestamp'], true)) {
                $input_type = 'datetime-local';
            } elseif ($type === 'tinyint' && $field['length'] === 1) {
                $input_type = 'checkbox';
            } elseif (str_contains($name, 'email')) {
                $input_type = 'email';
            } elseif (str_contains($name, 'password')) {
                $input_type = 'password';
            } elseif (str_contains($name, 'url')) {
                $input_type = 'url';
            } elseif ($type === 'text' || ($maxlength !== null && $maxlength > 255)) {
                $use_textarea = true;
            }

            // Generate field markup
            if ($input_type === 'checkbox') {
                $form_fields .= "        echo form_label('{$label}');\n";
                $form_fields .= "        echo form_checkbox('{$name}', 1, isset(\${$name}) && \${$name});\n\n";
                continue;
            }

            if ($use_textarea) {
                $form_fields .= "        echo form_label('{$label}');\n";
                $form_fields .= "        echo form_textarea('{$name}', isset(\${$name}) ? \${$name} : '', ['placeholder' => 'Enter {$label}']);\n\n";
                continue;
            }

            if ($input_type === 'date') {
                $form_fields .= "        echo form_label('{$label}');\n";
                $form_fields .= "        echo form_date('{$name}', isset(\${$name}) ? \${$name} : '');\n\n";
                continue;
            }

            if ($input_type === 'time') {
                $form_fields .= "        echo form_label('{$label}');\n";
                $form_fields .= "        echo form_time('{$name}', isset(\${$name}) ? \${$name} : '');\n\n";
                continue;
            }
            if ($input_type === 'datetime-local') {
                $form_fields .= "        echo form_label('{$label}');\n";
                $form_fields .= "        echo form_datetime_local('{$name}', isset(\${$name}) ? \${$name} : '');\n\n";
                continue;
            }

            if ($input_type === 'email') {
                $form_fields .= "        echo form_label('{$label}');\n";
                $form_fields .= "        echo form_email('{$name}', isset(\${$name}) ? \${$name} : '');\n\n";
                continue;
            }

            if ($input_type === 'password') {
                $form_fields .= "        echo form_label('{$label}');\n";
                $form_fields .= "        echo form_password('{$name}', '', ['placeholder' => 'Enter {$label}']);\n\n";
                continue;
            }


            

            // Standard input field
            $attributes = [
                'placeholder' => 'Enter ' . $label,
            ];

            if ($maxlength !== null) {
                $attributes['maxlength'] = (string) $maxlength;
            }

            if ($input_type !== 'text') {
                $attributes['type'] = $input_type;
            }

            $attr_parts = [];
            foreach ($attributes as $key => $value) {
                $attr_parts[] = "'{$key}' => '{$value}'";
            }

            $attr_string = implode(', ', $attr_parts);

            $form_fields .= "        echo form_label('{$label}');\n";
            $form_fields .= "        echo form_input('{$name}', isset(\${$name}) ? \${$name} : '', array({$attr_string}));\n\n";
        }

        $checkbox_conversions = '';
            foreach ($parsed['fields'] as $field) {
                if (strtolower($field['type']) === 'tinyint' && $field['length'] === 1) {
                    $name = $field['name'];
                    $checkbox_conversions .= "        if (isset(\$data['{$name}'])) {\n";
                    $checkbox_conversions .= "            \$data['{$name}'] = (bool) \$data['{$name}'];\n";
                    $checkbox_conversions .= "        }\n";
                }
            }

        $parsed['checkbox_conversions'] = $checkbox_conversions;

        $parsed['form_fields'] = $form_fields;

        return $parsed;
    }


    /**
     * Injects a navigation item into the admin template for the generated module.
     *
     * Inserts a new nav item into two nav menus:
     * - Sidebar nav      (<ul class="side-nav-menu">)
     * - Mobile slide nav (<ul class="slide-nav-list">)
     * Skips injection if the nav item already exists or if the admin template
     * file cannot be found.
     *
     * @param array $table_names Array of table name variants containing:
     *                           - plural_lc_table: lowercase plural (e.g. 'colors')
     *                           - single_uc_table: ucfirst singular (e.g. 'Color')
     * @return void
     */
    public function inject_nav_item(array $table_names): void {
        $admin_template_path = APPPATH . 'modules/templates/views/admin.php';

        if (!file_exists($admin_template_path)) {
            return;
        }

        $content = file_get_contents($admin_template_path);
        $pluraluc  = $table_names['plural_uc_table'];
        $plurallc  = $table_names['plural_lc_table'];
        // Don't add if already exists
        if (strpos($content, "$pluraluc/manage") !== false) {
            return;
        }

        // --- Sidebar: inject into <ul class="side-nav-menu"> (anchor to </aside> to avoid overreaching) ---
        $side_nav_item = '            <li><a href="' . $plurallc . '/manage">Manage ' . $pluraluc . '</a></li>' . "\n";
        $content = preg_replace_callback(
            '/(<ul\s+class="side-nav-menu">.*)\s*<\/ul>(\s*<\/nav>\s*<\/aside>)/s',
            function(array $matches) use ($side_nav_item): string {
                return $matches[1] . $side_nav_item . '        </ul>' . $matches[2];
            },
            $content,
            1
        );

        // --- Mobile slide nav: inject into <ul class="slide-nav-list"> ---
        $mobile_nav_item = '    <li><a href="' . $plurallc . '/manage">Manage ' . $pluraluc . '</a></li>' . "\n";
        $content = preg_replace_callback(
            '/(<ul\s+class="slide-nav-list">(?:.*?\n)*?)\s*<\/ul>/s',
            function(array $matches) use ($mobile_nav_item): string {
                return $matches[1] . $mobile_nav_item . '  </ul>';
            },
            $content,
            1
        );

        file_put_contents($admin_template_path, $content);
    }

    /**
     * Execute one or more SQL statements directly against the database.
     *
     * Splits a raw SQL dump on semicolons, skips blank entries, and runs
     * each statement individually. Returns a result array per statement
     * with 'sql', 'success', and optionally 'error' keys.
     *
     * @param string $sql Raw SQL (may contain multiple statements).
     * @return array<int, array{sql: string, success: bool, error?: string}>
     */
    public function execute_sql_statements(string $sql): array {
        $results = [];

        // Split on semicolons; trim each part; skip blanks
        $statements = array_filter(
            array_map('trim', explode(';', $sql)),
            fn(string $s): bool => $s !== ''
        );

        foreach ($statements as $statement) {
            try {
                $this->db->query($statement);
                $results[] = ['sql' => $statement, 'success' => true];
            } catch (Throwable $e) {
                $results[] = [
                    'sql'     => $statement,
                    'success' => false,
                    'error'   => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

}