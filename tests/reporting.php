<?php
/**
 * Isolated reporting tests with synthetic credentials and optional local TLS transport.
 *
 * @author    Tecnoacquisti.com <helpdesk@tecnoacquisti.com>
 * @copyright 2026 Tecnoacquisti.com
 * @license   https://opensource.org/licenses/MIT MIT License
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
$autoload = dirname(dirname(dirname(__DIR__))) . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
}
define('_PS_VERSION_', '1.7.5.0');
define('_COOKIE_KEY_', 'report-test');
define('_PS_CACHE_DIR_', sys_get_temp_dir() . '/matomo-fixture-' . uniqid() . '/');

class Module
{
    public $context;

    public function l($message)
    {
        return $message;
    }

    public function displayConfirmation($message)
    {
        return 'OK';
    }

    public function displayError($message)
    {
        return $message;
    }
}

class Configuration
{
    public static $values = [];

    public static function get($key)
    {
        return isset(self::$values[$key]) ? self::$values[$key] : false;
    }

    public static function hasKey($key, $language, $group, $shop)
    {
        return isset(self::$values[$key]);
    }

    public static function updateGlobalValue($key, $value)
    {
        self::$values[$key] = $value;

        return true;
    }
}

require dirname(__DIR__) . '/tec_matomo.php';
require dirname(__DIR__) . '/upgrade/upgrade-1.4.0.php';

class ReportingProbe extends Tec_matomo
{
    public $calls = 0;
    public $live = false;
    public $fail = false;

    public function __construct()
    {
        $this->context = (object) ['shop' => (object) ['id' => 1]];
    }

    public function form($data)
    {
        $_POST = $data;

        return $this->validateReportingForm();
    }

    public function mask()
    {
        return $this->maskedReportingToken();
    }

    public function testConnection()
    {
        return $this->testReportingConnection();
    }

    public function report()
    {
        return $this->callMatomoApi('VisitsSummary.get', ['date_from' => '2026-01-01', 'date_to' => '2026-01-02']);
    }

    public function errorMessage($errno, $status)
    {
        return $this->reportingError($errno, $status);
    }

    protected function requestReport(array $settings, array $params)
    {
        ++$this->calls;
        if ($this->live) {
            return parent::requestReport($settings, $params);
        }

        return $this->fail ? ['error' => 'offline'] : ['nb_visits' => 0];
    }
}

function checkReporting($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$probe = new ReportingProbe();
$token = str_repeat('x', 28) . 'abc1';
Configuration::$values = [
    'TEC_MATOMO_URL' => 'https://example.org/stats/',
    'TEC_MATOMO_SITEID' => '2',
    'TEC_MATOMO_TOKEN' => $token,
];
checkReporting(upgrade_module_1_4_0($probe), 'Upgrade failed');
checkReporting(Configuration::get('TEC_MATOMO_API_METHOD') === 'POST', 'Unexpected default');
checkReporting($probe->mask() === '********abc1', 'Mask failed');
foreach (['', $probe->mask()] as $input) {
    checkReporting($probe->form(['TEC_MATOMO_TOKEN' => $input])['TEC_MATOMO_TOKEN'] === $token, 'Lost token');
}
checkReporting($probe->form(['TEC_MATOMO_REMOVE_TOKEN' => '1'])['TEC_MATOMO_TOKEN'] === '', 'Removal failed');
$replacement = str_repeat('y', 32);
checkReporting($probe->form(['TEC_MATOMO_TOKEN' => $replacement])['TEC_MATOMO_TOKEN'] === $replacement, 'Replacement failed');
foreach ([
    ['TEC_MATOMO_TOKEN' => ['x']], ['TEC_MATOMO_TOKEN' => '********fake'],
    ['TEC_MATOMO_API_METHOD' => 'DELETE'], ['TEC_MATOMO_CACHE_TTL' => '-1'],
    ['TEC_MATOMO_SITEID' => '2a'], ['TEC_MATOMO_URL' => 'https://example.org/?x=1'],
    ['TEC_MATOMO_URL' => 'https://other.example.org/'], ['TEC_MATOMO_URL' => 'http://example.org/'],
] as $input) {
    try {
        $probe->form($input);
        throw new RuntimeException('Invalid settings accepted');
    } catch (InvalidArgumentException $expected) {
    }
}
foreach ([401, 403, 429, 500] as $status) {
    checkReporting(strpos($probe->errorMessage(0, $status), (string) $status) !== false, 'Missing status');
}
foreach ([6 => 'DNS', 28 => 'timed out', 60 => 'TLS'] as $errno => $text) {
    checkReporting(strpos($probe->errorMessage($errno, 0), $text) !== false, 'Incorrect connection error');
}
$probe->report();
$probe->report();
checkReporting($probe->calls === 2, 'Cache should default to off');
if (class_exists('Symfony\\Component\\Cache\\Adapter\\FilesystemAdapter')) {
    Configuration::$values['TEC_MATOMO_CACHE_TTL'] = '5';
    $probe->report();
    $probe->report();
    checkReporting($probe->calls === 3, 'Cache miss');
    checkReporting($probe->testConnection() === 'OK' && $probe->testConnection() === 'OK' && $probe->calls === 5, 'Test used cache');
    $probe->context->shop->id = 2;
    $probe->report();
    Configuration::$values['TEC_MATOMO_API_METHOD'] = 'GET';
    $probe->report();
    Configuration::$values['TEC_MATOMO_TOKEN'] = $replacement;
    $probe->fail = true;
    $probe->report();
    $probe->report();
    checkReporting($probe->calls === 9, 'Incorrect scope or cached failure');
    echo "Cache checks passed.\n";
}
Configuration::$values['TEC_MATOMO_API_METHOD'] = 'GET';
checkReporting(upgrade_module_1_4_0($probe) && Configuration::get('TEC_MATOMO_API_METHOD') === 'GET', 'Lost override');
if (isset($argv[1])) {
    $probe->live = true;
    Configuration::$values['TEC_MATOMO_TOKEN'] = $token;
    Configuration::$values['TEC_MATOMO_CACHE_TTL'] = '0';
    foreach (['POST', 'GET'] as $verb) {
        Configuration::$values['TEC_MATOMO_API_METHOD'] = $verb;
        foreach (['ok', 'redirect', 'denied', 'invalid', 'empty', 'error'] as $path) {
            Configuration::$values['TEC_MATOMO_URL'] = 'https://127.0.0.1:' . (int) $argv[1] . '/' . $path . '/';
            $result = $probe->testConnection();
            checkReporting(($result === 'OK') === ($path === 'ok'), 'Unexpected transport result ' . $path);
            checkReporting(strpos($result, $token) === false, 'Secret in upstream error');
        }
    }
}
echo "Reporting checks passed.\n";
