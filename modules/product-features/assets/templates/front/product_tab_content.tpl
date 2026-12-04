<div class="tab-pane fade" id="productFeatures" role="tabpanel">
	<table class="pf-specs">
		<tbody>
			{foreach $featureItems as $item}
			<tr>
				<th scope="row">{$item.name|escape}</th>
				<td>{$item.value|escape}</td>
			</tr>
			{/foreach}
		</tbody>
	</table>
</div>
