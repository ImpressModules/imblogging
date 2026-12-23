<?php
/**
 * Helpers of the admin page that imports the News module
 *
 * @copyright http://smartfactory.ca The SmartFactory
 * @license http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @since 2.0.0
 */
defined("ICMS_ROOT_PATH") || die("ICMS root path not defined");

/**
 * The progress bar of a stepped import and the script that drives it
 *
 * The script posts op=step until the answer says done; every answer brings the next
 * security token. When a request fails the bar stops and offers to resume from the
 * state kept in the session.
 *
 * @param array<string, mixed> $state
 */
function imblogging_import_progress_html(array $state, string $url, string $token, string $tokenField): string
{
    $e = static function ($text): string {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    };
    $percent = ImbloggingNewsImporter::percent($state);
    $config = json_encode(['url' => $url, 'token' => $token, 'field' => $tokenField, 'failed' => _AM_IMBLOGGING_IMPORT_STEP_FAILED]);

    return '<div id="imblogging-import" data-config="' . $e($config) . '">'
        . '<p><progress id="imblogging-import-bar" max="100" value="' . $percent . '" style="width:60%"></progress> '
        . '<span id="imblogging-import-percent">' . $percent . '%</span></p>'
        . '<p id="imblogging-import-label">' . $e($state['label'] ?? '') . '</p>'
        . '<p id="imblogging-import-error" class="errorMsg" style="display:none"></p>'
        . '<p id="imblogging-import-retry" style="display:none"><a href="' . $e($url . '?op=resume') . '">' . $e(_AM_IMBLOGGING_IMPORT_RESUME) . '</a></p>'
        . '<noscript><p class="errorMsg">' . $e(_AM_IMBLOGGING_IMPORT_NEEDS_JS) . '</p></noscript></div>'
        . '<div id="imblogging-import-result"></div>'
        . '<script src="' . $e(IMBLOGGING_URL . 'js/import.js') . '"></script>';
}

/**
 * The report of a finished import
 *
 * @param array<string, mixed> $state
 */
function imblogging_import_report_html(array $state, int $remaining): string
{
    $e = static function ($text): string {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    };
    $report = $state['report'];

    $html = '<h3>' . $e(_AM_IMBLOGGING_IMPORT_REPORT) . '</h3><ul>'
        . '<li>' . $e(sprintf(_AM_IMBLOGGING_IMPORT_IMPORTED, $report['imported'])) . '</li>'
        . '<li>' . $e(sprintf(_AM_IMBLOGGING_IMPORT_COMMENTS, $report['comments'])) . '</li>'
        . '<li>' . $e(sprintf(_AM_IMBLOGGING_IMPORT_SKIPPED, $report['skipped_count'])) . '</li>'
        . '<li>' . $e(sprintf(_AM_IMBLOGGING_IMPORT_REPAIRED, $report['repaired'])) . '</li>'
        . '<li>' . $e(sprintf(_AM_IMBLOGGING_IMPORT_ERRORS, $report['error_count'])) . '</li>'
        . '<li><strong>' . $e(sprintf(_AM_IMBLOGGING_IMPORT_REMAINING, $remaining)) . '</strong></li>'
        . '</ul>';

    foreach ($report['skipped'] as $title) {
        $html .= '<div>' . $e(_AM_IMBLOGGING_IMPORT_SKIPPED_ITEM . ' ' . $title) . '</div>';
    }

    foreach ($report['errors'] as $error) {
        $html .= '<div class="errorMsg">' . $e($error) . '</div>';
    }

    if (empty($state['failed'])) {
        $html .= '<p><strong>' . $e(_AM_IMBLOGGING_IMPORT_DONE) . '</strong></p>'
            . '<p><a href="post.php">' . $e(_AM_IMBLOGGING_POSTS) . '</a></p>';
    }

    return $html;
}
