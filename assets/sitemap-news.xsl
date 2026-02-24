<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="1.0"
	xmlns:sitemap="http://www.sitemaps.org/schemas/sitemap/0.9"
	xmlns:news="http://www.google.com/schemas/sitemap-news/0.9"
	xmlns:xsl="http://www.w3.org/1999/XSL/Transform">
<xsl:output method="html" version="1.0" encoding="UTF-8" indent="yes"/>
<xsl:template match="/">
<html xmlns="http://www.w3.org/1999/xhtml" lang="en">
<head>
	<title>Google News Sitemap</title>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
	<meta name="viewport" content="width=device-width, initial-scale=1"/>
	<style>
		/* Design tokens */
		:root {
			--slate-50:  #f8fafc;
			--slate-100: #f1f5f9;
			--slate-200: #e2e8f0;
			--slate-300: #cbd5e1;
			--slate-500: #64748b;
			--slate-700: #334155;
			--slate-900: #0f172a;
			--accent:    #1e40af;
			--accent-bg: #dbeafe;
		}

		*, *::before, *::after { box-sizing: border-box; }

		body {
			margin: 0;
			padding: 0;
			font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
			font-size: 14px;
			line-height: 1.6;
			color: var(--slate-700);
			background: var(--slate-50);
		}

		/* Header bar */
		.xsl-header {
			background: var(--slate-900);
			color: #fff;
			padding: 20px 32px;
			display: flex;
			align-items: baseline;
			gap: 16px;
		}

		.xsl-header h1 {
			margin: 0;
			font-size: 1.125rem;
			font-weight: 600;
			letter-spacing: -0.01em;
		}

		.xsl-header p {
			margin: 0;
			font-size: 0.8125rem;
			color: var(--slate-300);
		}

		/* Body */
		.xsl-body {
			max-width: 1024px;
			margin: 0 auto;
			padding: 28px 32px 48px;
		}

		.xsl-meta {
			background: var(--accent-bg);
			border: 1px solid #bfdbfe;
			border-radius: 4px;
			padding: 10px 14px;
			font-size: 0.8125rem;
			color: var(--accent);
			margin-bottom: 24px;
		}

		/* Table */
		table {
			width: 100%;
			border-collapse: collapse;
			border-radius: 6px;
			overflow: hidden;
			box-shadow: 0 1px 3px rgba(0 0 0 / .07);
		}

		thead tr {
			background: var(--slate-900);
			color: #fff;
		}

		thead th {
			padding: 11px 14px;
			text-align: left;
			font-size: 0.75rem;
			font-weight: 600;
			letter-spacing: 0.06em;
			text-transform: uppercase;
		}

		tbody tr {
			background: #fff;
			border-bottom: 1px solid var(--slate-100);
			transition: background 100ms ease;
		}

		tbody tr:hover {
			background: var(--slate-50);
		}

		tbody tr:last-child {
			border-bottom: none;
		}

		td {
			padding: 10px 14px;
			vertical-align: top;
		}

		td.num {
			color: var(--slate-500);
			font-variant-numeric: tabular-nums;
			white-space: nowrap;
			width: 48px;
		}

		td.title a {
			color: var(--accent);
			text-decoration: none;
			font-weight: 500;
		}

		td.title a:hover {
			text-decoration: underline;
		}

		td.lang,
		td.date {
			color: var(--slate-500);
			font-size: 0.8125rem;
			white-space: nowrap;
		}
	</style>
</head>
<body>
	<div class="xsl-header">
		<h1>Google News Sitemap</h1>
		<p>This feed is read by search engines. <a href="https://developers.google.com/search/docs/crawling-indexing/sitemaps/news-sitemap" style="color:#93c5fd">Learn more</a>.</p>
	</div>

	<div class="xsl-body">
		<div class="xsl-meta">
			<xsl:value-of select="count(sitemap:urlset/sitemap:url)"/>
			<xsl:text> article(s) in this sitemap.</xsl:text>
		</div>

		<table>
			<thead>
				<tr>
					<th>#</th>
					<th>Title</th>
					<th>Language</th>
					<th>Published</th>
				</tr>
			</thead>
			<tbody>
				<xsl:for-each select="sitemap:urlset/sitemap:url">
				<tr>
					<td class="num"><xsl:value-of select="position()"/></td>
					<td class="title">
						<xsl:variable name="loc"><xsl:value-of select="sitemap:loc"/></xsl:variable>
						<a href="{$loc}"><xsl:value-of select="news:news/news:title"/></a>
					</td>
					<td class="lang"><xsl:value-of select="news:news/news:publication/news:language"/></td>
					<td class="date">
						<xsl:value-of select="concat(
							substring(news:news/news:publication_date, 1, 10),
							' ',
							substring(news:news/news:publication_date, 12, 8)
						)"/>
					</td>
				</tr>
				</xsl:for-each>
			</tbody>
		</table>
	</div>
</body>
</html>
</xsl:template>
</xsl:stylesheet>
