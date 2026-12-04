<link rel="stylesheet" href="{$domain}templates/admin/css/product-editor.css?v={$smarty.now}">
<link rel="stylesheet" href="{$domain}templates/admin/css/media-library.css?v={$smarty.now}">

<div class="product-editor">
	{if $flash}
		<div class="toast-container position-fixed bottom-0 end-0 p-4" style="z-index:9999;">
			<div class="toast frisay-toast {$flashType|default:'success'} show" role="alert">
				<div class="toast-icon">
					<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-check-icon lucide-check"><path d="M20 6 9 17l-5-5"/></svg>
				</div>
				<div class="toast-body p-0">
					<div class="toast-message">
						{$flash|escape}
					</div>
				</div>
				<button class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
			</div>
		</div>
	{/if}

	<form method="post" id="productForm">
		<input type="hidden" name="saveProduct" value="1">
		<input type="hidden" name="token" value="{$adminToken}">

		<div class="pe-topbar">
			<div class="pe-topbar-title">
				<h1>{if $isNew}{'New Product'|adminT}{else}{'Edit Product'|adminT}{/if}</h1>
				<span>
					{if $isNew}
						{'Save first; then you can add images via drag and drop.'|adminT}
					{else}
						{$product.product_name|default:''|escape|truncate:80:'…'} · {'Saved per language tab'|adminT} ({$shopLanguages|@count} {'Language'|adminT})
					{/if}
				</span>
			</div>
			<div class="save">
				<a href="{$adminUrl}languages" class="btn btn-sm btn-outline-secondary">{'Languages'|adminT}</a>
				{if !$isNew && $pLink}
				<a href="{$pLink}" class="btn btn-sm btn-outline-dark" target="_blank" rel="noopener">{'View product'|adminT}</a>
				{/if}
				<button type="submit" class="btn btn-success btn-sm">
					<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
					{'Save'|adminT}
				</button>
			</div>
		</div>

		<div class="pe-tabs-layout">
			<nav class="pe-tabs-nav" role="tablist" aria-label="{'Product editor'|adminT}">
				<button type="button" class="pe-tab-btn pe-tab-btn--active" role="tab" aria-selected="true" aria-controls="pePaneGeneral" data-tab="general">{'General'|adminT}</button>
				<button type="button" class="pe-tab-btn" role="tab" aria-selected="false" aria-controls="pePaneSeo" data-tab="seo">{'SEO'|adminT}</button>
				<button type="button" class="pe-tab-btn" role="tab" aria-selected="false" aria-controls="pePaneDetail" data-tab="detail">{'Product details'|adminT}</button>
				{if $adminHooks.admin_product_tab}{$adminHooks.admin_product_tab nofilter}{/if}
				<button type="button" class="pe-tab-btn" role="tab" aria-selected="false" aria-controls="pePanePricing" data-tab="pricing">{'Price & stock'|adminT}</button>
				<button type="button" class="pe-tab-btn" role="tab" aria-selected="false" aria-controls="pePaneMedia" data-tab="media">{'Images'|adminT}</button>
				<button type="button" class="pe-tab-btn" role="tab" aria-selected="false" aria-controls="pePaneFiles" data-tab="files">{'Files and links'|adminT}</button>
				{if !$isNew}
				<button type="button" class="pe-tab-btn" role="tab" aria-selected="false" aria-controls="pePaneLog" data-tab="log">{'Log'|adminT}</button>
				{/if}
			</nav>

			<div class="pe-tabs-content">
				{* ── General ── *}
				<div class="pe-tab-pane pe-tab-pane--active" id="pePaneGeneral" role="tabpanel" data-tab="general">
					<div class="pe-card pe-lang-tabs">
						<div class="pe-card-head">
							<div>
								<h2>{'Product name'|adminT}</h2>
								<p>{'Product name is saved per language.'|adminT}</p>
							</div>
						</div>

						<ul class="nav nav-tabs mb-3" role="tablist">
							{foreach $productLangForms as $langCode => $langForm}
							<li class="nav-item" role="presentation">
								<button class="nav-link{if $langForm@first} active{/if}" data-bs-toggle="tab" data-bs-target="#product-general-pane-{$langCode|escape}" type="button" role="tab">{$langForm.label|escape}</button>
							</li>
							{/foreach}
						</ul>

						<div class="tab-content">
							{foreach $productLangForms as $langCode => $langForm}
							<div class="tab-pane fade{if $langForm@first} show active{/if}" id="product-general-pane-{$langCode|escape}" role="tabpanel">
								<label class="form-label">{'Product name'|adminT} ({$langForm.label|escape}){if $langForm@first} *{/if}</label>
								<input type="text" name="langs[{$langCode|escape}][product_name]" class="form-control js-product-name"{if $langForm@first} required{/if} data-lang="{$langCode|escape}" value="{$langForm.product_name|escape}">
							</div>
							{/foreach}
						</div>
					</div>

					<div class="pe-card pe-lang-tabs">
						<div class="pe-card-head">
							<div>
								<h2>{'Product content'|adminT}</h2>
								<p>{'Short and long description are per language.'|adminT}</p>
							</div>
						</div>

						<ul class="nav nav-tabs mb-3" role="tablist">
							{foreach $productLangForms as $langCode => $langForm}
							<li class="nav-item" role="presentation">
								<button class="nav-link{if $langForm@first} active{/if}" data-bs-toggle="tab" data-bs-target="#product-general-content-{$langCode|escape}" type="button" role="tab">{$langForm.label|escape}</button>
							</li>
							{/foreach}
						</ul>

						<div class="tab-content">
							{foreach $productLangForms as $langCode => $langForm}
							<div class="tab-pane fade{if $langForm@first} show active{/if}" id="product-general-content-{$langCode|escape}" role="tabpanel">
								<div class="row g-3">
									<div class="col-12">
										<label class="form-label">{'Short description'|adminT}</label>
										<textarea name="langs[{$langCode|escape}][short_description]" class="form-control js-product-short-desc" rows="2" maxlength="512" data-lang="{$langCode|escape}">{$langForm.short_description|default:''|escape}</textarea>
									</div>
									<div class="col-12">
										<label class="form-label">{'Long description'|adminT}{if $langForm@first} *{/if}</label>
										<textarea name="langs[{$langCode|escape}][description]" class="form-control wysiwyg-editor" rows="12">{$langForm.description|escape}</textarea>
									</div>
								</div>
							</div>
							{/foreach}
						</div>
					</div>

					<div class="pe-card mt-3" id="productPersonalizationWrap">
						<input type="hidden" name="personalization_fields_present" value="1">
						<div class="pe-card-head"><div><h2>Kişiselleştirme alanları</h2><p>Müşteriden yazı, tarih veya görsel gibi ürüne özel bilgi alın.</p></div><button type="button" class="btn btn-sm btn-outline-dark" id="addPersonalizationField">Alan ekle</button></div>
						<div id="personalizationFieldsBody">
							{foreach $personalizationRows as $idx => $field}
							<div class="personalization-field-row row g-2 align-items-end border rounded p-2 mb-2 bg-white">
								<div class="col-md-5"><label class="form-label small">Alan başlığı</label><input class="form-control form-control-sm" name="personalization_fields[{$idx}][label]" value="{$field.label|escape}" placeholder="Örn. Bardağa yazılacak isim"></div>
								<div class="col-md-3"><label class="form-label small">Alan türü</label><select class="form-select form-select-sm" name="personalization_fields[{$idx}][type]"><option value="text"{if $field.type == 'text'} selected{/if}>Yazı</option><option value="date"{if $field.type == 'date'} selected{/if}>Tarih</option><option value="image"{if $field.type == 'image'} selected{/if}>Görsel</option></select></div>
								<div class="col-md-2"><input type="hidden" name="personalization_fields[{$idx}][required]" value="0"><label class="form-check small mb-2"><input class="form-check-input" type="checkbox" name="personalization_fields[{$idx}][required]" value="1"{if $field.required} checked{/if}> Zorunlu</label></div>
								<div class="col-md-2 text-end"><button type="button" class="btn btn-sm btn-outline-danger personalization-field-remove">Kaldır</button></div>
							</div>
							{/foreach}
						</div>
					</div>

					<div class="pe-card">
						<div class="pe-card-head">
							<div>
								<h2>{'Catalog'|adminT}</h2>
								<p>{'Category and brand assignment.'|adminT}</p>
							</div>
						</div>
						<div class="row g-3">
							<div class="col-md-6">
								<label class="form-label">{'Category'|adminT}</label>
								<div class="input-group">
									<select name="id_category" id="productCategorySelect" class="form-select" required>
										{foreach $categoryOptions as $cat}
										<option value="{$cat.id_category}" data-category-link="{$cat.category_link|default:''|escape}"{if $product.id_category == $cat.id_category} selected{/if}>{$cat.category_name|escape}</option>
										{/foreach}
									</select>
									<button type="button" class="btn btn-outline-secondary" id="quickAddCategoryBtn" title="Kategori ekle" aria-label="Kategori ekle">+</button>
								</div>
							</div>
							<div class="col-md-6">
								<label class="form-label">{'Brand'|adminT}</label>
								<div class="input-group">
									<select name="id_brand" id="productBrandSelect" class="form-select" required>
										{foreach $brandOptions as $b}
										<option value="{$b.id_brand}"{if $product.id_brand == $b.id_brand} selected{/if}>{$b.brand_name|escape}</option>
										{/foreach}
									</select>
									<button type="button" class="btn btn-outline-secondary" id="quickAddBrandBtn" title="Marka ekle" aria-label="Marka ekle">+</button>
								</div>
							</div>
							<div class="col-md-6">
								<label class="form-label">{'Supplier'|adminT}</label>
								<select name="id_supplier" class="form-select">
									<option value="0">—</option>
									{foreach $supplierOptions as $s}
									<option value="{$s.id_supplier}"{if ($product.id_supplier|default:0) == $s.id_supplier} selected{/if}>{$s.supplier_name|escape}</option>
									{/foreach}
								</select>
							</div>
							<div class="col-12">
								<input type="hidden" name="extra_categories_present" value="1">
								<label class="form-label">{'Also show in'|adminT}</label>
								<div id="extraCategoryList" class="border rounded p-2" style="max-height:220px;overflow:auto">
									{foreach $categoryOptions as $cat}
									<div class="form-check" data-extra-cat="{$cat.id_category}">
										<input class="form-check-input" type="checkbox" name="extra_category_ids[]" value="{$cat.id_category}" id="extraCat{$cat.id_category}"{if $extraCategoryIds && in_array($cat.id_category, $extraCategoryIds)} checked{/if}>
										<label class="form-check-label" for="extraCat{$cat.id_category}">{$cat.category_name|escape}</label>
									</div>
									{/foreach}
								</div>
								<div class="form-text">{'Default category is chosen above. Tick others to list this product on those category pages too.'|adminT}</div>
							</div>
						</div>
					</div>
				</div>

				{* ── SEO ── *}
				<div class="pe-tab-pane" id="pePaneSeo" role="tabpanel" data-tab="seo">
					<div class="pe-card pe-lang-tabs">
						<div class="pe-card-head">
							<div>
								<h2>{'SEO'|adminT}</h2>
								<p>{'URL slug and meta fields are per language.'|adminT}</p>
							</div>
						</div>

						<ul class="nav nav-tabs mb-3" role="tablist">
							{foreach $productLangForms as $langCode => $langForm}
							<li class="nav-item" role="presentation">
								<button class="nav-link{if $langForm@first} active{/if}" data-bs-toggle="tab" data-bs-target="#product-seo-pane-{$langCode|escape}" type="button" role="tab">{$langForm.label|escape}</button>
							</li>
							{/foreach}
						</ul>

						<div class="tab-content">
							{foreach $productLangForms as $langCode => $langForm}
							<div class="tab-pane fade{if $langForm@first} show active{/if}" id="product-seo-pane-{$langCode|escape}" role="tabpanel" data-seo-lang="{$langCode|escape}">
								<div class="row g-3">
									<div class="col-12">
										<label class="form-label">{'URL slug'|adminT}</label>
										<input type="text" name="langs[{$langCode|escape}][product_link]" class="form-control js-seo-slug" data-lang="{$langCode|escape}" value="{$langForm.product_link|escape}" placeholder="{'Leave blank for automatic'|adminT}">
									</div>
									<div class="col-12">
										<label class="form-label">{'Meta title'|adminT}</label>
										<input type="text" name="langs[{$langCode|escape}][meta_title]" class="form-control js-seo-meta-title" data-lang="{$langCode|escape}" value="{$langForm.meta_title|default:''|escape}" maxlength="255" placeholder="{$langForm.product_name|escape}">
										<div class="form-text">{'If empty, the product name is used in search results.'|adminT}</div>
									</div>
									<div class="col-12">
										<label class="form-label">{'Meta description'|adminT}</label>
										<textarea name="langs[{$langCode|escape}][meta_description]" class="form-control js-seo-meta-desc" data-lang="{$langCode|escape}" rows="3" maxlength="512" placeholder="{$langForm.short_description|default:''|escape}">{$langForm.meta_description|default:''|escape}</textarea>
										<div class="form-text">{'If empty, the short description is used in search results.'|adminT}</div>
									</div>
									<div class="col-12">
										<p class="form-label mb-2">{'Google search preview'|adminT}</p>
										<div class="pe-google-preview js-google-preview" data-lang="{$langCode|escape}" aria-live="polite">
											<div class="pe-google-preview__title js-google-preview-title"></div>
											<div class="pe-google-preview__url js-google-preview-url"></div>
											<div class="pe-google-preview__desc js-google-preview-desc"></div>
										</div>
									</div>
								</div>
							</div>
							{/foreach}
						</div>
					</div>
				</div>

				{* ── Detail ── *}
				<div class="pe-tab-pane" id="pePaneDetail" role="tabpanel" data-tab="detail">
					<div class="pe-card">
						<div class="pe-card-head">
							<div>
								<h2>{'Product details'|adminT}</h2>
								<p>{'Type, status, variations and delivery options.'|adminT}</p>
							</div>
						</div>
						<div class="row g-3">
							<div class="col-md-4">
								<label class="form-label">{'Product type'|adminT}</label>
								<select name="product_type" id="productType" class="form-select">
									<option value="physical"{if ($product.product_type|default:'physical') == 'physical'} selected{/if}>{'Physical product'|adminT}</option>
									<option value="virtual"{if ($product.product_type|default:'physical') == 'virtual'} selected{/if}>{'Virtual / digital product'|adminT}</option>
									<option value="pack"{if ($product.product_type|default:'physical') == 'pack'} selected{/if}>Set (paket)</option>
								</select>
							</div>
							<div class="col-md-4">
								<label class="form-label">{'Product status'|adminT}</label>
								<select name="active" class="form-select">
									<option value="1"{if $product.active == 1} selected{/if}>{'Active'|adminT}</option>
									<option value="0"{if $product.active == 0} selected{/if}>{'Inactive'|adminT}</option>
								</select>
							</div>
							<div class="col-md-4">
								<label class="form-label">{'Product label'|adminT}</label>
								<input type="text" name="label" class="form-control" value="{$product.label|default:''|escape}" maxlength="128" placeholder="{'e.g. Buy 3 Pay 2'|adminT}">
							</div>
							<div class="col-md-4">
								<label class="form-label">{'Lead time (days)'|adminT}</label>
								<input type="number" name="cargo_day" class="form-control" value="{$product.cargo_day|default:0|escape}" min="0">
								<div class="form-text">{'0 uses the general shipping time.'|adminT}</div>
							</div>
							<div class="col-md-8">
								<div class="form-check form-switch mt-4">
									<input type="hidden" name="has_variations" value="0">
									<input class="form-check-input" type="checkbox" id="hasVariations" name="has_variations" value="1"{if $hasVariations} checked{/if}>
									<label class="form-check-label" for="hasVariations">{'Use variations'|adminT}</label>
									<div class="form-text">{'Enable to manage combinations (e.g. color + size) below.'|adminT}</div>
								</div>
							</div>
						</div>

						<div class="pe-card mt-3 mb-0" id="variationsWrap"{if !$hasVariations} style="display:none"{/if}>
							<div class="pe-soft-box">
								<div class="mb-3">
									<h2 class="h6 mb-1">{'Product variations'|adminT}</h2>
									<p class="text-muted small mb-0">{'Each row is one combination (e.g. Red + M). Use the same option name in every row.'|adminT}</p>
								</div>

								<div id="variationsPanel"{if !$hasVariations} style="display:none"{/if}>
									<div class="table-responsive">
										<table class="table table-sm table-bordered align-middle mb-2 variation-table bg-white">
											<thead class="table-light">
												<tr>
													<th>{'Option 1'|adminT}</th>
													<th>{'Value'|adminT}</th>
													<th>{'Option 2'|adminT}</th>
													<th>{'Value'|adminT}</th>
													<th>{'SKU'|adminT}</th>
													<th>{'Barcode'|adminT}</th>
													<th>{'Price'|adminT}</th>
													<th>{'Stock'|adminT}</th>
													<th class="text-center">{'Active'|adminT}</th>
												</tr>
											</thead>
											<tbody id="variationsBody">
												{foreach $variationRows as $idx => $var}
												<tr class="variation-row">
													<td><input type="text" name="variations[{$idx}][option1_name]" class="form-control form-control-sm" value="{$var.option1_name|escape}" placeholder="Renk"></td>
													<td><input type="text" name="variations[{$idx}][option1_value]" class="form-control form-control-sm" value="{$var.option1_value|escape}" placeholder="{'Red'|adminT}"></td>
													<td><input type="text" name="variations[{$idx}][option2_name]" class="form-control form-control-sm" value="{$var.option2_name|escape}" placeholder="Beden"></td>
													<td><input type="text" name="variations[{$idx}][option2_value]" class="form-control form-control-sm" value="{$var.option2_value|escape}" placeholder="M"></td>
													<td><input type="text" name="variations[{$idx}][sku]" class="form-control form-control-sm" value="{$var.sku|escape}"></td>
													<td><input type="text" name="variations[{$idx}][barcode]" class="form-control form-control-sm" value="{$var.barcode|escape}"></td>
													<td><input type="text" name="variations[{$idx}][price]" class="form-control form-control-sm" value="{$var.price|escape}" placeholder="{'Empty = base price'|adminT}"></td>
													<td><input type="number" name="variations[{$idx}][stock]" class="form-control form-control-sm variation-stock-input" value="{$var.stock|escape}" min="0"></td>
													<td class="variation-row__actions">
														<div class="variation-row__actions-inner">
															<input type="hidden" name="variations[{$idx}][id_variation]" value="{$var.id_variation|escape}">
															<div class="form-check form-switch">
																<input class="form-check-input" type="checkbox" role="switch" name="variations[{$idx}][active]" value="1" aria-label="{'Active'|adminT}"{if $var.active} checked{/if}>
															</div>
															<button type="button" class="variation-remove" title="{'Remove row'|adminT}" aria-label="{'Remove row'|adminT}">
																<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
															</button>
														</div>
													</td>
												</tr>
												{/foreach}
											</tbody>
										</table>
									</div>
									<div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
										<button type="button" class="btn btn-sm btn-outline-dark" id="addVariationRow">{'+ Add variation'|adminT}</button>
										<span class="small text-muted">{'Total stock:'|adminT} <strong id="variationStockTotal">0</strong></span>
									</div>
								</div>
							</div>
						</div>

						<div class="pe-card mt-3 mb-0" id="virtualKindWrap"{if ($product.product_type|default:'physical') != 'virtual'} style="display:none"{/if}>
							<div class="pe-card-head border-0 pb-0 mb-2">
								<div>
									<h2 class="h6 mb-1">{'Virtual / digital delivery'|adminT}</h2>
									<p class="text-muted small mb-0">{'Delivery type, text content and license keys.'|adminT}</p>
								</div>
							</div>
							<div class="row g-3">
								<div class="col-md-6">
									<label class="form-label">{'Delivery type'|adminT}</label>
									<select name="virtual_kind" id="virtualKind" class="form-select">
										<option value="download"{if $product.virtual_kind|default:'' == 'download'} selected{/if}>{'Downloadable file'|adminT}</option>
										<option value="license"{if $product.virtual_kind|default:'' == 'license'} selected{/if}>{'License key'|adminT}</option>
										<option value="text"{if $product.virtual_kind|default:'' == 'text'} selected{/if}>{'Text delivery'|adminT}</option>
									</select>
								</div>
							</div>
						</div>

						<div class="pe-card mt-3 mb-0" id="virtualTextWrap" style="display:none;">
							<label class="form-label">{'Delivery text'|adminT}</label>
							<textarea name="virtual_text" class="form-control" rows="4" placeholder="{'License info, download instructions or access details shown after order'|adminT}">{$product.virtual_text|default:''|escape}</textarea>
							<div class="form-text">{'For text delivery, this field is sent directly to the customer.'|adminT}</div>
						</div>

						<div class="pe-card mt-3 mb-0" id="virtualLicenseWrap" style="display:none;">
							<label class="form-label">{'License keys'|adminT}</label>
							{if !$isNew && !empty($allLicenses)}
							<div class="mb-3">
								<div class="d-flex justify-content-between align-items-center mb-2">
									<span class="small fw-semibold text-muted">{'Available keys'|adminT} ({$allLicenses|@count})</span>
									{if $licenseStats.used > 0}<span class="small text-muted">{'Used:'|adminT} {$licenseStats.used}</span>{/if}
								</div>
								<div class="border rounded p-2 bg-light small" style="max-height:220px;overflow:auto;">
									{foreach $allLicenses as $lic}
									<div class="py-1 border-bottom border-light-subtle d-flex justify-content-between align-items-center" id="licenseRow_{$lic.id_license}">
										<div class="d-flex align-items-center gap-2">
											<span class="font-monospace license-text">{$lic.license_key|escape}</span>
											<input type="text" class="form-control form-control-sm d-none license-input" value="{$lic.license_key|escape}" style="width: 250px;">
										</div>
										<div class="d-flex gap-1">
											<button type="button" class="btn btn-sm btn-link text-primary p-0 btn-edit-license" data-id="{$lic.id_license}">Düzenle</button>
											<button type="button" class="btn btn-sm btn-link text-success p-0 d-none btn-save-license" data-id="{$lic.id_license}">Kaydet</button>
											<button type="button" class="btn btn-sm btn-link text-danger p-0 ms-2 btn-delete-license" data-id="{$lic.id_license}">Sil</button>
										</div>
									</div>
									{/foreach}
								</div>
							</div>
							{/if}
							<label class="form-label small">{'Add new keys'|adminT}</label>
							<textarea name="license_keys" class="form-control font-monospace" rows="5" placeholder="{'One license key per line'|adminT}"></textarea>
							<div class="form-text">
								{'New keys are added on save; used keys are not removed.'|adminT}
								{if !$isNew && $product.product_type|default:'physical' == 'virtual' && $product.virtual_kind|default:'' == 'license' && !$allLicenses|@count}
								<br>{'No available keys yet.'|adminT} {'Used:'|adminT} <strong>{$licenseStats.used}</strong>
								{/if}
							</div>
						</div>

						<div class="pe-card mt-3 mb-0" id="productOptionsWrap">
							<input type="hidden" name="option_groups_present" value="1">
							<div class="pe-soft-box">
								<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
									<div>
										<h2 class="h6 mb-1">{'Product options'|adminT}</h2>
										<p class="text-muted small mb-0">{'Product options are for the restaurant theme only. They do not affect stock or price. On the product page the customer picks preferences — for example spicy or mild, with or without sauce.'|adminT}</p>
									</div>
									<button type="button" class="btn btn-sm btn-outline-dark" id="addOptionGroup">{'+ Add option group'|adminT}</button>
								</div>
								<div id="optionGroupsBody">
									{foreach $optionRows as $idx => $opt}
									<div class="option-group-row border rounded p-3 mb-2 bg-white">
										<div class="row g-2 align-items-start">
											<div class="col-md-4">
												<label class="form-label small mb-1">{'Group name'|adminT}</label>
												<input type="text" name="option_groups[{$idx}][name]" class="form-control form-control-sm" value="{$opt.name|escape}" placeholder="Boyut">
											</div>
											<div class="col-md-2">
												<label class="form-label small mb-1">{'Required'|adminT}</label>
												<div class="form-check mt-1">
													<input type="hidden" name="option_groups[{$idx}][required]" value="0">
													<input type="checkbox" name="option_groups[{$idx}][required]" value="1" class="form-check-input"{if $opt.required} checked{/if}>
												</div>
											</div>
											<div class="col-md-5">
												<label class="form-label small mb-1">{'Values (one per line)'|adminT}</label>
												<textarea name="option_groups[{$idx}][values_text]" class="form-control form-control-sm" rows="3" placeholder="1&#10;1.5&#10;2">{$opt.values_text|escape}</textarea>
											</div>
											<div class="col-md-1 text-end">
												<label class="form-label small mb-1 d-block">&nbsp;</label>
												<button type="button" class="btn btn-sm btn-outline-danger option-group-remove" title="{'Remove group'|adminT}">&times;</button>
											</div>
										</div>
									</div>
									{/foreach}
								</div>
							</div>
						</div>
					</div>

					<div class="pe-card">
						<div class="pe-card-head">
							<div>
								<h2>{'Identifiers'|adminT}</h2>
								<p>{'SKU, barcode and shipping weight (desi).'|adminT}</p>
							</div>
						</div>
						<div class="row g-3">
							<div class="col-md-4">
								<label class="form-label">{'SKU'|adminT} *</label>
								<input required type="text" name="stock_code" class="form-control" value="{$product.stock_code|escape}">
							</div>
							<div class="col-md-4">
								<label class="form-label">{'Barcode'|adminT}</label>
								<input type="text" name="barcode" class="form-control" value="{$product.barcode|escape}">
							</div>
							<div class="col-md-4">
								<label class="form-label">{'Desi'|adminT}</label>
								<input type="number" name="desi" class="form-control" value="{$product.desi|escape}" min="1">
							</div>
						</div>
					</div>
				</div>

				{* ── Pricing ── *}
				<div class="pe-tab-pane" id="pePanePricing" role="tabpanel" data-tab="pricing">
					<div class="pe-card pe-price-grid">
						<div class="pe-card-head">
							<div>
								<h2>{'Price'|adminT} ({$shopCurrencyLabel|escape})</h2>
								<p>{'Sale price, cost, tax and stock fields.'|adminT}</p>
							</div>
						</div>
						<div class="row g-3">
							<div class="col-md-3">
								<label class="form-label" for="costPrice">{'Cost price'|adminT}</label>
								<input type="text" id="costPrice" name="cost" class="form-control" value="{$product.cost|default:'0.00'|escape}">
							</div>
							<div class="col-md-3">
								<label class="form-label" for="productPrice" id="productPriceLabel">{'Sale price'|adminT}</label>
								<input type="text" id="productPrice" name="price" class="form-control" value="{$product.price|escape}">
							</div>
							<div class="col-md-3">
								<label class="form-label" for="productOldPrice">{'Old price'|adminT}</label>
								<input type="text" id="productOldPrice" name="old_price" class="form-control" value="{$product.old_price|escape}">
								<label class="form-label mt-2" for="variationDiscountMode">{'Variation discount calculation'|adminT}</label>
								<select id="variationDiscountMode" name="variation_discount_mode" class="form-select" aria-describedby="variationDiscountHelp">
									<option value="amount"{if $product.variation_discount_mode|default:'amount' == 'amount'} selected{/if}>{'Same amount'|adminT}</option>
									<option value="percentage"{if $product.variation_discount_mode|default:'amount' == 'percentage'} selected{/if}>{'Same percentage'|adminT}</option>
								</select>
								<div id="variationDiscountHelp" class="form-text">{'The sale price and old price determine the discount shown for all variations.'|adminT}</div>
							</div>
							<div class="col-md-3">
								<label class="form-label">{'Tax (VAT)'|adminT}</label>
								<select name="vat" class="form-select">
									{foreach $taxOptions as $tax}
									<option value="{$tax.rate|escape}"{if $product.vat == $tax.rate} selected{/if}>{$tax.name|escape}{if $tax.legacy|default:false} — {'legacy rate'|adminT}{/if}</option>
									{/foreach}
								</select>
							</div>
							<div class="col-md-3" id="saleUnitWrap">
								<label class="form-label">{'Sale unit'|adminT}</label>
								<select name="sale_unit" id="saleUnit" class="form-select">
									<option value="piece"{if ($product.sale_unit|default:'piece') == 'piece'} selected{/if}>{'Piece'|adminT}</option>
									<option value="m2"{if ($product.sale_unit|default:'piece') == 'm2'} selected{/if}>{'Square meter (m²)'|adminT}</option>
								</select>
								<div class="form-text">{'m²: price and stock are per square meter.'|adminT}</div>
							</div>
							<div class="col-md-3" id="mainStockWrap">
								<label class="form-label" id="productStockLabel">{'Stock'|adminT}</label>
								<input type="number" name="stock" id="productStock" class="form-control" value="{$product.stock|escape}" min="0" step="any">
								<div class="form-text" id="virtualStockHint" style="display:none;">{'For license products, stock is the number of available keys. 0 = unlimited (download/text).'|adminT}</div>
								<div class="form-text" id="variationStockHint" style="display:none;">{'For products with variations, total stock is calculated automatically.'|adminT}</div>
								<div class="form-text" id="m2StockHint" style="display:none;">{'Enter remaining stock in m² (e.g. 125.5).'|adminT}</div>
							</div>
							<div class="col-md-3" id="saleQtyMinWrap" style="display:none;">
								<label class="form-label">{'Min. quantity (m²)'|adminT}</label>
								<input type="number" name="sale_qty_min" id="saleQtyMin" class="form-control" value="{$product.sale_qty_min|default:'0.01'|escape}" min="0.001" step="any">
							</div>
							<div class="col-md-3" id="saleQtyStepWrap" style="display:none;">
								<label class="form-label">{'Quantity step (m²)'|adminT}</label>
								<input type="number" name="sale_qty_step" id="saleQtyStep" class="form-control" value="{$product.sale_qty_step|default:'0.01'|escape}" min="0.001" step="any">
							</div>
						</div>
					</div>
				</div>

				{* ── Media ── *}
				<div class="pe-tab-pane" id="pePaneMedia" role="tabpanel" data-tab="media">
					<div class="pe-card pe-media" id="productImageUploader"
						data-enabled="{if !$isNew}1{else}0{/if}"
						data-token="{$adminToken|escape}"
						data-product-id="{$idProduct}"
						data-upload-url="{$adminUrl}product?id={$idProduct}"
						data-media-api="{$domain}api/admin-media.php"
						data-confirm-delete-image="{'Delete this image?'|adminT|escape}">
						<div class="pe-card-head">
							<div>
								<h2>{'Images'|adminT}</h2>
								<p>{'Pick from media library or upload new files.'|adminT}</p>
							</div>
						</div>

						{if $isNew}
						<div class="pe-dropzone is-disabled" data-dropzone>
							<div class="pe-dropzone-icon">
								<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
							</div>
							<strong>{'Save the product first'|adminT}</strong>
							<span>{'You can use the media library after saving'|adminT}</span>
						</div>
						{else}
						<button type="button" class="pe-dropzone w-100 border-0" data-dropzone data-open-media>
							<div class="pe-dropzone-icon">
								<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
							</div>
							<strong>{'Open media library'|adminT}</strong>
							<span class="pe-dropzone-hint">{'Select existing images or upload new files'|adminT}</span>
						</button>
						<p class="pe-media-status" data-status></p>
						<div class="pe-media-gallery" data-gallery>
							{if $product.images|@count}
								{foreach $product.images as $img}
								<div class="pe-media-card{if $img.cover} is-cover{/if}" data-image-id="{$img.id_image}">
									<div class="pe-media-thumb"><img src="{$img.url}" alt=""></div>
									{if $img.cover}<span class="pe-media-badge">{'Cover'|adminT}</span>{/if}
									<div class="pe-media-actions">
										{if !$img.cover}
										<button type="button" class="btn btn-sm btn-outline-dark" data-action="cover">{'Cover'|adminT}</button>
										{/if}
										<button type="button" class="btn btn-sm btn-outline-danger" data-action="delete">{'Delete'|adminT}</button>
									</div>
								</div>
								{/foreach}
							{else}
							<p class="pe-media-empty">{'No images yet. Select from the media library.'|adminT}</p>
							{/if}
						</div>
						{/if}
					</div>

					<div class="pe-card">
						<div class="pe-card-head">
							<div>
								<h2>{'Product video'|adminT}</h2>
								<p>{'YouTube link — shown as a tab on the product page.'|adminT}</p>
							</div>
						</div>
						<input type="url" id="productVideo" name="product_video" class="form-control" value="{$product.product_video|default:''|escape}" placeholder="https://www.youtube.com/watch?v=...">
					</div>
				</div>

				{if $adminHooks.admin_product_pane}{$adminHooks.admin_product_pane nofilter}{/if}

				{* ── Files & links (module hooks) ── *}
				<div class="pe-tab-pane" id="pePaneFiles" role="tabpanel" data-tab="files">
					<div class="pe-card">
						<div class="pe-card-head">
							<div>
								<h2>{'Files and links'|adminT}</h2>
								<p>{'Downloadable files, product logo and custom link buttons for the storefront.'|adminT}</p>
							</div>
						</div>
						{if $adminHooks.admin_product_button}
							{$adminHooks.admin_product_button nofilter}
						{else}
							<p class="text-muted mb-0">{'Enable a module that uses the admin product hook (e.g. Product Files) to manage files and links here.'|adminT}</p>
						{/if}
					</div>
				</div>

				{* ── Log ── *}
				{if !$isNew}
				<div class="pe-tab-pane" id="pePaneLog" role="tabpanel" data-tab="log">
					<div class="pe-card">
						<div class="pe-card-head">
							<div>
								<h2>{'Log'|adminT}</h2>
								<p>{'Product activity history.'|adminT}</p>
							</div>
						</div>
						{if $productLogs|@count}
						<ul class="list-unstyled mb-0 pe-log-list">
							{foreach $productLogs as $log}
							{assign var=logBadge value='secondary'}
							{assign var=logLabel value=$log.event_type}
							{if $log.event_type == 'sold'}
								{assign var=logBadge value='success'}
								{assign var=logLabel value={'Sold'|adminT}}
							{elseif $log.event_type == 'price_change'}
								{assign var=logBadge value='warning'}
								{assign var=logLabel value={'Price'|adminT}}
							{elseif $log.event_type == 'stock_change' || $log.event_type == 'stock_restored'}
								{assign var=logBadge value='info'}
								{assign var=logLabel value={'Stock'|adminT}}
							{elseif $log.event_type == 'created'}
								{assign var=logLabel value={'Created'|adminT}}
							{elseif $log.event_type == 'updated'}
								{assign var=logLabel value={'Updated'|adminT}}
							{/if}
							<li class="border-start border-3 ps-3 pb-3 mb-3{if $log@last} mb-0 pb-0{/if} border-{$logBadge}">
								<div class="small text-muted mb-1">{$log.date_formatted|escape}</div>
								<div>
									<span class="badge bg-{$logBadge} me-1">{$logLabel|escape}</span>
									{$log.message|escape}
								</div>
							</li>
							{/foreach}
						</ul>
						{else}
						<p class="text-muted mb-0">{'No log entries yet.'|adminT}</p>
						{/if}
					</div>
				</div>
				{/if}
			</div>
		</div>
	</form>

	{if !$isNew}
	<div class="pe-card" id="virtualFilePanel" style="display:none;">
		<div class="pe-card-head">
			<div>
				<h2>{'Digital file'|adminT}</h2>
				<p>{'Upload a file for downloadable products (ZIP, PDF, RAR… max 50 MB).'|adminT}</p>
			</div>
		</div>
		{if $product.virtual_file_name}
		<p class="mb-2"><strong>{'Uploaded file:'|adminT}</strong> {$product.virtual_file_name|escape}</p>
		<form method="post" action="{$adminUrl}product?id={$idProduct}" class="d-inline mb-3" data-confirm-title="{'Digital file'|adminT}" data-confirm-message="{'Delete this digital file?'|adminT}">
			<input type="hidden" name="deleteVirtualFile" value="1">
			<input type="hidden" name="token" value="{$adminToken}">
			<button type="submit" class="btn btn-sm btn-outline-danger">{'Delete file'|adminT}</button>
		</form>
		{else}
		<p class="text-muted small mb-3">{'No digital file uploaded yet.'|adminT}</p>
		{/if}
		<form method="post" action="{$adminUrl}product?id={$idProduct}" enctype="multipart/form-data">
			<input type="hidden" name="uploadVirtualFile" value="1">
			<input type="hidden" name="token" value="{$adminToken}">
			<input type="file" name="virtual_file" class="form-control form-control-sm mb-2"{if !$product.virtual_file_name} required{/if}>
			<button type="submit" class="btn btn-sm btn-dark">{'Upload digital file'|adminT}</button>
		</form>
	</div>
	{/if}
