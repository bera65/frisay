(function () {
	if (!window.__dashboardCharts || typeof Chart === 'undefined') {
		return;
	}

	Chart.defaults.font.family = '"Inter", system-ui, -apple-system, sans-serif';
	Chart.defaults.color = '#64748b';
	Chart.defaults.borderColor = '#e5e7eb';

	function formatMoney(v) {
		return Number(v || 0).toLocaleString('tr-TR', {
			minimumFractionDigits: 2,
			maximumFractionDigits: 2
		}) + ' ₺';
	}

	function formatInt(v) {
		return Number(v || 0).toLocaleString('tr-TR');
	}

	// —— Daily sales (store + marketplace) ——
	(function renderDailySales() {
		var chartData = window.__dashboardCharts.dailySales || null;
		var el = document.getElementById('chartDailySales');

		if (!chartData || !el || !chartData.labels || !chartData.labels.length) {
			return;
		}

		var storeValues = (chartData.data || []).map(function (v) {
			return Number(v) || 0;
		});
		var mpValues = (chartData.marketplace_data || []).map(function (v) {
			return Number(v) || 0;
		});

		new Chart(el, {
			type: 'line',
			data: {
				labels: chartData.labels,
				datasets: [
					{
						label: chartData.store_label || 'Store sales',
						data: storeValues,
						borderColor: '#2457C5',
						backgroundColor: 'rgba(36, 87, 197, 0.08)',
						borderWidth: 3,
						tension: 0.4,
						fill: false,
						pointRadius: 0,
						pointHoverRadius: 5,
						pointHoverBackgroundColor: '#2457C5'
					},
					{
						label: chartData.marketplace_label || 'Marketplace sales',
						data: mpValues,
						borderColor: chartData.marketplace_color || '#F5A623',
						backgroundColor: 'rgba(245, 166, 35, 0.08)',
						borderWidth: 3,
						tension: 0.4,
						fill: false,
						pointRadius: 0,
						pointHoverRadius: 5,
						pointHoverBackgroundColor: '#F5A623'
					}
				]
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				interaction: {
					mode: 'index',
					intersect: false
				},
				plugins: {
					legend: {
						display: true,
						position: 'bottom',
						labels: {
							boxWidth: 12,
							boxHeight: 12,
							borderRadius: 3,
							useBorderRadius: true,
							padding: 16,
							font: { size: 12, weight: '500', family: '"Inter", system-ui, sans-serif' },
							color: '#64748b'
						}
					},
					tooltip: {
						backgroundColor: '#0f172a',
						padding: 12,
						cornerRadius: 10,
						callbacks: {
							label: function (ctx) {
								var name = ctx.dataset.label || '';
								return ' ' + name + ': ₺' + Number(ctx.raw || 0).toLocaleString('tr-TR', {
									minimumFractionDigits: 2,
									maximumFractionDigits: 2
								});
							}
						}
					}
				},
				scales: {
					x: {
						grid: { display: false },
						ticks: {
							font: { size: 11, weight: '500', family: '"Inter", system-ui, sans-serif' },
							color: '#64748B',
							maxRotation: 45,
							minRotation: 0,
							autoSkip: true,
							maxTicksLimit: 14
						}
					},
					y: {
						beginAtZero: true,
						border: { display: false },
						grid: { color: '#F1F5F9' },
						ticks: {
							font: { size: 11, weight: '500', family: '"Inter", system-ui, sans-serif' },
							color: '#94A3B8',
							callback: function (value) {
								return '₺' + Number(value).toLocaleString('tr-TR', {
									maximumFractionDigits: 0
								});
							}
						}
					}
				}
			}
		});
	})();

	// —— Marketplace sales waterfall (floating horizontal bars) ——
	(function renderMpSales() {
		var mp = window.__dashboardCharts.mpSales || null;
		var canvas = document.getElementById('chartMpSales');
		if (!mp || !canvas) {
			return;
		}

		var items = mp.items || [];
		if (!items.length) {
			return;
		}

		var labels = [];
		var ranges = [];
		var colors = [];
		var meta = [];
		var running = 0;

		items.forEach(function (item) {
			var start = running;
			var end = running + (parseFloat(item.revenue) || 0);
			labels.push(item.name || item.key || '');
			ranges.push([start, end]);
			colors.push(item.color || '#64748b');
			meta.push({
				orders: item.orders || 0,
				revenue: parseFloat(item.revenue) || 0,
				isTotal: false
			});
			running = end;
		});

		labels.push('Toplam');
		ranges.push([0, parseFloat(mp.total) || running]);
		colors.push('#94a3b8');
		meta.push({
			orders: 0,
			revenue: parseFloat(mp.total) || running,
			isTotal: true
		});

		var barLabelPlugin = {
			id: 'mpBarLabels',
			afterDatasetsDraw: function (chartInstance) {
				var ctx2 = chartInstance.ctx;
				var meta0 = chartInstance.getDatasetMeta(0);
				if (!meta0 || !meta0.data) {
					return;
				}

				ctx2.save();
				ctx2.font = '600 12px Inter, system-ui, sans-serif';
				ctx2.textBaseline = 'middle';

				meta0.data.forEach(function (bar, i) {
					var info = meta[i];
					if (!info) {
						return;
					}
					var text = info.isTotal
						? formatMoney(info.revenue)
						: (formatInt(info.orders) + ' sipariş, ' + formatMoney(info.revenue));

					var x = Math.max(bar.x, bar.base) + 10;
					var y = bar.y;
					var chartRight = chartInstance.chartArea.right - 8;
					var textWidth = ctx2.measureText(text).width;
					var barWidth = Math.abs(bar.x - bar.base);

					if (!info.isTotal && barWidth > textWidth + 24) {
						ctx2.fillStyle = '#ffffff';
						ctx2.fillText(text, Math.min(bar.base, bar.x) + 12, y);
					} else {
						ctx2.fillStyle = '#0f172a';
						if (x + textWidth > chartRight) {
							x = chartRight - textWidth;
						}
						ctx2.fillText(text, x, y);
					}
				});
				ctx2.restore();
			}
		};

		var rowH = 44;
		if (canvas.parentElement) {
			canvas.parentElement.style.height = Math.max(220, (labels.length * rowH) + 56) + 'px';
		}

		new Chart(canvas, {
			type: 'bar',
			data: {
				labels: labels,
				datasets: [{
					data: ranges,
					backgroundColor: colors,
					borderSkipped: false,
					borderRadius: 6,
					barThickness: 28,
					maxBarThickness: 32
				}]
			},
			options: {
				indexAxis: 'y',
				responsive: true,
				maintainAspectRatio: false,
				plugins: {
					legend: { display: false },
					tooltip: {
						backgroundColor: '#0f172a',
						padding: 12,
						cornerRadius: 10,
						callbacks: {
							label: function (ctx) {
								var info = meta[ctx.dataIndex];
								if (!info) {
									return '';
								}
								if (info.isTotal) {
									return ' Toplam: ' + formatMoney(info.revenue);
								}
								return ' ' + formatInt(info.orders) + ' sipariş · ' + formatMoney(info.revenue);
							}
						}
					}
				},
				scales: {
					x: {
						beginAtZero: true,
						grid: { color: 'rgba(229, 231, 235, 0.95)', drawBorder: false },
						border: { display: false },
						ticks: {
							callback: function (v) {
								return Number(v).toLocaleString('tr-TR', {
									minimumFractionDigits: 2,
									maximumFractionDigits: 2
								}) + ' ₺';
							},
							maxTicksLimit: 5,
							font: { size: 11, weight: '500' },
							color: '#94A3B8'
						}
					},
					y: {
						grid: { display: false },
						border: { display: false },
						ticks: {
							font: { weight: '600', size: 13 },
							color: '#0f172a'
						}
					}
				}
			},
			plugins: [barLabelPlugin]
		});
	})();

	(function renderRetailChart() {
		var pack = window.__dashboardCharts.retail || null;
		var el = document.getElementById('nxSalesChart');
		if (!pack || !el) {
			return;
		}

		var range = '7';
		var chart = null;

		function current() {
			return pack[range] || pack['7'] || {};
		}

		function syncText() {
			var series = current();
			var title = document.getElementById('nxChartTitle');
			if (title) {
				title.textContent = range === '30' ? (pack.range30Title || '') : (pack.range7Title || '');
			}
			var rev = document.querySelector('[data-nx-rev]');
			var profit = document.querySelector('[data-nx-profit]');
			var mp = document.querySelector('[data-nx-mp]');
			if (rev) rev.textContent = series.revenue_formatted || '';
			if (profit) profit.textContent = series.profit_formatted || '';
			if (mp) mp.textContent = series.marketplace_formatted || '';
		}

		function paint() {
			var series = current();
			syncText();
			if (chart) {
				chart.data.labels = series.labels || [];
				chart.data.datasets[0].data = series.revenue || [];
				chart.data.datasets[1].data = series.profit || [];
				chart.data.datasets[2].data = series.marketplace || [];
				chart.update();
				return;
			}

			chart = new Chart(el, {
				type: 'line',
				data: {
					labels: series.labels || [],
					datasets: [
						{
							data: series.revenue || [],
							borderColor: '#22c55e',
							backgroundColor: '#22c55e',
							borderWidth: 2.5,
							tension: 0.35,
							pointRadius: 3.5,
							pointHoverRadius: 5,
							pointBackgroundColor: '#22c55e',
							pointBorderColor: '#fff',
							pointBorderWidth: 1.5
						},
						{
							data: series.profit || [],
							borderColor: '#f5a524',
							backgroundColor: '#f5a524',
							borderWidth: 2.5,
							tension: 0.35,
							pointRadius: 3.5,
							pointHoverRadius: 5,
							pointBackgroundColor: '#f5a524',
							pointBorderColor: '#fff',
							pointBorderWidth: 1.5
						},
						{
							data: series.marketplace || [],
							borderColor: '#7c5cfc',
							backgroundColor: '#7c5cfc',
							borderWidth: 2.5,
							tension: 0.35,
							pointRadius: 3,
							pointHoverRadius: 5,
							pointBackgroundColor: '#7c5cfc',
							pointBorderColor: '#fff',
							pointBorderWidth: 1.5
						}
					]
				},
				options: {
					responsive: true,
					maintainAspectRatio: false,
					interaction: { mode: 'index', intersect: false },
					plugins: {
						legend: { display: false },
						tooltip: {
							backgroundColor: '#0f172a',
							padding: 10,
							cornerRadius: 8,
							callbacks: {
								label: function (ctx) {
									return ' ' + formatMoney(ctx.raw);
								}
							}
						}
					},
					scales: {
						x: {
							grid: { display: false },
							border: { display: false },
							ticks: { color: '#98a2b3', font: { size: 11, weight: '500' }, maxTicksLimit: 8 }
						},
						y: {
							beginAtZero: true,
							border: { display: false },
							grid: { color: '#f2f4f7' },
							ticks: {
								color: '#98a2b3',
								font: { size: 11, weight: '500' },
								maxTicksLimit: 5,
								callback: function (value) {
									return Number(value).toLocaleString('tr-TR', { maximumFractionDigits: 0 });
								}
							}
						}
					}
				}
			});
			window.__nxRetailChart = chart;
		}

		document.querySelectorAll('[data-nx-range]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				range = btn.getAttribute('data-nx-range') || '7';
				document.querySelectorAll('[data-nx-range]').forEach(function (other) {
					other.classList.toggle('is-active', other === btn);
				});
				paint();
			});
		});

		paint();
	})();
})();
