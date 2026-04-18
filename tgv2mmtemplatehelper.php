<?php

/**
 * TGV2MMTemplateHelper
 *
 * Helper class for rendering PHP templates with variables.
 * Templates must be located in the repository/ subfolder
 * relative to this file's directory.
 */

class tgv2mmtemplatehelper {

    /**
     * Render a PHP template file with provided data.
     *
     * @param string $template_file Filename of the template inside the tgv2mm/templates/ folder
     * @param array $data Associative array of variables to extract in template
     * @return string Rendered template as a string
     *
     * @throws Exception If template file is not found
     */
    public function render_template(string $template_file, array $data = []): string {
        $template_path = __DIR__ . '/repository/' . $template_file;

        if (!file_exists($template_path)) {
            throw new Exception("Template not found: $template_file");
        }

        // Make variables available in the template
        extract($data);

        // Capture output
        ob_start();
        include $template_path;

        return ob_get_clean();
    }
}