</div>

{if !$isNew}
<div class="modal fade ml-modal" id="adminMediaLibraryModal" tabindex="-1" aria-labelledby="adminMediaLibraryTitle" aria-hidden="true"
	data-media-api="{$domain}api/admin-media.php"
	data-token="{$adminToken|escape}">
	<div class="modal-dialog modal-dialog-centered modal-xl">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="adminMediaLibraryTitle">{'File manager'|adminT}</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{'Close'|adminT}"></button>
			</div>

			<div class="ml-toolbar">
				<div class="ml-toolbar-group">
					<span class="ml-toolbar-label">{'Actions'|adminT}</span>
					<button type="button" class="btn btn-sm btn-outline-dark" data-ml-upload-btn title="{'Add new file'|adminT}">
						{'+ Add file'|adminT}
					</button>
					<button type="button" class="btn btn-sm btn-outline-secondary" data-ml-mkdir title="{'New folder'|adminT}">
						{'+ Folder'|adminT}
					</button>
					<button type="button" class="btn btn-sm btn-outline-secondary" data-ml-home="media" title="{'Media folder'|adminT}">
						Medya
					</button>
					<button type="button" class="btn btn-sm btn-outline-secondary" data-ml-home="document">{'Document folder'|adminT}</button>
					<input type="file" data-ml-upload accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.zip,.txt,.doc,.docx" multiple hidden>
				</div>
				<div class="ml-toolbar-group ms-auto">
					<span class="ml-toolbar-label">{'Filters'|adminT}</span>
					<input type="search" class="form-control form-control-sm" style="width:180px" placeholder="{'Filter...'|adminT}" data-ml-filter>
				</div>
			</div>

			<div class="ml-nav">
				<button type="button" class="btn btn-sm btn-outline-dark ml-up-btn" data-ml-up disabled title="{'Parent folder'|adminT}">
					<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6"/></svg>
					{'Parent folder'|adminT}
				</button>
				<div class="ml-breadcrumbs" data-ml-crumbs></div>
				<button type="button" class="btn btn-sm btn-outline-secondary" data-ml-refresh>{'Refresh'|adminT}</button>
			</div>

			<div class="ml-body">
				<div class="ml-grid" data-ml-grid>
					<div class="ml-loading">{'Loading…'|adminT}</div>
				</div>
			</div>

			<div class="ml-footer">
				<div>
					<div class="ml-footer-meta" data-ml-meta>{'Select an image or upload new'|adminT}</div>
					<p class="small text-muted mb-0 mt-1" data-ml-status></p>
				</div>
				<div class="ml-footer-actions">
					<button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">{'Cancel'|adminT}</button>
					<button type="button" class="btn btn-dark btn-sm d-none" data-ml-confirm disabled>{'Select'|adminT}</button>
					<button type="button" class="btn btn-dark btn-sm" data-ml-attach disabled>{'Add selected to product'|adminT}</button>
				</div>
			</div>
		</div>
	</div>
