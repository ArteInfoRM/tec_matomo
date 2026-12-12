{*
**
*  2009-2026 Tecnoacquisti.com
*
*  For support feel free to contact us on our website at https://www.tecnoacquisti.com
*
*  @author    Tecnoacquisti.com <admin@arteinformatica.eu>
*  @copyright 2009-2026 Tecnoacquisti.com
*  @version   1.0
*  @license   One Paid Licence By WebSite Using This Module. No Rent. No Sell. No Share.
*
*}

{literal}
    var started = false;
    var active = false;
    var generation = 0;
    var manager = window.artCookieTracking;
    if (!manager || typeof manager.subscribeMatomo !== 'function') {
        return;
    }

    // Drop events from a revoked session even if matomo.js is still downloading.
    window.tecMatomoEvent = function (command) {
        if (!active) {
            return;
        }
        var issued = generation;
        window._paq.push([function () {
            if (active && generation === issued) {
                this[command[0]].apply(this, command.slice(1));
            }
        }]);
    };

    manager.subscribeMatomo(function (mode, granted, clearCookies) {
        var basic = mode === 'basic';
        active = !basic || granted;
        if (!started) {
            if (active) {
                started = true;
                start(mode, granted);
            }
            return;
        }
        if (mode === 'cookieless') {
            return;
        }
        var tracker = window._paq;
        if (basic) {
            if (granted) {
                tracker.push(['setConsentGiven']);
                tracker.push(['enableLinkTracking']);
                {/literal}
                {if $matomo_heartbeat_enable == 1}
                tracker.push(['enableHeartBeatTimer', {$matomo_heartbeat_sec|intval}]);
                {/if}
                {literal}
            } else {
                generation++;
                tracker.push(['forgetConsentGiven']);
                tracker.push(['disableHeartBeatTimer']);
                tracker.push(['disableLinkTracking']);
            }
        } else {
            tracker.push([granted ? 'setCookieConsentGiven' : 'forgetCookieConsentGiven']);
        }
        if (!granted && clearCookies) {
            tracker.push(['deleteCookies']);
        }
    });
{/literal}
