{* Core CSS bundle listesi bu temayı tanımıyor; paket yalnızca sayfa CSS'ini içereceği için dosyalar tek tek yüklenir. *}
<link rel="stylesheet" href="{($css_dir|cat:'colors.css')|asset_url}" />
<link rel="stylesheet" href="{($css_dir|cat:'custom.css')|asset_url}" />
<link rel="stylesheet" href="{($css_dir|cat:'style.css')|asset_url}" />
<link rel="stylesheet" href="{($css_dir|cat:'pages.css')|asset_url}" />
<link rel="stylesheet" href="{($css_dir|cat:'account-orders.css')|asset_url}" />
<link rel="stylesheet" href="{($css_dir|cat:'account-hub.css')|asset_url}" />
<link rel="stylesheet" href="{($css_dir|cat:'auth.css')|asset_url}" />
<link rel="stylesheet" href="{($css_dir|cat:'notifications.css')|asset_url}" />
<link rel="stylesheet" href="{($css_dir|cat:'cart-modal.css')|asset_url}" />
<link rel="stylesheet" href="{($css_dir|cat:'shopmore.css')|asset_url}" />

{if $css && $css != 'pages.css'}
<link rel="stylesheet" href="{($css_dir|cat:$css)|asset_url}" />
{/if}
<link rel="stylesheet" href="{($css_dir|cat:'modernstore.css')|asset_url}" />
<link rel="stylesheet" href="{($css_dir|cat:'bella.css')|asset_url}" />
{assign var=nextStyle value=$themeOptions.style|default:'default'}
{if $nextStyle == 'style1'}
<link rel="stylesheet" href="{($css_dir|cat:'style1.css')|asset_url}" />
{elseif $nextStyle == 'style2'}
<link rel="stylesheet" href="{($css_dir|cat:'style2.css')|asset_url}" />
{elseif $nextStyle == 'style3'}
<link rel="stylesheet" href="{($css_dir|cat:'style3.css')|asset_url}" />
{elseif $nextStyle == 'style4'}
<link rel="stylesheet" href="{($css_dir|cat:'style4.css')|asset_url}" />
{/if}