</div>
{/if}

<div class="modal fade" id="quickAddCategoryModal" tabindex="-1" aria-labelledby="quickAddCategoryModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="quickAddCategoryModalLabel">Kategori ekle</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{'Close'|adminT}"></button>
			</div>
			<div class="modal-body">
				<div class="mb-3">
					<label class="form-label" for="quickCategoryName">{'Category name'|adminT}</label>
					<input type="text" class="form-control" id="quickCategoryName" maxlength="64" required>
				</div>
				<div class="mb-0">
					<label class="form-label" for="quickCategoryParent">{'Parent category'|adminT}</label>
					<select class="form-select" id="quickCategoryParent">
						<option value="0">{'None (root)'|adminT}</option>
						{foreach $categoryOptions as $cat}
						<option value="{$cat.id_category}">{$cat.category_name|escape}</option>
						{/foreach}
					</select>
				</div>
				<div class="alert alert-danger py-2 mt-3 mb-0 d-none" id="quickCategoryError"></div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">{'Cancel'|adminT}</button>
				<button type="button" class="btn btn-dark btn-sm" id="quickCategorySaveBtn">{'Save'|adminT}</button>
			</div>
		</div>
	</div>
</div>

<div class="modal fade" id="quickAddBrandModal" tabindex="-1" aria-labelledby="quickAddBrandModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="quickAddBrandModalLabel">Marka ekle</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{'Close'|adminT}"></button>
			</div>
			<div class="modal-body">
				<div class="mb-0">
					<label class="form-label" for="quickBrandName">Marka adı</label>
					<input type="text" class="form-control" id="quickBrandName" maxlength="48" required>
				</div>
				<div class="alert alert-danger py-2 mt-3 mb-0 d-none" id="quickBrandError"></div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">{'Cancel'|adminT}</button>
				<button type="button" class="btn btn-dark btn-sm" id="quickBrandSaveBtn">{'Save'|adminT}</button>
			</div>
		</div>
	</div>
