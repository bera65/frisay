{if $flash|default:''}
<div class="alert alert-{$flashType|default:'success'} py-2">{$flash|escape}</div>
{/if}

<div class="admin-panel p-0">
	<form method="get" action="{$adminUrl}messages" class="ord-quick" id="admMessagesFilterForm">
		<input type="search" name="customer" value="{$messageFilters.customer|escape}" placeholder="{'Customer'|adminT}" aria-label="{'Customer'|adminT}">
		<input type="search" name="order" value="{$messageFilters.order|escape}" placeholder="{'Order'|adminT}" aria-label="{'Order'|adminT}">
		<select name="status" aria-label="{'Status'|adminT}">
			<option value=""{if $messageFilters.status == ''} selected{/if}>{'Status'|adminT}</option>
			<option value="unread"{if $messageFilters.status == 'unread'} selected{/if}>{'Unread'|adminT}</option>
			<option value="read"{if $messageFilters.status == 'read'} selected{/if}>{'Read'|adminT}</option>
			<option value="answered"{if $messageFilters.status == 'answered'} selected{/if}>{'Answered'|adminT}</option>
		</select>
		<button type="submit" class="btn btn-primary">{'Filter'|adminT}</button>
		{if $messageFilters.customer != '' || $messageFilters.order != '' || $messageFilters.status != ''}
		<a href="{$adminUrl}messages" class="btn btn-outline-secondary">{'Clear'|adminT}</a>
		{/if}
	</form>
	<div class="table-responsive">
		<table class="table table-sm align-middle mb-0">
			<thead>
				<tr>
					<th>{'Conversation'|adminT}</th>
					<th>{'Customer'|adminT}</th>
					<th>{'Order'|adminT}</th>
					<th>{'Message'|adminT}</th>
					<th>{'Status'|adminT}</th>
					<th>{'Last activity'|adminT}</th>
					<th></th>
				</tr>
			</thead>
			<tbody>
				{if $threads|@count}
				{foreach $threads as $row}
				<tr class="msg-row{if $row.unread_count > 0} is-unread{/if}">
					<td>
						{if $row.is_order_thread}
						<a href="{$adminUrl}message?order={$row.id_order}">{'Order #'|adminT}{$row.order_reference|escape}</a>
						{else}
						<a href="{$adminUrl}message?id={$row.id_message}">{$row.subject|escape}</a>
						{/if}
					</td>
					<td>
						<div>{$row.full_name|escape}</div>
						<div class="small text-muted">{$row.email|escape}</div>
					</td>
					<td>
						{if $row.is_order_thread}
						<a href="{$adminUrl}order?id={$row.id_order}">#{$row.order_reference|escape}</a>
						{else}
						<span class="text-muted">{'General'|adminT}</span>
						{/if}
					</td>
					<td>
						<span class="badge bg-light text-dark border me-1">{$row.message_count}{' messages'|adminT}</span>
						{if $row.reply_count > 0}<span class="badge bg-secondary">{$row.reply_count}{' replies'|adminT}</span>{/if}
						{if $row.last_message_preview}
						<div class="small text-muted mt-1 text-truncate" style="max-width:280px;">{$row.last_message_preview|escape}</div>
						{/if}
					</td>
					<td>
						{if $row.unread_count > 0}
						<span class="msg-unread-badge">{'Unread'|adminT}</span>
						{else}
						<span class="msg-read-label">{$row.status_label|escape}</span>
						{/if}
					</td>
					<td>{$row.last_date_formatted}</td>
					<td class="text-end">
						<form method="post" action="{$adminUrl}messages" onsubmit="return confirm('{'Delete this conversation?'|adminT|escape:'javascript'}');">
							<input type="hidden" name="deleteConversation" value="1">
							<input type="hidden" name="token" value="{$adminToken|escape}">
							<input type="hidden" name="id_order" value="{if $row.is_order_thread}{$row.id_order}{else}0{/if}">
							<input type="hidden" name="id_message" value="{if $row.is_order_thread}0{else}{$row.id_message}{/if}">
							<button type="submit" class="btn btn-sm btn-outline-danger">{'Delete'|adminT}</button>
						</form>
					</td>
				</tr>
				{/foreach}
				{else}
				<tr><td colspan="7" class="text-muted">{'No messages found.'|adminT}</td></tr>
				{/if}
			</tbody>
		</table>
	</div>
</div>

{include file='admin/plugin/pagination.tpl'}
