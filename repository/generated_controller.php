BEGIN_PHP_TAG
 
/**
 * <?= $table_names['plural_uc_table'] ?> Controller - Manages <?= $table_names['single_lc_table'] ?> records with full CRUD operations
 * 
 * Demonstrates proper form handling, pagination, checkbox conversion patterns,
 * and validation in Trongate framework.
 * 
 */
class <?= $table_names['plural_uc_table'] ?> extends Trongate {

    private int $default_limit = 20;
    private array $per_page_options = [10, 20, 50, 100];

    /**
     * Default entry point - redirects to manage page
     */
    public function index(): void {
        redirect('<?= $table_names['plural_lc_table'] ?>/manage');
    }

    /**
     * Display paginated list of <?= $table_names['plural_lc_table'] ?> with per-page selector
     * 
     * Shows tasks in a table with pagination controls. Includes
     * dropdown for selecting number of records per page.
     * 
     * @return void
     */
    public function manage(): void {
        $this->trongate_security->make_sure_allowed();

        $limit  = $this->get_limit();
        $offset = $this->get_offset();

        $rows = $this->model->fetch_records($limit, $offset);
        $rows = $this->model->prepare_records_for_display($rows);

        $data = [
            'headline'    => '<?= $table_names['single_uc_table'] ?> Records',
            'rows' => $rows,
            'pagination_data' => $this->get_pagination_data($limit),
            'view_module' => '<?= $table_names['plural_lc_table'] ?>',
            'view_file' => 'manage',
            'per_page_options' => $this->per_page_options,
            'selected_per_page' => $this->get_selected_per_page()
        ];

        $this->templates->admin($data);
    }

    /**
     * Display form for creating or editing a record
     *
     * Shows <?= $table_names['single_uc_table'] ?>  form with appropriate headline and action URL.
     * Automatically repopulates form with submitted data on validation errors.
     * 
     * @return void
     *
     */
 public function create(): void {
    $this->trongate_security->make_sure_allowed();

    $update_id = segment(3, 'int');

    // fetch dynamic field values (empty if create)
    $fields_data = $this->model->get_form_data($update_id);

    // prepare template metadata
    $template_data = [
        'headline'      => ($update_id > 0)
            ? 'Update <?= $table_names['single_uc_table'] ?> Record'
            : 'Create New <?= $table_names['single_uc_table'] ?> Record',
        'cancel_url'    => ($update_id > 0)
            ? BASE_URL.'<?= $table_names['plural_lc_table'] ?>/show/'.$update_id
            : BASE_URL.'<?= $table_names['plural_lc_table'] ?>/manage',
        'form_location' => BASE_URL.'<?= $table_names['plural_lc_table'] ?>/submit/'.$update_id,
        'view_module'   => '<?= $table_names['plural_lc_table'] ?>',
        'view_file'     => 'create'
    ];

    // merge dynamic fields into template data
    $data = array_merge($fields_data, $template_data);

    $this->templates->admin($data);
}


    /**
     * Handle form submission for creating/updating <?= $table_names['plural_lc_table'] ?>.
     * 
     * Validates input, converts checkbox data, and saves to database.
     * Includes automatic CSRF validation and proper checkbox conversion.
     * 
     * @return void
     */
    public function submit(): void {
        $this->trongate_security->make_sure_allowed();

        $submit = post('submit', true);

        if ($submit === 'Submit') {

<?= $validation_rules ?>

            if ($this->validation->run() === true) {

                $update_id = segment(3, 'int');
                $data = $this->model->get_post_data_for_database();

                // Validation already ensures NOT NULL fields have values
                // so any remaining empty string must be nullable
                $data = array_map(fn($value) => $value === '' ? null : $value, $data);
                
                // Safety: never allow audit fields through
                unset($data['id'], $data['created_at'], $data['updated_at']);

                if ($update_id > 0) {
                    $this->model->update_record($update_id, $data);
                    $flash_msg = '<?= $table_names['single_uc_table'] ?> updated successfully';
                } else {
                    $update_id = $this->model->create_new_record($data);
                    $flash_msg = '<?= $table_names['single_uc_table'] ?> created successfully';
                }

                set_flashdata($flash_msg);
                redirect('<?= $table_names['plural_lc_table'] ?>/show/'.$update_id);

            } else {
                $this->create();
            }

        } else {
            redirect('<?= $table_names['plural_lc_table'] ?>/manage');
        }
    }

    /**
     * Display detailed view of a single task
     * 
     * Shows all task details with edit/delete options.
     * Automatically handles missing records with 404 page.
     * 
     * @return void
     */
    public function show(): void {
        $this->trongate_security->make_sure_allowed();

        $update_id = segment(3, 'int');

        if ($update_id === 0) {
            $this->not_found();
            return;
        }

        $record = $this->model->find_by_id($update_id);

        if ($record === false) {
            $this->not_found();
            return;
        }

        $row_data = (array) $record;
        $row_data = $this->model->prepare_for_display($row_data);

        $data = array_merge($row_data, [
            'update_id'   => $update_id,
            'headline'    => '<?= $table_names['single_uc_table'] ?> Details',
            'back_url'    => $this->get_back_url(),
            'view_module' => '<?= $table_names['plural_lc_table'] ?>',
            'view_file'   => 'show'
        ]);

        $this->templates->admin($data);
    }

