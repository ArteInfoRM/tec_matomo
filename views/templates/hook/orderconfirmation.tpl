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
<!-- Start Matomo PrestaShop Module by https://www.tecnoacquisti.com -->
{literal}
<script type="text/javascript">
(function () {
    {/literal}
    {if $matomo_cookiechoices}
    {literal}
    var track = window.tecMatomoEvent;
    if (!track) {
        return;
    }
    {/literal}
    {else}
    {literal}
    window._paq = window._paq || [];
    function track(command) {
        window._paq.push(command);
    }
    {/literal}
    {/if}
    {literal}
    track(['clearEcommerceCart']);
{/literal}
{foreach from=$ord_details item=product}
{literal}
    // Product Array
    track(['addEcommerceItem',
    "{/literal}{$product['product_sku']|escape:"javascript":'UTF-8'}{literal}", // (required) SKU: Product unique identifier
    "{/literal}{$product['product_name']|escape:"javascript":'UTF-8'}{literal}", // (optional) Product name
    "{/literal}{$product['product_category']|escape:"javascript":'UTF-8'}{literal}", // (optional) Product category. You can also specify an array of up to 5 categories eg. ["Books", "New releases", "Biography"]
    {/literal}{$product['product_price']|escape:"javascript":'UTF-8'}{literal}, // (Recommended) Product Price
    {/literal}{$product['product_quantity']|escape:"javascript":'UTF-8'}{literal} // (Optional - Defaults to 1)
    ]);
{/literal}
{/foreach}

{literal}
// Order Array - Parameters should be generated dynamically
track(['trackEcommerceOrder',
"{/literal}{$order_id|escape:"javascript":'UTF-8'}{literal}", // (Required) orderId
{/literal}{$total_paid|escape:"javascript":'UTF-8'}{literal}, // (Required) grandTotal (revenue)
{/literal}{$total_paid_tax_excl|escape:"javascript":'UTF-8'}{literal}, // (Optional) subTotal
{/literal}{$total_tax|escape:"javascript":'UTF-8'}{literal}, // (optional) tax
{/literal}{$total_shipping|escape:"javascript":'UTF-8'}{literal}, // (optional) shipping
{/literal}{$total_discounts|escape:"javascript":'UTF-8'}{literal} // (optional) discount
]);
}());
</script>
{/literal}
<!-- End Matomo PrestaShop Module by https://www.tecnoacquisti.com -->
