<?php
/**
 * Matomo reporting settings and API requests.
 *
 * @author    Tecnoacquisti.com <helpdesk@tecnoacquisti.com>
 * @copyright 2026 Tecnoacquisti.com
 * @license   https://opensource.org/licenses/MIT MIT License
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

use Symfony\Component\Cache\Adapter\FilesystemAdapter;

/** Keep reporting credentials separate from purchase tracking. */
trait TecMatomoReporting
{
    /** Use the same defaults before and after the database upgrade. */
    public function installReportingSettings()
    {
        foreach (['TEC_MATOMO_API_METHOD' => 'POST', 'TEC_MATOMO_CACHE_TTL' => '0'] as $key => $default) {
            if (!Configuration::hasKey($key, null, 0, 0) && !Configuration::updateGlobalValue($key, $default)) {
                return false;
            }
        }

        return true;
    }

    /** Return a non-secret placeholder, even for an invalid legacy value. */
    protected function maskedReportingToken()
    {
        $token = (string) Configuration::get('TEC_MATOMO_TOKEN');
        if ($token === '') {
            return '';
        }

        return '********' . (preg_match('/^[A-Za-z0-9_-]{16,256}$/D', $token) ? substr($token, -4) : '');
    }

    /** Read only saved values when rendering credentials and testing a connection. */
    protected function reportingSettings()
    {
        return [
            'TEC_MATOMO_URL' => (string) Configuration::get('TEC_MATOMO_URL'),
            'TEC_MATOMO_SITEID' => (string) Configuration::get('TEC_MATOMO_SITEID'),
            'TEC_MATOMO_TOKEN' => (string) Configuration::get('TEC_MATOMO_TOKEN'),
            'TEC_MATOMO_API_METHOD' => Configuration::get('TEC_MATOMO_API_METHOD') ?: 'POST',
            'TEC_MATOMO_CACHE_TTL' => (string) (Configuration::get('TEC_MATOMO_CACHE_TTL') ?: '0'),
        ];
    }

    /** Reject invalid settings before the first write or outgoing request. */
    protected function validateReportingSettings(array $values)
    {
        $values['TEC_MATOMO_URL'] = TecMatomoPurchasePolicy::baseUrl($values['TEC_MATOMO_URL']);
        $id = $values['TEC_MATOMO_SITEID'];
        if (!is_string($id) || !preg_match('/^[1-9][0-9]{0,9}$/D', $id)
            || filter_var($id, FILTER_VALIDATE_INT, ['options' => ['max_range' => 2147483647]]) === false) {
            throw new InvalidArgumentException('Invalid Matomo site ID.');
        }
        if (!in_array($values['TEC_MATOMO_API_METHOD'], ['POST', 'GET'], true)
            || !in_array($values['TEC_MATOMO_CACHE_TTL'], ['0', '5', '15', '30', '60'], true)) {
            throw new InvalidArgumentException('Invalid reporting method or cache duration.');
        }
        $token = $values['TEC_MATOMO_TOKEN'];
        if ($token !== '' && (!is_string($token) || !preg_match('/^[A-Za-z0-9_-]{16,256}$/D', $token))) {
            throw new InvalidArgumentException('Invalid Matomo API token.');
        }
        if ($token !== '' && strpos($values['TEC_MATOMO_URL'], 'https://') !== 0) {
            throw new InvalidArgumentException('The reporting API requires an HTTPS Matomo URL.');
        }

        return $values;
    }

