<div class="prime-container prime-page">

	<div class="panels">

		<div class="panel__body">

	<h1 class="prime-page__title">{'Contact Us'|translate}</h1>



	{if $contactSuccess}

	<div class="alert alert-success">{$contactSuccess|escape}</div>

	{/if}



	{if $contactError}

	<div class="alert alert-danger">{$contactError|escape}</div>

	{/if}



	<div class="row g-4">

		<div class="col-lg-5">

			{if $contactMapUrl}
			<div class="prime-page-card mb-4" style="padding:0;overflow:hidden;">
				<iframe src="{$contactMapUrl|escape}" title="{'Address'|translate}" width="100%" height="280" style="border:0;display:block;" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
			</div>
			{/if}

			<div class="prime-page-card">

				<h2 class="prime-page__subtitle">{'Get in Touch'|translate}</h2>

				<p class="mb-3"><strong>{'Email'|translate}</strong><br><a href="mailto:{$contactEmail}">{$contactEmail}</a></p>

				<p class="mb-3"><strong>{'Phone'|translate}</strong><br><a href="tel:{$contactPhoneTel|escape}">{$contactPhone|escape}</a></p>

				{if $contactAddress}
				<p class="mb-3"><strong>{'Address'|translate}</strong><br>{$contactAddress|escape}{if $contactCity}<br>{$contactCity|escape}{/if}{if $contactCountry}<br>{$contactCountry|escape}{/if}</p>
				{/if}

				<p class="mb-0"><strong>{'Working Hours'|translate}</strong><br>{$openHour|escape} – {$closeHour|escape}</p>

			</div>

		</div>

		<div class="col-lg-7">

			<form method="post" action="{$domain}contact" class="prime-page-card">

				<h2 class="prime-page__subtitle">{'Send a Message'|translate}</h2>

				<input type="hidden" name="sendContact" value="1">

				<input type="hidden" name="token" value="{$token}">

				<input type="text" name="fshop_hp" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;" aria-hidden="true">



				<div class="mb-3">

					<label class="form-label">{'Full Name'|translate}</label>

					<input type="text" name="full_name" class="form-control" placeholder="{'Your full name'|translate}" value="{$formData.full_name|escape}" required>

				</div>

				<div class="mb-3">

					<label class="form-label">{'Email'|translate}</label>

					<input type="email" name="email" class="form-control" placeholder="{'Email placeholder'|translate}" value="{$formData.email|escape}" required>

				</div>

				<div class="mb-3">

					<label class="form-label">{'Phone (Optional)'|translate}</label>

					<input type="tel" name="phone" class="form-control phone-input" placeholder="{'Phone placeholder'|translate}" value="{$formData.phone|escape}">

				</div>

				<div class="mb-3">

					<label class="form-label">{'Subject (Optional)'|translate}</label>

					<input type="text" name="subject" class="form-control" placeholder="{'Subject placeholder'|translate}" value="{$formData.subject|escape}">

				</div>

				<div class="mb-3">

					<label class="form-label">{'Your Message'|translate}</label>

					<textarea name="message" class="form-control" rows="5" placeholder="{'Message placeholder'|translate}" required minlength="10">{$formData.message|escape}</textarea>

				</div>

				{if $hooks.contact_form}
				{$hooks.contact_form nofilter}
				{/if}

				<button type="submit" class="prime-btn prime-btn--primary">{'Send Message'|translate}</button>

			</form>

		</div>

	</div>

		</div>

	</div>

</div>

