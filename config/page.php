<?php
	class Page{    
		public static function add($pageName, $pageTitle = NULL, $css = false, $js = false, $pageDesc = NULL, $noLayout = false)    
		{        
			global $smarty, $domain;

			$pageTitle = $pageTitle ?? '';
			$pageDesc = $pageDesc ?? '';
			$documentTitle = class_exists('Seo', false)
				? Seo::formatDocumentTitle((string) $pageTitle, (string) $pageName)
				: (string) $pageTitle;
			$canonicalUrl = class_exists('Seo', false)
				? rtrim((string) $domain, '/') . Seo::requestPath()
				: rtrim((string) $domain, '/') . '/';

			$smarty->assign([            
				'pageName'  => $pageName,            
				'css'       => $css,            
				'js'        => $js,            
				'pageTitle' => $pageTitle,
				'documentTitle' => $documentTitle,
				'pageDesc' 	=> $pageDesc,
				'canonicalUrl' => $canonicalUrl,
				'hreflangLinks' => class_exists('Lang', false) ? Lang::alternateLinks() : [],
				'robotsMeta' => class_exists('Seo', false) ? Seo::robotsFor((string) $pageName) : 'index, follow',
			]);

			$pageSchemas = $smarty->getTemplateVars('schemaJsonLd');
			$pageSchemas = is_array($pageSchemas) ? $pageSchemas : [];
			$smarty->assign('schemaJsonLd', array_merge(
				SchemaOrg::getGlobalScripts((string) $documentTitle, (string) $pageDesc),
				$pageSchemas
			));

			if (class_exists('Performance', false)) {
				Performance::assignThemeStylesheets($smarty);
			}

			$prefix = '';
			if ($noLayout)
				$prefix = '-login';
			$template = _THEME_BASE_DIR_ . $pageName . '.tpl';
			if ($pageName === 'home' && !$noLayout) {
				foreach (['front.home.source', 'front.home.template'] as $hook) {
					foreach (Module::runHook($hook, [$smarty]) as $candidate) {
						if (is_string($candidate) && is_file($candidate)) {
							$template = 'file:' . $candidate;
							break 2;
						}
					}
				}
			}
			$smarty->display(_THEME_BASE_DIR_ . 'header'.$prefix.'.tpl');
			$smarty->display($template);
			$smarty->display(_THEME_BASE_DIR_ . 'footer'.$prefix.'.tpl');
		}
	}
