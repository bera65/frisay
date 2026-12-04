{assign var=blBanners value=[]}
{for $blI=1 to 3}
	{assign var=blImgKey value="slide`$blI`_image"}
	{assign var=blTitleKey value="slide`$blI`_title"}
	{assign var=blLinkKey value="slide`$blI`_link"}
	{if $themeOptions[$blImgKey]|default:'' != ''}
		{append var=blBanners value=['image' => $themeOptions[$blImgKey], 'title' => $themeOptions[$blTitleKey]|default:'', 'link' => $themeOptions[$blLinkKey]|default:'']}
	{/if}
{/for}
{assign var=msSlides value=$dealProducts|default:[]}
{if $msSlides|@count == 0}{assign var=msSlides value=$featuredProducts|default:[]}{/if}
{assign var=msPromo value=$themeOptions.announcement|default:''}
{if $blBanners|@count > 0}
	{assign var=blTotal value=$blBanners|@count}
{else}
	{assign var=blTotal value=$msSlides|@count}
	{if $blTotal > 3}{assign var=blTotal value=3}{/if}
{/if}

{if $themeOptions.home_slider|default:'on' != 'off'}
<section class="bl-hero ms-container" aria-roledescription="carousel" aria-label="{'Featured'|translate|default:'Öne çıkanlar'}">
	{if $hooks.home_slider}
	<h1 class="visually-hidden">{$siteName|escape}</h1>
	<div class="bl-hero__hook">{$hooks.home_slider nofilter}</div>
	{else}
	<div class="bl-hero__stage" data-ms-hero>
		{if $blBanners|@count > 0}
			{foreach $blBanners as $b name=blHero}
			{assign var=msFirst value=$smarty.foreach.blHero.first}
			<article class="bl-slide bl-slide--banner{if $msFirst} is-active{/if}" data-ms-slide aria-roledescription="slide" aria-label="{$smarty.foreach.blHero.iteration} / {$blTotal}"{if !$msFirst} aria-hidden="true"{/if}>
				<img class="bl-slide__bg" src="{$b.image|escape}" alt="{$b.title|default:$siteName|escape}" decoding="async"{if $msFirst} fetchpriority="high"{else} loading="lazy"{/if}>
				{if $b.title != '' || $b.link != ''}
				<div class="bl-slide__copy">
					{if $b.title != ''}{if $msFirst}<h1 class="bl-slide__title">{$b.title|escape}</h1>{else}<h2 class="bl-slide__title">{$b.title|escape}</h2>{/if}{elseif $msFirst}<h1 class="visually-hidden">{$siteName|escape}</h1>{/if}
					{if $b.link != ''}<a href="{$b.link|escape}" class="bl-btn">{'Shop Now'|translate}</a>{/if}
				</div>
				{elseif $msFirst}
				<h1 class="visually-hidden">{$siteName|escape}</h1>
				{/if}
			</article>
			{/foreach}
		{elseif $msSlides|@count > 0}
			{foreach $msSlides as $s name=blHero}
			{if $smarty.foreach.blHero.iteration > 3}{break}{/if}
			{assign var=msFirst value=$smarty.foreach.blHero.first}
			<article class="bl-slide bl-slide--product{if $msFirst} is-active{/if}" data-ms-slide aria-roledescription="slide" aria-label="{$smarty.foreach.blHero.iteration} / {$blTotal}"{if !$msFirst} aria-hidden="true"{/if}>
				<img class="bl-slide__product" src="{$s.image_url|escape}" alt="" width="460" height="460" decoding="async"{if $msFirst} fetchpriority="high"{else} loading="lazy"{/if}>
				<div class="bl-slide__copy">
					{if $msFirst}<h1 class="bl-slide__title">{else}<h2 class="bl-slide__title">{/if}{$s.product_name|escape}{if $msFirst}</h1>{else}</h2>{/if}
					{if $s.short_description|default:'' != ''}<p class="bl-slide__text">{$s.short_description|strip_tags|truncate:140:'…'|escape}</p>{/if}
					<a href="{$s.url|escape}" class="bl-btn">{'Shop Now'|translate}</a>
				</div>
			</article>
			{/foreach}
		{else}
			<article class="bl-slide bl-slide--empty is-active">
				<div class="bl-slide__copy">
					<h1 class="bl-slide__title">{$siteName|escape}</h1>
					<a href="{$domain}special" class="bl-btn">{'Shop Now'|translate}</a>
				</div>
			</article>
		{/if}

		{if $blTotal > 1}
		<div class="bl-hero__dots">
			{for $blD=0 to $blTotal - 1}
			<button type="button" class="bl-hero__dot{if $blD == 0} is-active{/if}" data-ms-dot="{$blD}" aria-label="{$blD + 1}"></button>
			{/for}
		</div>
		{/if}
	</div>
	{/if}
</section>
{else}
<h1 class="visually-hidden">{$siteName|escape}</h1>
{/if}

{if $msPromo != ''}
{assign var=msPromoItems value=$msPromo|split:'|'}
<div class="ms-container">
	<div class="ms-marquee bl-marquee" aria-label="{'Specilas'|translate}">
		<div class="ms-marquee__track">
			{for $msLoop=1 to 2}
			<ul class="ms-marquee__group"{if $msLoop == 2} aria-hidden="true"{/if}>
				{for $msRep=1 to 3}
				{foreach $msPromoItems as $msItem}
				<li>{$msItem|escape}</li>
				<li class="ms-marquee__sep" aria-hidden="true">•</li>
				{/foreach}
				{/for}
			</ul>
			{/for}
		</div>
	</div>
</div>
{/if}