    /** Prevent a saved credential from following an edited endpoint. */
    protected function validateReportingForm()
    {
        $saved = $this->reportingSettings();
        $values = array_replace($saved, array_intersect_key($_POST, $saved));
        $token = isset($_POST['TEC_MATOMO_TOKEN']) ? $_POST['TEC_MATOMO_TOKEN'] : '';
        $keep = $token === '' || $token === $this->maskedReportingToken();
        $remove = isset($_POST['TEC_MATOMO_REMOVE_TOKEN']) ? $_POST['TEC_MATOMO_REMOVE_TOKEN'] : '0';
        if (!in_array($remove, ['0', '1'], true) || (!$keep && $remove === '1')) {
            throw new InvalidArgumentException('Choose either a replacement token or token removal.');
        }
        $values['TEC_MATOMO_TOKEN'] = $remove === '1' ? '' : ($keep ? $saved['TEC_MATOMO_TOKEN'] : $token);
        $values = $this->validateReportingSettings($values);
        if ($values['TEC_MATOMO_URL'] !== rtrim($saved['TEC_MATOMO_URL'], '/') . '/'
            && $values['TEC_MATOMO_TOKEN'] !== '' && $keep) {
            throw new InvalidArgumentException('Enter the reporting token again when changing the Matomo URL.');
        }

        return $values;
    }

    /** Test a real report with saved credentials without reading or writing cache entries. */
    protected function testReportingConnection()
    {
        if (!$this->isMatomoApiConfigured()) {
            return $this->displayError($this->l('Save the Matomo URL, site ID and API token before testing.'));
        }
        $today = date('Y-m-d');
        $report = $this->callMatomoApi('VisitsSummary.get', ['date_from' => $today, 'date_to' => $today], [], true);
        if (isset($report['error'])) {
            return $this->displayError($report['error']);
        }

        return $this->displayConfirmation($this->l('Matomo returned a valid visits report using the saved settings.'));
    }

    /** Share successful reports only within the same shop, endpoint and credential. */
    protected function callMatomoApi($method, $dateRange, $extraParams = [], $bypass = false)
    {
        try {
            $settings = $this->validateReportingSettings($this->reportingSettings());
        } catch (InvalidArgumentException $exception) {
            return ['error' => $this->l($exception->getMessage())];
        }
        $from = isset($dateRange['date_from']) ? $dateRange['date_from'] : '';
        $to = isset($dateRange['date_to']) ? $dateRange['date_to'] : '';
        if (!is_string($from) || !is_string($to) || $from === '' || $from > $to
            || $this->normalizeDashboardDate($from) !== $from || $this->normalizeDashboardDate($to) !== $to
            || !in_array($method, ['VisitsSummary.get', 'Goals.get', 'Referrers.getReferrerType',
                'UserCountry.getCountry', 'Goals.getItemsName', 'Goals.getItemsCategory', 'Goals.getItemsSku'], true)
            || !is_array($extraParams) || array_diff_key($extraParams, array_flip(['idGoal', 'segment', 'filter_limit']))
            || (isset($extraParams['idGoal']) && $extraParams['idGoal'] !== 'ecommerceOrder')
            || (isset($extraParams['filter_limit']) && !in_array($extraParams['filter_limit'], [-1, 20], true))
            || (isset($extraParams['segment']) && (!is_string($extraParams['segment'])
                || !preg_match('~^pageUrl=@https?://[^\x00-\x20\x7f]{1,2048}$~D', $extraParams['segment'])))
            || $settings['TEC_MATOMO_TOKEN'] === '') {
            return ['error' => $this->l('Invalid Matomo reporting parameters.')];
        }
        $params = [
            'module' => 'API',
            'method' => $method,
            'idSite' => (int) $settings['TEC_MATOMO_SITEID'],
            'period' => 'range',
            'date' => $from . ',' . $to,
            'format' => 'JSON',
        ] + $extraParams;
        $ttl = $bypass ? 0 : (int) $settings['TEC_MATOMO_CACHE_TTL'] * 60;
        $cache = null;
        $item = null;
        if ($ttl > 0 && class_exists(FilesystemAdapter::class)) {
            try {
                $cache = new FilesystemAdapter('tec_matomo', $ttl, _PS_CACHE_DIR_);
                $identity = http_build_query([(int) $this->context->shop->id, $settings, $params], '', '&');
                $key = hash_hmac('sha256', $identity, _COOKIE_KEY_);
                $item = $cache->getItem($key);
                if ($item->isHit()) {
                    return $item->get();
                }
            } catch (Exception $exception) {
                $item = null;
            }
        }

        $report = $this->requestReport($settings, $params);
        if ($cache !== null && $item !== null && !isset($report['error'])) {
            try {
                $cache->save($item->set($report)->expiresAfter($ttl));
                // Remove expired entries for past dates and product segments.
                if (method_exists($cache, 'prune') && mt_rand(1, 100) === 1) {
                    $cache->prune();
                }
            } catch (Exception $exception) {
                // A cache write failure must not discard a valid report.
            }
        }

        return $report;
    }

