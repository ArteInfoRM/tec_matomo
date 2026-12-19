{*
**
*  2009-2026 Tecnoacquisti.com
*
*  For support feel free to contact us on our website at http://www.arteinformatica.eu
*
*  @author    Arte e Informatica <admin@arteinformatica.eu>
*  @copyright 2009-2026 Arte e Informatica
*  @version   1.0.0
*  @license   One Paid Licence By WebSite Using This Module. No Rent. No Sell. No Share.
*
*}

<div class="panel">
	<h3><i class="icon-credit-card"></i> {l s='Statistics tracking with Matomo' mod='tec_matomo'}</h3>
	<p>
		<strong>{l s='Take back control with Matomo – a powerful web analytics platform that gives you 100% data ownership.' mod='tec_matomo'}</strong><br />
		{l s='Don’t damage your reputation with Google Analytics' mod='tec_matomo'}<br />
		{l s='Be in full control with data ownership and privacy protection' mod='tec_matomo'}<br />
	</p>
	<p>
		<a class="btn btn-primary" href="{$mtm_stats_url|escape:'html':'UTF-8'}">
			<i class="icon-bar-chart"></i> {l s='Open Matomo statistics' mod='tec_matomo'}
		</a>
	</p>
    <form method="post" action="{$mtm_test_url|escape:'html':'UTF-8'}">
        <button type="submit" class="btn btn-default" name="testTecMatomoApi" value="1">
            <i class="icon-plug"></i> {l s='Test API connection' mod='tec_matomo'}
        </button>
        <span class="help-block">{l s='Tests the saved settings without using the statistics cache. Save changes before testing.' mod='tec_matomo'}</span>
    </form>
</div>
