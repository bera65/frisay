<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="1.0" xmlns:xsl="http://www.w3.org/1999/XSL/Transform" xmlns:s="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
	<xsl:output method="html" encoding="UTF-8" indent="yes"/>
	<xsl:template match="/">
		<html>
			<head>
				<meta charset="UTF-8"/>
				<title>Sitemap</title>
				<style>
					body { margin: 0; background: #f6f7f9; color: #1c1c1c; font: 14px/1.45 system-ui, sans-serif; }
					main { max-width: 1100px; margin: 0 auto; padding: 28px 20px 48px; }
					h1 { font-size: 22px; margin: 0 0 6px; }
					p { margin: 0 0 18px; color: #5c6570; }
					table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #e4e7ec; }
					th, td { text-align: left; padding: 10px 12px; border-bottom: 1px solid #eef0f3; vertical-align: top; }
					th { font-size: 12px; letter-spacing: .02em; color: #5c6570; background: #fafbfc; }
					a { color: #1a0dab; text-decoration: none; word-break: break-all; }
					a:hover { text-decoration: underline; }
					.langs a { margin-right: 8px; }
				</style>
			</head>
			<body>
				<main>
					<xsl:choose>
						<xsl:when test="s:sitemapindex">
							<h1>Sitemap</h1>
							<p><xsl:value-of select="count(s:sitemapindex/s:sitemap)"/> dosya</p>
							<table>
								<tr><th>Sitemap</th><th>Son değişiklik</th></tr>
								<xsl:for-each select="s:sitemapindex/s:sitemap">
									<tr>
										<td><a href="{s:loc}"><xsl:value-of select="s:loc"/></a></td>
										<td><xsl:value-of select="s:lastmod"/></td>
									</tr>
								</xsl:for-each>
							</table>
						</xsl:when>
						<xsl:otherwise>
							<h1>Sitemap</h1>
							<p><xsl:value-of select="count(s:urlset/s:url)"/> adres</p>
							<table>
								<tr><th>Adres</th><th>Diller</th></tr>
								<xsl:for-each select="s:urlset/s:url">
									<tr>
										<td><a href="{s:loc}"><xsl:value-of select="s:loc"/></a></td>
										<td class="langs">
											<xsl:for-each select="xhtml:link">
												<a href="{@href}"><xsl:value-of select="@hreflang"/></a>
											</xsl:for-each>
										</td>
									</tr>
								</xsl:for-each>
							</table>
						</xsl:otherwise>
					</xsl:choose>
				</main>
			</body>
		</html>
	</xsl:template>
</xsl:stylesheet>