    /** Send only the explicitly selected method. Never follow redirects with credentials. */
    protected function requestReport(array $settings, array $params)
    {
        if (!function_exists('curl_init')) {
            return ['error' => $this->l('Enable the PHP cURL extension to use Matomo reports.')];
        }
        $url = $settings['TEC_MATOMO_URL'] . 'index.php';
        $params['token_auth'] = $settings['TEC_MATOMO_TOKEN'];
        $encoded = http_build_query($params, '', '&');
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ];
        if ($settings['TEC_MATOMO_API_METHOD'] === 'GET') {
            $url .= '?' . $encoded;
        } else {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = $encoded;
        }
        $handle = curl_init($url);
        if (!$handle || !curl_setopt_array($handle, $options)) {
            return ['error' => $this->l('Could not initialize the Matomo connection.')];
        }
        $body = curl_exec($handle);
        $errno = curl_errno($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        if ($errno || $status < 200 || $status >= 300) {
            return ['error' => $this->reportingError($errno, $status)];
        }
        if (!is_string($body) || trim($body) === '') {
            return ['error' => $this->l('Matomo returned an empty response.')];
        }
        $data = json_decode($body, true);
        if (!is_array($data)) {
            return ['error' => $this->l('Matomo API returned an invalid response.')];
        }
        if (array_key_exists('error', $data) || (isset($data['result']) && $data['result'] === 'error')) {
            return ['error' => $this->l('Matomo rejected the report. Check the site ID, token and permissions.')];
        }
        if ($params['method'] !== 'VisitsSummary.get' && $params['method'] !== 'Goals.get') {
            foreach ($data as $row) {
                if (!is_array($row) || !isset($row['label']) || !is_scalar($row['label'])) {
                    return ['error' => $this->l('Matomo API returned an invalid response.')];
                }
            }
        }
        if ($params['method'] === 'VisitsSummary.get' && (!isset($data['nb_visits']) || !is_numeric($data['nb_visits']))) {
            return ['error' => $this->l('Matomo did not return a valid visits report.')];
        }

        return $data;
    }

    /** Never display upstream text, request URLs or cURL messages that can contain credentials. */
    protected function reportingError($errno, $status)
    {
        if ($errno) {
            switch ($errno) {
                case 5:
                case 6:
                    return $this->l('DNS could not resolve the Matomo host.');
                case 7:
                    return $this->l('Could not connect to the Matomo server.');
                case 28:
                    return $this->l('The Matomo request timed out. Check network connectivity and server load.');
                case 35:
                case 51:
                case 58:
                case 60:
                case 77:
                case 83:
                case 90:
                    return $this->l('Matomo TLS connection failed. Check the HTTPS certificate and trust chain.');
                default:
                    return sprintf($this->l('Matomo connection failed (cURL %d).'), $errno);
            }
        }
        switch ($status) {
            case 401:
                return $this->l('HTTP 401. Check the Matomo token and whether it requires POST.');
            case 403:
                return $this->l('HTTP 403. Check Matomo permissions and firewall rules.');
            case 429:
                return $this->l('HTTP 429. Matomo rate limit reached. Try again later.');
            default:
                if ($status >= 300 && $status < 400) {
                    return $this->l('Matomo redirected the request. Enter the final HTTPS URL.');
                }
                if ($status >= 500) {
                    return sprintf($this->l('Matomo server error (HTTP %d). Try again later.'), $status);
                }

                return sprintf($this->l('Matomo request failed (HTTP %d).'), $status);
        }
    }
}
