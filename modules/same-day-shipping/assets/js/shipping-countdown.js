(() => {
	'use strict';

	const banners = [...document.querySelectorAll('[data-shipping-schedule]')];
	if (!banners.length) {
		return;
	}

	const clock = new Intl.DateTimeFormat('en-GB', {
		timeZone: 'Europe/Istanbul',
		weekday: 'short',
		hour: '2-digit',
		minute: '2-digit',
		second: '2-digit',
		hourCycle: 'h23'
	});
	const weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
	const widgets = banners.map(banner => {
		const locale = banner.dataset.shippingLocale || 'en';
		return {
			banner,
			hours: JSON.parse(banner.dataset.shippingSchedule),
			messages: banner.dataset.shippingMessages ? JSON.parse(banner.dataset.shippingMessages) : {
				today: 'Ships today',
				tomorrow: 'Ships tomorrow',
				weekday: 'Ships on {day}',
				remaining: 'Order within {time}.'
			},
			weekday: new Intl.DateTimeFormat(locale, { timeZone: 'Europe/Istanbul', weekday: 'long' }),
			units: Object.fromEntries(['day', 'hour', 'minute', 'second'].map(unit => [
				unit,
				new Intl.NumberFormat(locale, { style: 'unit', unit, unitDisplay: 'short' })
			])),
			day: banner.querySelector('.frisay-shipping-countdown__day'),
			message: banner.querySelector('.frisay-shipping-countdown__message')
		};
	});

	function nextDispatch(hours, today, elapsed) {
		for (let offset = 0; offset <= 7; offset++) {
			const day = (today + offset) % 7;
			if (!hours[day + 1]) {
				continue;
			}
			const [hour, minute] = hours[day + 1].split(':').map(Number);
			const seconds = (offset * 1440 + hour * 60 + minute) * 60 - elapsed;
			if (seconds > 0) {
				return { offset, seconds };
			}
		}
		return null;
	}

	function formatRemaining(seconds, units) {
		if (seconds < 60) {
			return units.second.format(seconds);
		}
		const minutes = Math.floor(seconds / 60);
		const days = Math.floor(minutes / 1440);
		const hours = Math.floor(minutes / 60) % 24;
		return [
			days ? units.day.format(days) : '',
			hours ? units.hour.format(hours) : '',
			minutes % 60 ? units.minute.format(minutes % 60) : ''
		].filter(Boolean).join(' ');
	}

	function update() {
		const now = new Date();
		const time = Object.fromEntries(clock.formatToParts(now).map(part => [part.type, part.value]));
		const today = weekdays.indexOf(time.weekday);
		const elapsed = Number(time.hour) * 3600 + Number(time.minute) * 60 + Number(time.second);
		for (const widget of widgets) {
			const next = nextDispatch(widget.hours, today, elapsed);
			if (!next) {
				widget.banner.hidden = true;
				continue;
			}
			const { messages } = widget;
			const title = [messages.today, messages.tomorrow][next.offset] || messages.weekday.replace(
				'{day}', widget.weekday.format(now.getTime() + next.offset * 86400000)
			);
			const message = messages.remaining.replace('{time}', formatRemaining(next.seconds, widget.units));
			if (widget.day.textContent !== title) {
				widget.day.textContent = title;
			}
			if (widget.message.textContent !== message) {
				widget.message.textContent = message;
			}
			widget.banner.hidden = false;
		}
	}

	update();
	setInterval(update, 1000);
})();