    /**
     * Display confirmation page before deleting a task
     * 
     * Shows confirmation dialog with task details to prevent accidental deletion.
     * 
     * @return void
     */
    public function confirm_delete(): void {
        $this->trongate_security->make_sure_allowed();

        $update_id = segment(3, 'int');

        if ($update_id === 0) {
            $this->not_found();
            return;
        }

        $data = $this->model->get_data_for_edit($update_id);

        if ($data === false) {
            $this->not_found();
            return;
        }

        $data = [
            'update_id'   => $update_id,
            'headline'    => 'Delete <?= $table_names['single_uc_table'] ?> Record',
            'cancel_url'  => BASE_URL.'<?= $table_names['plural_lc_table'] ?>/show/'.$update_id,
            'form_location' => BASE_URL.'<?= $table_names['plural_lc_table'] ?>/submit_delete/'.$update_id,
            'view_module' => '<?= $table_names['plural_lc_table'] ?>',
            'view_file'   => 'confirm_delete'
        ];

        $this->templates->admin($data);
    }

    /**
     * Handle task deletion after confirmation
     * 
     * Verifies confirmation and deletes record from database.
     * Includes safety checks to prevent unauthorized deletion.
     * 
     * @return void
     */
    public function submit_delete(): void {
        $this->trongate_security->make_sure_allowed();
        
        $submit = post('submit', true);
        
        if ($submit === 'Delete Now') {
            $update_id = segment(3, 'int');
            
            if ($update_id === 0) {
                redirect('<?= $table_names['plural_lc_table'] ?>/manage');                return;
            }
            
            $record = $this->model->find_by_id($update_id);
            
            if ($record === false) {
            redirect('<?= $table_names['plural_lc_table'] ?>/manage');
                return;
            }
            
            $this->model->delete_record($update_id);
            
            set_flashdata('The record was successfully deleted');
            redirect('<?= $table_names['plural_lc_table'] ?>/manage');
        } else {
            redirect('<?= $table_names['plural_lc_table'] ?>/manage');
        }
    }



    /**
     * Set number of records per page for pagination
     * 
     * Stores user preference in session for consistent pagination across requests.
     * 
     * @return void
     */
    public function set_per_page(): void {
        $this->trongate_security->make_sure_allowed();

        $selected_index = segment(3, 'int');

        if (!isset($this->per_page_options[$selected_index])) {
            $selected_index = 1;
        }

        $_SESSION['selected_per_page'] = $selected_index;
        redirect('<?= $table_names['plural_lc_table'] ?>/manage');
    }

    /**
     * Generate pagination configuration data
     * 
     * @param int $limit Number of records per page
     * @return array Pagination configuration for template
     */
    private function get_pagination_data(int $limit): array {
        return [
            'total_rows' => $this->model->count_all(),
            'page_num_segment' => 3,
            'limit' => $limit,
            'pagination_root' => '<?= $table_names['plural_lc_table'] ?>/manage',
            'record_name_plural' => '<?= $table_names['plural_lc_table'] ?>',
            'include_showing_statement' => true
        ];
    }

    /**
     * Get current pagination limit from session
     * 
     * @return int Number of records to display per page
     */
    private function get_limit(): int {
        if (isset($_SESSION['selected_per_page'])) {
            return $this->per_page_options[$_SESSION['selected_per_page']];
        }
        return $this->default_limit;
    }

    /**
     * Calculate pagination offset based on page number
     * 
     * @return int Database offset for current page
     */
    private function get_offset(): int {
        $page_num = segment(3, 'int');
        return ($page_num > 1) ? ($page_num - 1) * $this->get_limit() : 0;
    }

        /**
     * Get selected per-page index from session
     * 
     * @return int Index of selected per-page option
     */
    private function get_selected_per_page(): int {
        return $_SESSION['selected_per_page'] ?? 1;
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
        if ($previous_url !== '' && strpos($previous_url, BASE_URL . '<?= $table_names['plural_lc_table'] ?>/manage') === 0) {
            return $previous_url;
        }
        return BASE_URL . '<?= $table_names['plural_lc_table'] ?>/manage';
    }
    
    /**
     * Display 404-style not found page for missing tasks
     * 
     * Shows user-friendly error message with navigation back.
     * 
     * @return void
     */
    private function not_found(): void {
        $data = [
            'headline' => '<?= $table_names['single_uc_table'] ?> Not Found',
            'message' => 'The <?= $table_names['single_lc_table'] ?> you\'re looking for doesn\'t exist or has been deleted.',
            'back_url' => $this->get_back_url(),
            'back_label' => 'Go Back',
            'view_module' => '<?= $table_names['plural_lc_table'] ?>',
            'view_file' => 'not_found'
        ];
        $this->templates->admin($data);
    }
}
