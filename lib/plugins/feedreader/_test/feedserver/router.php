<?php

header('Content-Type: application/rss+xml; charset=utf-8');
echo <<<XML
<?xml version="1.0" encoding="utf-8"?>
<rss version="2.0"><channel>
<title>Example Feed</title>
<item>
    <title>Older &amp; Item</title><link>http://example.com/1</link>
    <author>jane@example.com (Jane)</author><pubDate>Mon, 01 Jun 2026 10:00:00 GMT</pubDate>
    <description>&lt;b&gt;One&lt;/b&gt;</description>
</item>
<item>
    <title>Newer Item</title><link>http://example.com/2</link>
    <pubDate>Tue, 02 Jun 2026 10:00:00 GMT</pubDate><description>Two</description>
</item>
</channel></rss>
XML;