</div>

<script src="{$domain}templates/admin/js/product-variations.js?v={$smarty.now}"></script>
<script src="{$domain}templates/admin/js/product-options.js?v={$smarty.now}"></script>
<script src="{$domain}templates/admin/js/product-images.js?v={$smarty.now}"></script>
<script src="{$domain}templates/admin/js/media-picker.js?v={$smarty.now}"></script>
<script>
window.productCatalogQuickConfig = {
	adminUrl: '{$adminUrl|escape:'javascript'}product{if !$isNew}?id={$idProduct}{/if}',
	token: '{$adminToken|escape:'javascript'}',
	parentRootLabel: "{'None (root)'|adminT|escape:'javascript'}"
};
</script>
<script>
{literal}
(function(){var body=document.getElementById('personalizationFieldsBody'),add=document.getElementById('addPersonalizationField');if(!body||!add)return;function renumber(){body.querySelectorAll('.personalization-field-row').forEach(function(row,index){row.querySelectorAll('[name]').forEach(function(input){input.name=input.name.replace(/personalization_fields\[\d+\]/,'personalization_fields['+index+']')})})}add.addEventListener('click',function(){var index=body.querySelectorAll('.personalization-field-row').length,row=document.createElement('div');row.className='personalization-field-row row g-2 align-items-end border rounded p-2 mb-2 bg-white';row.innerHTML='<div class="col-md-5"><label class="form-label small">Alan başlığı</label><input class="form-control form-control-sm" name="personalization_fields['+index+'][label]" placeholder="Örn. Bardağa yazılacak isim"></div><div class="col-md-3"><label class="form-label small">Alan türü</label><select class="form-select form-select-sm" name="personalization_fields['+index+'][type]"><option value="text">Yazı</option><option value="date">Tarih</option><option value="image">Görsel</option></select></div><div class="col-md-2"><input type="hidden" name="personalization_fields['+index+'][required]" value="0"><label class="form-check small mb-2"><input class="form-check-input" type="checkbox" name="personalization_fields['+index+'][required]" value="1"> Zorunlu</label></div><div class="col-md-2 text-end"><button type="button" class="btn btn-sm btn-outline-danger personalization-field-remove">Kaldır</button></div>';body.appendChild(row)});body.addEventListener('click',function(e){var button=e.target.closest('.personalization-field-remove');if(button){button.closest('.personalization-field-row').remove();renumber()}})})();
{/literal}
</script>
<script src="{$domain}templates/admin/js/product-catalog-quick.js?v={$smarty.now}"></script>
<script>
(function () {
	var typeEl = document.getElementById('productType');
	var kindEl = document.getElementById('virtualKind');
	var kindWrap = document.getElementById('virtualKindWrap');
	var textWrap = document.getElementById('virtualTextWrap');
	var licenseWrap = document.getElementById('virtualLicenseWrap');
	var filePanel = document.getElementById('virtualFilePanel');
	var stockHint = document.getElementById('virtualStockHint');
	var stockInput = document.getElementById('productStock');
	var saleUnitEl = document.getElementById('saleUnit');
	var saleUnitWrap = document.getElementById('saleUnitWrap');
	var saleQtyMinWrap = document.getElementById('saleQtyMinWrap');
	var saleQtyStepWrap = document.getElementById('saleQtyStepWrap');
	var saleQtyMinEl = document.getElementById('saleQtyMin');
	var saleQtyStepEl = document.getElementById('saleQtyStep');
	var m2StockHint = document.getElementById('m2StockHint');
	var priceLabel = document.getElementById('productPriceLabel');
	var stockLabel = document.getElementById('productStockLabel');
	var hasVariationsEl = document.getElementById('hasVariations');
	var variationsWrap = document.getElementById('variationsWrap');
	var variationsPanel = document.getElementById('variationsPanel');
	var tabButtons = document.querySelectorAll('.pe-tab-btn');
	var tabPanes = document.querySelectorAll('.pe-tab-pane');
	var activeTab = 'general';

	function switchTab(tabName) {
		activeTab = tabName;

		tabButtons.forEach(function (btn) {
			var isActive = btn.getAttribute('data-tab') === tabName;
			btn.classList.toggle('pe-tab-btn--active', isActive);
			btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
		});

		tabPanes.forEach(function (pane) {
			var isActive = pane.getAttribute('data-tab') === tabName;
			pane.classList.toggle('pe-tab-pane--active', isActive);
		});
	}

	function fieldLabel(el) {
		if (!el) {
			return '';
		}
		if (el.id) {
			var forLabel = document.querySelector('label[for="' + el.id + '"]');
			if (forLabel) {
				return forLabel.textContent.replace(/\*/g, '').replace(/\s+/g, ' ').trim();
			}
		}
		var wrap = el.closest('.col-md-3, .col-md-4, .col-md-6, .col-md-8, .mb-3, .pe-card');
		var label = wrap ? wrap.querySelector('.form-label, label') : null;
		if (label) {
			return label.textContent.replace(/\*/g, '').replace(/\s+/g, ' ').trim();
		}
		return (el.getAttribute('placeholder') || '').trim();
	}

	function revealInvalidField(el) {
		var pane = el.closest('.pe-tab-pane');
		if (pane && pane.getAttribute('data-tab')) {
			switchTab(pane.getAttribute('data-tab'));
		}
		var langPane = el.closest('.tab-pane');
		if (langPane && !langPane.classList.contains('active') && langPane.id) {
			var langBtn = document.querySelector('[data-bs-target="#' + langPane.id + '"]');
			if (langBtn) {
				langBtn.click();
			}
		}
	}

	var productForm = document.getElementById('productForm');
	var requiredMsg = {'This field is required'|adminT|@json_encode nofilter};
	if (productForm) {
		productForm.setAttribute('novalidate', 'novalidate');
		productForm.addEventListener('submit', function (e) {
			if (productForm.checkValidity()) {
				return;
			}
			e.preventDefault();
			e.stopPropagation();
			var invalid = productForm.querySelector(':invalid');
			if (!invalid) {
				return;
			}
			revealInvalidField(invalid);
			window.setTimeout(function () {
				try {
					invalid.focus();
					invalid.scrollIntoView({ block: 'center', behavior: 'smooth' });
				} catch (err) {}
				if (typeof invalid.reportValidity === 'function') {
					invalid.reportValidity();
				}
				var label = fieldLabel(invalid);
				var message = label ? (label + ' — ' + requiredMsg) : requiredMsg;
				if (window.AdminToast) {
					AdminToast.show(message, 'warning');
				}
			}, 60);
		});
	}

	tabButtons.forEach(function (btn) {
		btn.addEventListener('click', function () {
			var tabName = btn.getAttribute('data-tab');
			if (tabName && btn.style.display !== 'none') {
				switchTab(tabName);
			}
		});
	});

	var shopDomain = {$domain|@json_encode nofilter};
	var productId = {$idProduct|default:0};

	function truncatePreviewText(str, max) {
		str = String(str || '').trim();
		if (str.length <= max) {
			return str;
		}
		return str.slice(0, max - 1).trim() + '\u2026';
	}

	function seoSlugPart(lang) {
		var slugEl = document.querySelector('.js-seo-slug[data-lang="' + lang + '"]');
		var slug = slugEl ? slugEl.value.trim() : '';
		if (slug) {
			return slug;
		}
		var nameEl = document.querySelector('.js-product-name[data-lang="' + lang + '"]');
		var name = nameEl ? nameEl.value.trim() : '';
		if (!name) {
			return 'ornek-urun';
		}
		return name.toLowerCase()
			.replace(/[\u0131\u0130]/g, 'i')
			.replace(/[\u015f\u015e]/g, 's')
			.replace(/[\u011f\u011e]/g, 'g')
			.replace(/[\u00fc\u00dc]/g, 'u')
			.replace(/[\u00f6\u00d6]/g, 'o')
			.replace(/[\u00e7\u00c7]/g, 'c')
			.replace(/[^a-z0-9]+/g, '-')
			.replace(/^-+|-+$/g, '')
			.replace(/-+/g, '-') || 'ornek-urun';
	}

	function updateGooglePreview(lang) {
		var preview = document.querySelector('.js-google-preview[data-lang="' + lang + '"]');
		if (!preview) {
			return;
		}
		var titleEl = preview.querySelector('.js-google-preview-title');
		var urlEl = preview.querySelector('.js-google-preview-url');
		var descEl = preview.querySelector('.js-google-preview-desc');
		var metaTitle = document.querySelector('.js-seo-meta-title[data-lang="' + lang + '"]');
		var metaDesc = document.querySelector('.js-seo-meta-desc[data-lang="' + lang + '"]');
		var productName = document.querySelector('.js-product-name[data-lang="' + lang + '"]');
		var shortDesc = document.querySelector('.js-product-short-desc[data-lang="' + lang + '"]');
		var title = (metaTitle && metaTitle.value.trim()) || (productName && productName.value.trim()) || '';
		var desc = (metaDesc && metaDesc.value.trim()) || (shortDesc && shortDesc.value.trim()) || '';
		var catSelect = document.getElementById('productCategorySelect');
		var catLink = 'kategori';
		if (catSelect && catSelect.selectedIndex >= 0) {
			var opt = catSelect.options[catSelect.selectedIndex];
			catLink = opt.getAttribute('data-category-link') || catLink;
		}
		var idPart = productId > 0 ? productId : 123;
		var displayUrl = shopDomain.replace(/\/$/, '') + '/' + catLink + '/' + seoSlugPart(lang) + '-' + idPart;
		if (titleEl) {
			titleEl.textContent = truncatePreviewText(title, 60);
		}
		if (urlEl) {
			urlEl.textContent = truncatePreviewText(displayUrl, 78);
		}
		if (descEl) {
			descEl.textContent = truncatePreviewText(desc, 160);
		}
	}

	function refreshAllGooglePreviews() {
		document.querySelectorAll('.js-google-preview[data-lang]').forEach(function (el) {
			updateGooglePreview(el.getAttribute('data-lang'));
		});
	}

	if (productForm) {
		productForm.addEventListener('input', function (e) {
			var t = e.target;
			if (!t || !t.classList) {
				return;
			}
			if (t.classList.contains('js-seo-meta-title') || t.classList.contains('js-seo-meta-desc')
				|| t.classList.contains('js-seo-slug') || t.classList.contains('js-product-name')
				|| t.classList.contains('js-product-short-desc')) {
				var lang = t.getAttribute('data-lang');
				if (lang) {
					updateGooglePreview(lang);
				}
			}
		});
		productForm.addEventListener('change', function (e) {
			if (e.target && e.target.id === 'productCategorySelect') {
				refreshAllGooglePreviews();
			}
		});
	}
	refreshAllGooglePreviews();

	function refreshCombinationsTab() {
		var show = !!(hasVariationsEl && hasVariationsEl.checked && typeEl
			&& typeEl.value !== 'virtual' && typeEl.value !== 'pack');
		if (variationsWrap) {
			variationsWrap.style.display = show ? '' : 'none';
		}
		if (variationsPanel) {
			variationsPanel.style.display = show ? '' : 'none';
		}
	}

	function refreshSaleUnitFields() {
		var isPhysical = typeEl && typeEl.value === 'physical';
		var isM2 = isPhysical && saleUnitEl && saleUnitEl.value === 'm2';

		if (saleUnitWrap) saleUnitWrap.style.display = isPhysical ? '' : 'none';
		if (saleQtyMinWrap) saleQtyMinWrap.style.display = isM2 ? '' : 'none';
		if (saleQtyStepWrap) saleQtyStepWrap.style.display = isM2 ? '' : 'none';
		if (saleQtyMinEl) saleQtyMinEl.disabled = !isM2;
		if (saleQtyStepEl) saleQtyStepEl.disabled = !isM2;
		if (m2StockHint) m2StockHint.style.display = isM2 ? '' : 'none';
		if (priceLabel) {
			priceLabel.textContent = isM2
				? "{'Sale price (per m²)'|adminT|escape:'javascript'}"
				: "{'Sale price'|adminT|escape:'javascript'}";
		}
		if (stockLabel) {
			stockLabel.textContent = isM2
				? "{'Stock (m²)'|adminT|escape:'javascript'}"
				: "{'Stock'|adminT|escape:'javascript'}";
		}
	}

	function refreshVirtualFields() {
		var isVirtual = typeEl && typeEl.value === 'virtual';
		var isPack = typeEl && typeEl.value === 'pack';
		var kind = kindEl ? kindEl.value : '';

		if (kindWrap) kindWrap.style.display = isVirtual ? '' : 'none';
		if (textWrap) textWrap.style.display = isVirtual && kind === 'text' ? '' : 'none';
		if (licenseWrap) licenseWrap.style.display = isVirtual && kind === 'license' ? '' : 'none';
		if (filePanel) filePanel.style.display = isVirtual && kind === 'download' ? '' : 'none';
		if (stockHint) stockHint.style.display = isVirtual ? '' : 'none';
		if (stockInput) {
			stockInput.readOnly = (isVirtual && kind === 'license') || isPack;
			stockInput.title = isPack ? 'Set stoğu bileşenlerden hesaplanır' : '';
		}

		if (window.ProductVariations) {
			window.ProductVariations.refreshForProductType(isVirtual || isPack);
		}

		refreshCombinationsTab();
		refreshSaleUnitFields();
	}

	window.refreshVirtualFields = refreshVirtualFields;

	if (typeEl) typeEl.addEventListener('change', refreshVirtualFields);
	if (kindEl) kindEl.addEventListener('change', refreshVirtualFields);
	if (saleUnitEl) saleUnitEl.addEventListener('change', refreshSaleUnitFields);
	if (hasVariationsEl) {
		hasVariationsEl.addEventListener('change', refreshCombinationsTab);
	}
	refreshVirtualFields();
})();

