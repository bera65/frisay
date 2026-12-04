		<div class="admin-login-main__toolbar">
			<div class="dropdown admin-login-lang">
				<button class="btn admin-login-lang__btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
					{if $adminLangSwitcher|@count}{foreach $adminLangSwitcher as $l}{if $l.active}{$l.label|escape}{/if}{/foreach}{else}TR{/if}
				</button>
				<ul class="dropdown-menu dropdown-menu-end shadow-sm">
					{foreach $adminLangSwitcher as $langItem}
					<li><a class="dropdown-item{if $langItem.active} active{/if}" href="{$langItem.url|escape}">{$langItem.label|escape}</a></li>
					{/foreach}
				</ul>
			</div>
		</div>
