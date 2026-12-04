<div class="dropdown header-inbox">
	<button type="button" id="header-inbox-{$inbox}" class="header-icon-btn header-icon-btn--square dropdown-toggle" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-controls="header-inbox-panel-{$inbox}" title="{$title|adminT}">
		<i data-lucide="{$icon}" aria-hidden="true"></i>
		<span class="visually-hidden">{$title|adminT}</span>
		{if $unread > 0}<span class="header-icon-btn__badge">{$unread|escape}</span>{/if}
	</button>
	<div id="header-inbox-panel-{$inbox}" class="dropdown-menu dropdown-menu-end header-inbox__panel" aria-labelledby="header-inbox-{$inbox}">
		<div class="header-inbox__head">
			<span class="header-inbox__symbol"><i data-lucide="{$icon}" aria-hidden="true"></i></span>
			<div><strong>{$title|adminT}</strong><small>{$subtitle|adminT}</small></div>
		</div>
		<div class="nav header-inbox__tabs" role="tablist" aria-label="{$title|adminT}">
			{foreach $groups as $items}
				<button id="header-inbox-tab-{$inbox}-{$items@index}" class="nav-link{if $items@first} active{/if}" type="button" role="tab" data-bs-toggle="tab" data-bs-target="#header-inbox-list-{$inbox}-{$items@index}" aria-controls="header-inbox-list-{$inbox}-{$items@index}" aria-selected="{if $items@first}true{else}false{/if}">{if $items@first}{$newLabel|adminT}{else}{$historyLabel|adminT}{/if}</button>
			{/foreach}
		</div>
		<div class="tab-content">
			{foreach $groups as $items}
				<div id="header-inbox-list-{$inbox}-{$items@index}" class="tab-pane{if $items@first} active{/if}" role="tabpanel" aria-labelledby="header-inbox-tab-{$inbox}-{$items@index}" tabindex="0">
					{if $items}
						<ul class="header-inbox__list">
							{foreach $items as $item}
								<li class="header-inbox__item">
									{if $inbox == 'notifications'}
										<strong>{$item.type_label|escape}</strong>
										<span>{$item.message|escape}</span>
										<small>{$item.time_ago|escape}</small>
									{else}
										<a href="{$adminUrl}message?{if $item.id_order}order={$item.id_order|escape}{else}id={$item.id_message|escape}{/if}">
											<strong>{$item.subject|escape}</strong>
											<span>{$item.full_name|escape}</span>
										</a>
									{/if}
								</li>
							{/foreach}
						</ul>
					{else}
						<div class="header-inbox__empty">
							<span class="header-inbox__symbol"><i data-lucide="{$icon}" aria-hidden="true"></i></span>
							<strong>{$emptyLabel|adminT}</strong>
						</div>
					{/if}
				</div>
			{/foreach}
		</div>
		{if $inbox == 'messages'}
			<a class="header-inbox__all" href="{$adminUrl}marketplace-questions{if $marketplaceQuestions > 0}?question_status=waiting{/if}">{'Marketplace questions'|adminT}{if $marketplaceQuestions > 0} <span class="badge text-bg-primary">{$marketplaceQuestions|escape}</span>{/if}</a>
		{/if}
		<a class="header-inbox__all" href="{$adminUrl}{$inbox}">{'View all'|adminT}</a>
	</div>
</div>
