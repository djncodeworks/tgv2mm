BEGIN_PHP_TAG

/**
 * <?= $table_names['plural_uc_table'] ?> Model - Handles data operations for <?= $table_names['single_lc_table'] ?> records
 * 
 * Demonstrates proper data conversion patterns, especially for checkboxes,
 * and separation of concerns between database operations and presentation logic.
 */
class <?= $table_names['plural_uc_table'] ?>_model extends Model {

    private string $table_name = '<?= $table_names['plural_lc_table'] ?>';

    /**
     * Find a single record based on a column value.
     *
     * @param string $column The column name to match
     * @param mixed  $value  The value to match
     * @return object|false
     */
    private function find_one(string $column, $value): object|false {
        $sql = 'SELECT * FROM '.$this->table_name.' WHERE '.$column.' = :'.$column.' LIMIT 1';
        $params = [$column => $value];
        $rows = $this->db->query_bind($sql, $params, 'object');
        return !empty($rows) ? $rows[0] : false;
    }

    /**
     * Find a record by id.
     *
     * @param int $id value
     * @return object|false
     */
    public function find_by_id(int $id): object|false {
        return $this->find_one('id', $id);
    }

    /**
     * Fetch paginated records.
     *
     * @param int $limit
     * @param int $offset
     * @return array<object>
     */
    public function fetch_records(int $limit, int $offset): array {
        $rows_to_return = (int) $limit;
        $rows_to_skip = (int) $offset;

        $sql = 'SELECT * FROM '.$this->table_name.'
                ORDER BY id
                LIMIT '.(int) $limit.' OFFSET '.(int) $offset;

        return $this->db->query($sql, 'object');
    }

    /**
     * Get form-ready data based on context.
     *
     * Determines whether to return existing record data (for editing)
     * or POST data/default values (for new forms or validation errors).
     * This is the main method called by controller's create() method.
     * 
     * @param int $update_id
     * @return array|false
     */
    public function get_form_data(int $update_id = 0): array|false {
        if ($update_id > 0 && REQUEST_TYPE === 'GET') {
            return $this->get_data_for_edit($update_id);
        }

        return $this->get_data_from_post_or_defaults();
    }

    /**
     * Get existing record data for editing.
     *
     * Fetches a single record from database and prepares it for form display.
     * Key conversion: database integer (0/1) → boolean for checkbox.
     * 
     * @param int $update_id
     * @return array|false
     */
    public function get_data_for_edit(int $update_id): array|false {
        $record = $this->find_by_id($update_id);

        if ($record === false) {
            return false;
        }

        $data = (array) $record;

        // Convert database 0/1 to boolean for checkbox display
<?= $checkbox_conversions ?>

        return $data;
    }

    /**
     * Get form data from POST or defaults.
     *
     * Used for new forms or when redisplaying form after validation errors.
     * Converts checkbox POST data to boolean for view display.
     * 
     * @return array
     */
    private function get_data_from_post_or_defaults(): array {
        $data = [];

<?php foreach ($fields as $field): ?>
        $data['<?= $field['name'] ?>'] = post('<?= $field['name'] ?>', true) ?? '';
<?php endforeach; ?>

        return $data;
    }

    /**
     * Prepare POST data for database storage.
     *
     * @return array
     */
    public function get_post_data_for_database(): array {
        $data = [];

<?php foreach ($fields as $field): ?>
<?php
$type = strtolower($field['type']);
$cast = ($type === 'tinyint' || $type === 'int' || $type === 'bigint') ? '(int)' : '';
?>
        $data['<?= $field['name'] ?>'] = <?= $cast ?> post('<?= $field['name'] ?>', true);
<?php endforeach; ?>

        return $data;
    }

    /**
     * Count all records.
     *
     * @return int
     */
    public function count_all(): int {
        return $this->db->count($this->table_name);
    }

    /**
     * Prepare a single record for display.
     *
     * @param array $data
     * @return array
     */
    public function prepare_for_display(array $data): array {
<?php foreach ($fields as $field): ?>
<?php if ($field['type'] === 'tinyint'): ?>
        if (isset($data['<?= $field['name'] ?>'])) {
            $data['<?= $field['name'] ?>_formatted'] = ($data['<?= $field['name'] ?>'] == 1) ? 'Yes' : 'No';
        }
<?php endif; ?>
<?php endforeach; ?>

        return $data;
    }

    /**
     * Prepare multiple records for display.
     *
     * @param array $rows
     * @return array
     */
    public function prepare_records_for_display(array $rows): array {
        $prepared = [];

        foreach ($rows as $row) {
            $prepared[] = (object) $this->prepare_for_display((array) $row);
        }

        return $prepared;
    }

    /**
     * Create a new record.
     *
     * @param array $data
     * @return int
     */
    public function create_new_record(array $data): int {
        return $this->db->insert($data, $this->table_name);
    }

    /**
     * Update an existing record.
     *
     * @param int   $update_id
     * @param array $data
     * @return void
     */
    public function update_record(int $update_id, array $data): void {
        $this->db->update($update_id, $data, $this->table_name);
    }

    /**
     * Delete a record.
     *
     * @param int $update_id
     * @return void
     */
    public function delete_record(int $update_id): void {
        $this->db->delete($update_id, $this->table_name);
    }

    /**
     * Convert a MySQL datetime string to datetime-local format.
     *
     * @param string|null $mysql_datetime
     * @return string
     */
    public function mysql_to_datetime_local(?string $mysql_datetime): string {
        if (empty($mysql_datetime) || $mysql_datetime === '0000-00-00 00:00:00') {
            return '';
        }

        return str_replace(' ', 'T', substr($mysql_datetime, 0, 16));
    }
}
