/**
 *  2009-2026 Matomo Analytics PrestaShop Module
 *
 *  For support feel free to contact us on our website at https://www.tecnoacquisti.com
 *
 *  @author    Tecnoacquisti.com <shop@tecnoacquisti.com>
 *  @copyright 2009-2026 Tecnoacquisti.com
 *  @license   One Paid Licence By WebSite Using This Module. No Rent. No Sell. No Share.
 *  @version   1.0
 */

(function () {
  function getFormGroup(element) {
    if (!element) {
      return null;
    }

    if (typeof element.closest === 'function') {
      return element.closest('.form-group');
    }

    while (element && element.parentNode) {
      if ((' ' + element.className + ' ').indexOf(' form-group ') !== -1) {
        return element;
      }

      element = element.parentNode;
    }

    return null;
  }

  function updateLgPurposeVisibility() {
    var managerSelect = document.querySelector('[name="TEC_MATOMO_CONSENT_MANAGER"]');
    var purposeInput = document.querySelector('[name="TEC_MATOMO_LG_PURPOSE"]');
    var purposeRow = document.querySelector('.tec-matomo-lg-purpose-row') || getFormGroup(purposeInput);
    var iubendaPurposeInput = document.querySelector('[name="TEC_MATOMO_IUBENDA_PURPOSE"]');
    var iubendaPurposeRow = document.querySelector('.tec-matomo-iubenda-purpose-row') || getFormGroup(iubendaPurposeInput);

    if (!managerSelect) {
      return;
    }

    if (purposeRow) {
      purposeRow.style.display = managerSelect.value === 'lg' ? '' : 'none';
    }

    if (iubendaPurposeRow) {
      iubendaPurposeRow.style.display = managerSelect.value === 'iubenda' ? '' : 'none';
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    var managerSelect = document.querySelector('[name="TEC_MATOMO_CONSENT_MANAGER"]');

    const apiToken = document.querySelector('[name="TEC_MATOMO_TOKEN"]');
    const siteId = document.querySelector('[name="TEC_MATOMO_SITEID"]');
    const endpoint = document.querySelector('[name="TEC_MATOMO_URL"]');
    if (apiToken) {
      apiToken.maxLength = 256;
      apiToken.autocomplete = 'off';
      apiToken.pattern = '[A-Za-z0-9_\\-]{16,256}|[*]{8}([A-Za-z0-9_\\-]{4})?';
    }
    if (siteId) {
      siteId.pattern = '[1-9][0-9]{0,9}';
      siteId.maxLength = 10;
      siteId.required = true;
    }
    if (endpoint) {
      endpoint.type = 'url';
      endpoint.maxLength = 2048;
      endpoint.required = true;
    }

    updateLgPurposeVisibility();

    if (managerSelect) {
      managerSelect.addEventListener('change', updateLgPurposeVisibility, false);
    }
  }, false);
})();
