<?php

/**
 * Utility helper methods for local_smartcatalog.
 *
 * @package    local_smartcatalog
 * @copyright  2024 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_smartcatalog;

use context;
use context_system;

defined('MOODLE_INTERNAL') || die();

class util {

    /**
     * Formats a short string / heading and ensures multi-language filter tags
     * (such as filter_multilang2 {mlang xx}...{mlang} and core filter_multilang)
     * are properly processed for the current user language in all execution contexts.
     *
     * @param string|null $text The raw string to format.
     * @param context|null $context Context for permission / filter evaluation (defaults to system context).
     * @param bool $striplinks Whether to strip links.
     * @param array $options Additional formatting options.
     * @return string Filtered string for the active language.
     */
    public static function format_mlang_string(?string $text, ?context $context = null, bool $striplinks = true, array $options = []): string {
        if ($text === null || $text === '') {
            return '';
        }

        if ($context === null) {
            $context = context_system::instance();
        }

        if (!isset($options['context'])) {
            $options['context'] = $context;
        }

        // Apply standard Moodle format_string first.
        $result = format_string($text, $striplinks, $options);

        // If multilang2 tags ({mlang ...}) are still present, explicitly process them through filter_multilang2.
        if (stripos($result, '{mlang') !== false) {
            if (class_exists('\\filter_multilang2\\text_filter')) {
                $filter = new \filter_multilang2\text_filter();
                $result = $filter->filter($result);
            } else if (class_exists('filter_multilang2')) {
                $filter = new \filter_multilang2();
                $result = $filter->filter($result);
            }
        }

        // If standard multilang span tags are still present, process through core filter_multilang.
        if (stripos($result, 'multilang') !== false) {
            if (class_exists('\\filter_multilang\\text_filter')) {
                $filter = new \filter_multilang\text_filter($context, []);
                $result = $filter->filter($result);
            } else if (class_exists('filter_multilang')) {
                $filter = new \filter_multilang($context, []);
                $result = $filter->filter($result);
            }
        }

        return trim($result);
    }

    /**
     * Formats HTML or long text and ensures multi-language filter tags are properly processed.
     *
     * @param string|null $text The raw text to format.
     * @param context|null $context Context for formatting.
     * @param int $format Text format (e.g. FORMAT_HTML, FORMAT_MOODLE).
     * @param array $options Additional formatting options.
     * @return string Formatted and filtered HTML text.
     */
    public static function format_mlang_text(?string $text, ?context $context = null, int $format = FORMAT_HTML, array $options = []): string {
        if ($text === null || $text === '') {
            return '';
        }

        if ($context === null) {
            $context = context_system::instance();
        }

        if (!isset($options['context'])) {
            $options['context'] = $context;
        }

        $result = format_text($text, $format, $options);

        // Double check for any unresolved multilang2 tags.
        if (stripos($result, '{mlang') !== false) {
            if (class_exists('\\filter_multilang2\\text_filter')) {
                $filter = new \filter_multilang2\text_filter();
                $result = $filter->filter($result);
            } else if (class_exists('filter_multilang2')) {
                $filter = new \filter_multilang2();
                $result = $filter->filter($result);
            }
        }

        if (stripos($result, 'multilang') !== false) {
            if (class_exists('\\filter_multilang\\text_filter')) {
                $filter = new \filter_multilang\text_filter($context, []);
                $result = $filter->filter($result);
            } else if (class_exists('filter_multilang')) {
                $filter = new \filter_multilang($context, []);
                $result = $filter->filter($result);
            }
        }

        return $result;
    }
}
