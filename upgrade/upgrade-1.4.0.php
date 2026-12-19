<?php
/**
 * Set reporting defaults without replacing existing shop settings.
 *
 * @author    Tecnoacquisti.com <helpdesk@tecnoacquisti.com>
 * @copyright 2026 Tecnoacquisti.com
 * @license   https://opensource.org/licenses/MIT MIT License
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/** Preserve existing credentials and shop overrides. */
function upgrade_module_1_4_0($module)
{
    return $module->installReportingSettings();
}
