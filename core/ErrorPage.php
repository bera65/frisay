<?php

final class ErrorPage
{
	private static bool $debug = false;
	private static int $bufferLevel = 0;

	public static function register(): void
	{
		self::$bufferLevel = ob_get_level();
		ini_set('display_errors', '0');
		ini_set('display_startup_errors', '0');
		set_exception_handler([self::class, 'handleException']);
		register_shutdown_function([self::class, 'handleShutdown']);
	}

	public static function configure(bool $debug, string $logFile): void
	{
		self::$debug = $debug;
		ini_set('display_errors', '0');
		ini_set('display_startup_errors', '0');
		ini_set('log_errors', '1');
		ini_set('error_log', $logFile);
	}

	public static function handleException(Throwable $error, int $status = 500): void
	{
		error_log(sprintf('%s: %s in %s:%d', get_class($error), $error->getMessage(), $error->getFile(), $error->getLine()));
		self::render($status, get_class($error), $error->getMessage(), $error->getFile(), $error->getLine(), $error->getTrace());
	}

	public static function handleShutdown(): void
	{
		$error = error_get_last();
		$fatalTypes = [
			E_ERROR => 'E_ERROR',
			E_PARSE => 'E_PARSE',
			E_CORE_ERROR => 'E_CORE_ERROR',
			E_COMPILE_ERROR => 'E_COMPILE_ERROR',
			E_USER_ERROR => 'E_USER_ERROR',
			E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR',
		];

		if ($error !== null && isset($fatalTypes[$error['type']])) {
			self::render(500, $fatalTypes[$error['type']], $error['message'], $error['file'], $error['line']);
		}
	}

	private static function render(int $status, string $type, string $message, string $file, int $line, array $trace = []): void
	{
		if (headers_sent()) {
			return;
		}

		http_response_code($status);
		while (ob_get_level() > self::$bufferLevel) {
			if (!(ob_get_status()['flags'] & PHP_OUTPUT_HANDLER_REMOVABLE)) {
				return;
			}
			ob_end_clean();
		}

		$json = stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
			|| strcasecmp($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '', 'XMLHttpRequest') === 0;
		foreach (headers_list() as $header) {
			if (stripos($header, 'Content-Type: application/json') === 0) {
				$json = true;
			}
		}

		header_remove('Location');
		header_remove('Content-Length');
		header_remove('Content-Encoding');
		header_remove('Content-Disposition');
		header('Cache-Control: no-store, private');
		http_response_code($status);

		$title = $status === 503 ? 'Hizmet geçici olarak kullanılamıyor' : 'Bir hata oluştu';
		if ($json) {
			header('Content-Type: application/json; charset=UTF-8');
			echo json_encode(['success' => false, 'message' => $title], JSON_UNESCAPED_UNICODE);
			return;
		}

		header('Content-Type: text/html; charset=UTF-8');
		$showDetails = self::$debug && class_exists('Admin') && Admin::isLoggedIn();
		$escape = static function (string $value): string {
			return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
		};
		?>
<!doctype html>
<html lang="tr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= $status ?> · FriSay</title>
	<style>
		*{box-sizing:border-box}
		body{margin:0;background:#f5f3ff;color:#221942;font:16px/1.55 system-ui,sans-serif;padding:clamp(1rem,5vw,4rem)}
		main{max-width:56rem;margin:auto;background:#fff;border-top:5px solid #5b2cde;border-radius:1rem;padding:clamp(1.25rem,5vw,3rem);box-shadow:0 12px 36px #22194214}
		.brand{color:#5b2cde;font-weight:750;margin:0}
		h1{font-size:clamp(1.6rem,4vw,2.5rem);line-height:1.15;margin:.65rem 0}
		h2{font-size:1.15rem}
		dl,ol{background:#f5f3ff;border-radius:.65rem;padding:1rem;overflow-wrap:anywhere}
		dt{font-weight:700}
		dd{margin:0 0 .65rem;white-space:pre-wrap}
		dd:last-child{margin-bottom:0}
		ol{padding-inline-start:2.5rem}
		li+li{margin-top:.5rem}
	</style>
</head>
<body>
	<main>
		<p class="brand">FriSay · HTTP <?= $status ?></p>
		<h1><?= $escape($title) ?></h1>
		<?php if ($showDetails): ?>
			<dl>
				<dt>Hata türü</dt><dd><?= $escape($type) ?></dd>
				<dt>Hata mesajı</dt><dd><?= $escape($message) ?></dd>
				<dt>Dosya ve satır</dt><dd><code><?= $escape($file) ?>:<?= $line ?></code></dd>
			</dl>
			<?php if ($trace !== []): ?>
				<h2>Çağrı zinciri</h2>
				<ol>
					<?php foreach (array_slice($trace, 0, 30) as $frame): ?>
						<li><code><?= $escape(($frame['class'] ?? '') . ($frame['type'] ?? '') . $frame['function']) ?>()</code>
							<?php if (isset($frame['file'], $frame['line'])): ?>
								<br><code><?= $escape($frame['file']) ?>:<?= (int) $frame['line'] ?></code>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
		<?php else: ?>
			<p>İşleminiz tamamlanamadı. Lütfen daha sonra tekrar deneyin.</p>
		<?php endif; ?>
	</main>
</body>
</html>
		<?php
	}
}
