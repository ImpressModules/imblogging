<?php
/**
 * Admin page to import the data of the news module
 *
 * @copyright http://smartfactory.ca The SmartFactory
 * @license http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @since 1.2.0
 */
include_once "admin_header.php";
include_once IMBLOGGING_ROOT_PATH . 'class/NewsImporter.php';
include_once IMBLOGGING_ROOT_PATH . 'include/import.inc.php';

/** Where the state of a running import waits between the requests */
const IMBLOGGING_IMPORT_SESSION = 'imblogging_import';

/** The name of the form field the core reads its security token from */
$tokenField = _CORE_TOKEN . '_REQUEST';

if (strtolower((string) ($_POST['op'] ?? '')) === 'step') {
    // Called by the progress bar: one piece of the import per request, answered in JSON with a fresh token
    // the debug dashboard would be appended to the JSON
    icms::$logger->disableLogger();
    $respond = static function (array $answer) use ($tokenField): void {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($answer + ['token' => icms::$security->createToken(), 'field' => $tokenField]);
        exit;
    };

    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST' || !icms::$security->check()) {
        http_response_code(403);
        $respond(['ok' => false, 'done' => false, 'message' => _AM_IMBLOGGING_IMPORT_BAD_TOKEN]);
    }

    $state = $_SESSION[IMBLOGGING_IMPORT_SESSION] ?? null;

    if (!is_array($state)) {
        http_response_code(409);
        $respond(['ok' => false, 'done' => true, 'message' => _AM_IMBLOGGING_IMPORT_NO_RUN]);
    }

    // a long import must not stop when the browser gives up waiting
    @set_time_limit(0);
    ignore_user_abort(true);

    $stepImporter = ImbloggingNewsImporter::fromState($state);
    $state = $stepImporter->advance($state);
    $answer = [
        'ok' => empty($state['failed']),
        'done' => $state['done'],
        'percent' => ImbloggingNewsImporter::percent($state),
        'label' => $state['label'],
        'html' => '',
    ];

    if ($state['done']) {
        unset($_SESSION[IMBLOGGING_IMPORT_SESSION]);
        $answer['html'] = imblogging_import_report_html($state, $stepImporter->countRemaining());
    } else {
        $_SESSION[IMBLOGGING_IMPORT_SESSION] = $state;
    }

    $respond($answer);
}

$validOps = ['import', 'resume', ''];
$cleanOp = isset($_POST['op']) ? htmlentities($_POST['op']) : '';
$cleanOp = isset($_GET['op']) ? htmlentities($_GET['op']) : $cleanOp;

if (!in_array($cleanOp, $validOps, true)) {
    redirect_header(IMBLOGGING_ADMIN_URL . 'import.php', 3, _NOPERM);
}

$source = $_POST + $_GET;
$importTags = !empty($source['import_tags']);
$importComments = !empty($source['import_comments']);
$importImages = !empty($source['import_images']);

$newsModuleId = isset($source['news_mid']) && (int) $source['news_mid'] > 0 ? (int) $source['news_mid'] : null;

$sourcePrefix = isset($source['source_prefix']) && trim((string) $source['source_prefix']) !== '' ? trim((string) $source['source_prefix']) : null;

// resuming uses the options the import was started with, not those of this request
$importer = $cleanOp === 'resume' && isset($_SESSION[IMBLOGGING_IMPORT_SESSION]) && is_array($_SESSION[IMBLOGGING_IMPORT_SESSION]) ?
    ImbloggingNewsImporter::fromState($_SESSION[IMBLOGGING_IMPORT_SESSION]) :
    new ImbloggingNewsImporter($importTags, $importComments, $importImages, $newsModuleId, $sourcePrefix);

icms_cp_header();
icms::$module->displayAdminMenu(1, _AM_IMBLOGGING_IMPORT);