(function() {
	var i18n = {
		empty: {'License key cannot be empty'|adminT|@json_encode nofilter},
		updateFail: {'Could not update license key'|adminT|@json_encode nofilter},
		deleteFail: {'Could not delete license key'|adminT|@json_encode nofilter},
		deleteConfirm: {'This license key will be deleted. Continue?'|adminT|@json_encode nofilter},
		deleteTitle: {'Delete'|adminT|@json_encode nofilter}
	};

	function toast(message, type) {
		if (window.AdminToast) {
			AdminToast.show(message, type || 'danger');
		}
	}

	document.querySelectorAll('.btn-edit-license').forEach(function(btn) {
		btn.addEventListener('click', function(e) {
			e.preventDefault();
			var id = this.getAttribute('data-id');
			var row = document.getElementById('licenseRow_' + id);
			if (!row) return;
			
			row.querySelector('.license-text').classList.add('d-none');
			row.querySelector('.license-input').classList.remove('d-none');
			row.querySelector('.btn-edit-license').classList.add('d-none');
			row.querySelector('.btn-save-license').classList.remove('d-none');
		});
	});

	document.querySelectorAll('.btn-save-license').forEach(function(btn) {
		btn.addEventListener('click', function(e) {
			e.preventDefault();
			var id = this.getAttribute('data-id');
			var row = document.getElementById('licenseRow_' + id);
			if (!row) return;
			
			var newKey = row.querySelector('.license-input').value;
			if (!newKey.trim()) {
				toast(i18n.empty, 'warning');
				return;
			}
			
			var formData = new FormData();
			formData.append('updateLicense', '1');
			formData.append('id_license', id);
			formData.append('license_key', newKey);
			formData.append('token', document.querySelector('input[name="token"]').value);

			if (window.AdminBusy) {
				AdminBusy.start(this);
			}

			var saveBtn = this;
			fetch('', {
				method: 'POST',
				body: formData
			}).then(function (res) { return res.json(); }).then(function (data) {
				if (data.success) {
					row.querySelector('.license-text').textContent = newKey;
					row.querySelector('.license-text').classList.remove('d-none');
					row.querySelector('.license-input').classList.add('d-none');
					row.querySelector('.btn-edit-license').classList.remove('d-none');
					row.querySelector('.btn-save-license').classList.add('d-none');
				} else {
					toast(i18n.updateFail, 'danger');
				}
			}).catch(function () {
				toast(i18n.updateFail, 'danger');
			}).finally(function () {
				if (window.AdminBusy) {
					AdminBusy.stop(saveBtn);
				}
			});
		});
	});

	document.querySelectorAll('.btn-delete-license').forEach(function(btn) {
		btn.addEventListener('click', function(e) {
			e.preventDefault();
			var deleteBtn = this;
			var id = deleteBtn.getAttribute('data-id');
			var ask = window.AdminConfirm && AdminConfirm.ask
				? AdminConfirm.ask({ title: i18n.deleteTitle, message: i18n.deleteConfirm })
				: Promise.resolve(false);

			ask.then(function (ok) {
				if (!ok) {
					return;
				}

				var row = document.getElementById('licenseRow_' + id);
				var formData = new FormData();
				formData.append('deleteLicense', '1');
				formData.append('id_license', id);
				formData.append('token', document.querySelector('input[name="token"]').value);

				if (window.AdminBusy) {
					AdminBusy.start(deleteBtn);
				}

				fetch('', {
					method: 'POST',
					body: formData
				}).then(function (res) { return res.json(); }).then(function (data) {
					if (data.success) {
						row.remove();
					} else {
						toast(i18n.deleteFail, 'danger');
					}
				}).catch(function () {
					toast(i18n.deleteFail, 'danger');
				}).finally(function () {
					if (window.AdminBusy) {
						AdminBusy.stop(deleteBtn);
					}
				});
			});
		});
	});
})();
</script>
<script>
(function () {
	function syncProductExtraCategories() {
		var main = document.getElementById('productCategorySelect');
		var extras = document.getElementById('extraCategoryList');
		if (!main || !extras) {
			return;
		}
		var id = String(main.value || '');
		extras.querySelectorAll('[data-extra-cat]').forEach(function (row) {
			var isMain = String(row.getAttribute('data-extra-cat')) === id;
			row.style.display = isMain ? 'none' : '';
			if (isMain) {
				var cb = row.querySelector('input[type="checkbox"]');
				if (cb) {
					cb.checked = false;
				}
			}
		});
	}
	window.syncProductExtraCategories = syncProductExtraCategories;
	var main = document.getElementById('productCategorySelect');
	if (main) {
		main.addEventListener('change', syncProductExtraCategories);
	}
	syncProductExtraCategories();
})();
</script>