if (!$importer->isNewsAvailable()) {
    echo '<div class="errorMsg">' . _AM_IMBLOGGING_IMPORT_NO_NEWS . ' ' . sprintf(_AM_IMBLOGGING_IMPORT_NO_NEWS_TABLE, htmlspecialchars($importer->articleTableName())) . '</div>';

    $foundTables = $importer->findArticleTables();

    if ($foundTables) {
        echo '<p>' . _AM_IMBLOGGING_IMPORT_FOUND_TABLES . ' ' . htmlspecialchars(implode(', ', $foundTables)) . '</p>';
    }

    echo '<form method="post" action="import.php">';
    echo '<p><label>' . _AM_IMBLOGGING_IMPORT_SOURCE_PREFIX . ' <input type="text" name="source_prefix" value="' . htmlspecialchars((string) $sourcePrefix) . '" /></label><br />' . _AM_IMBLOGGING_IMPORT_SOURCE_PREFIX_DSC . '</p>';
    echo '<input type="submit" value="' . _AM_IMBLOGGING_IMPORT_SOURCE_CHECK . '" />';
    echo '</form>';

    icms_cp_footer();
    exit();
}

if ($cleanOp === 'import' || $cleanOp === 'resume') {
    if ($cleanOp === 'import') {
        if (!icms::$security->check()) {
            redirect_header(IMBLOGGING_ADMIN_URL . 'import.php', 3, implode('<br />', icms::$security->getErrors()));
        }

        // the import runs in small steps, each one a request of the progress bar
        $state = $importer->begin();

        if ($state['done']) {
            echo imblogging_import_report_html($state, $importer->countRemaining());
            icms_cp_footer();
            exit();
        }

        $_SESSION[IMBLOGGING_IMPORT_SESSION] = $state;
    } elseif (!isset($_SESSION[IMBLOGGING_IMPORT_SESSION]) || !is_array($_SESSION[IMBLOGGING_IMPORT_SESSION])) {
        redirect_header(IMBLOGGING_ADMIN_URL . 'import.php', 3, _AM_IMBLOGGING_IMPORT_NO_RUN);
    }

    echo '<h3>' . _AM_IMBLOGGING_IMPORT . '</h3>';
    echo imblogging_import_progress_html($_SESSION[IMBLOGGING_IMPORT_SESSION], IMBLOGGING_ADMIN_URL . 'import.php', icms::$security->createToken(), $tokenField);

    icms_cp_footer();
    exit();
}

echo '<h3>' . _AM_IMBLOGGING_IMPORT . '</h3>';
echo '<p>' . _AM_IMBLOGGING_IMPORT_DSC . '</p>';
echo '<p>' . sprintf(_AM_IMBLOGGING_IMPORT_FOUND, $importer->countArticles()) . '</p>';
echo '<p><strong>' . sprintf(_AM_IMBLOGGING_IMPORT_REMAINING, $importer->countRemaining()) . '</strong></p>';

echo '<p>' . _AM_IMBLOGGING_IMPORT_REQUIREMENTS . '</p>';

if (isset($_SESSION[IMBLOGGING_IMPORT_SESSION]) && is_array($_SESSION[IMBLOGGING_IMPORT_SESSION])) {
    echo '<p><a href="import.php?op=resume">' . _AM_IMBLOGGING_IMPORT_RESUME . '</a></p>';
}

if (!$importer->isNewsModuleInstalled()) {
    echo '<div class="errorMsg">' . _AM_IMBLOGGING_IMPORT_NEWS_NOT_INSTALLED . '</div>';
}

echo '<form method="post" action="import.php">';
echo '<input type="hidden" name="op" value="import" />';
echo '<input type="hidden" name="source_prefix" value="' . htmlspecialchars((string) $sourcePrefix) . '" />';
echo '<p><label>' . _AM_IMBLOGGING_IMPORT_NEWS_MID . ' <input type="number" name="news_mid" min="1" value="' . (int) $importer->resolveNewsModuleId() . '" /></label><br />' . _AM_IMBLOGGING_IMPORT_NEWS_MID_DSC . '</p>';
echo '<p><label><input type="checkbox" name="import_images" value="1" checked="checked" /> ' . _AM_IMBLOGGING_IMPORT_IMAGES . '</label></p>';
echo '<p><label><input type="checkbox" name="import_comments" value="1" checked="checked" /> ' . _AM_IMBLOGGING_IMPORT_WITH_COMMENTS . '</label></p>';

if ($importer->isSprocketsAvailable() && $importer->isImtaggingAvailable()) {
    echo '<p><label><input type="checkbox" name="import_tags" value="1" checked="checked" /> ' . _AM_IMBLOGGING_IMPORT_TAGS . '</label></p>';
}

echo icms::$security->getTokenHTML();
echo '<input type="submit" value="' . _AM_IMBLOGGING_IMPORT_START . '" />';
echo '</form>';

icms_cp_footer();
