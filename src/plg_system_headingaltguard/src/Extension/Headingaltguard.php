<?php

/**
 * Heading & Alt Guard - one H1 per page and alt texts for images, with a report in the backend.
 *
 * Works on the finished HTML (onAfterRender), so it covers articles, modules and template output alike:
 *   - Heading guard: the first H1 with content stays; every further H1 becomes an H2 (optionally with
 *     the class "h1", so Bootstrap-based templates keep the look).
 *   - Alt guard: images without an alt attribute get one (from image title, file name or page title).
 *     alt="" is a deliberate "decorative image" marker and is kept unless configured otherwise;
 *     images with aria-hidden="true" or role="presentation|none" are never touched.
 *   - Report: pages without H1, with several H1 or with images lacking alt texts are listed in the
 *     plugin settings; a page disappears from the list as soon as it is in order again.
 * Scripts, styles, comments, <pre>, <code>, <textarea> and <template> are never changed.
 *
 * Based on parts of "SSK SEO", in production on schwertschaukampf.de since 2026.
 *
 * @package    Heading & Alt Guard
 * @copyright  (C) 2026 SSK-Extensions (Schule für mittelalterlichen Schwertschaukampf UG)
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the
 * GNU General Public License as published by the Free Software Foundation; either version 2 of the
 * License, or (at your option) any later version. This program is distributed WITHOUT ANY WARRANTY.
 */

namespace SskExtensions\Plugin\System\Headingaltguard\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;

final class Headingaltguard extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    protected $autoloadLanguage = true;

    /** Blocks that are passed through unchanged. */
    private const PROTECTED = '~(<script\b.*?</script>|<style\b.*?</style>|<noscript\b.*?</noscript>|<template\b.*?</template>'
        . '|<textarea\b.*?</textarea>|<pre\b.*?</pre>|<code\b.*?</code>|<!--.*?-->)~is';

    /** Report table. */
    public const TABLE = '#__headingaltguard_report';

    /** Connecting words that stay lower case in alt texts built from file names (English and German). */
    private const SMALL_WORDS = [
        'a', 'an', 'the', 'and', 'or', 'of', 'at', 'in', 'on', 'to', 'for', 'with', 'by', 'from', 'over', 'under',
        'der', 'die', 'das', 'dem', 'den', 'des', 'ein', 'eine', 'einem', 'einen', 'einer', 'eines', 'und', 'oder',
        'bei', 'beim', 'mit', 'von', 'vom', 'zu', 'zum', 'zur', 'im', 'am', 'auf', 'aus', 'ueber', 'über',
        'unter', 'vor', 'nach', 'fuer', 'für', 'bis', 'ins',
    ];

    private array $stats =['h1_total' => 0, 'h1_demoted' => 0, 'alt_missing' => 0, 'alt_filled' => 0];

    public static function getSubscribedEvents(): array
    {
        return ['onAfterDispatch' => 'onAfterDispatch', 'onAfterRender' => 'onAfterRender'];
    }

    /** Markers around the component output, used by the scope "component" (works with every template). */
    private const MARK_START = '<!--hag:component-->';
    private const MARK_END   = '<!--/hag:component-->';

    /** For the scope "component": wraps the component output in two HTML comments before the template is rendered. */
    public function onAfterDispatch(): void
    {
        $app = $this->getApplication();

        if (!$app->isClient('site') || !$this->params->get('alt_enabled', 1) || $this->params->get('alt_scope', 'body') !== 'component') {
            return;
        }

        $doc = $app->getDocument();

        if ($doc === null || $doc->getType() !== 'html') {
            return;
        }

        $doc->setBuffer(self::MARK_START . $doc->getBuffer('component') . self::MARK_END, ['type' => 'component']);
    }

    public function onAfterRender(): void
    {
        $app = $this->getApplication();

        if (!$app->isClient('site') || $app->getDocument() === null || $app->getDocument()->getType() !== 'html') {
            return;
        }

        $html = (string) $app->getBody();
        $pos  = stripos($html, '<body');

        if ($pos === false) {
            return;
        }

        $head  = substr($html, 0, $pos);
        $parts = preg_split(self::PROTECTED, substr($html, $pos), -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($parts === false) {
            return;
        }

        $firstH1Seen    = false;
        $scope          = (string) $this->params->get('alt_scope', 'body');
        $altScopeMain   = $scope === 'main' && stripos($html, '<main') !== false;
        $altScopeComp   = $scope === 'component';
        $inMain         = false;
        $inComponent    = false;
        $pageTitle      = $this->pageTitle();

        foreach ($parts as $i => $part) {
            // Odd indexes are the protected blocks captured by preg_split (the component markers are HTML comments).
            if ($i % 2 === 1) {
                if ($part === self::MARK_START || $part === self::MARK_END) {
                    $inComponent = $part === self::MARK_START;
                    $parts[$i]   = '';
                }

                continue;
            }

            if ($this->params->get('h1_enabled', 1)) {
                $part = $this->guardHeadings($part, $firstH1Seen);
            } else {
                $this->stats['h1_total'] += preg_match_all('~<h1\b~i', $part);
            }

            if ($this->params->get('alt_enabled', 1)) {
                if ($altScopeComp) {
                    $part = $inComponent ? $this->guardAlt($part, $pageTitle) : $part;
                } else {
                    $part = $altScopeMain ? $this->guardAltInMain($part, $inMain, $pageTitle) : $this->guardAlt($part, $pageTitle);
                }
            }

            $parts[$i] = $part;
        }

        $app->setBody($head . implode('', $parts));

        if ($this->params->get('report', 1)) {
            $this->writeReport();
        }
    }

    // ------------------------------------------------------------------
    // Headings
    // ------------------------------------------------------------------

    private function guardHeadings(string $html, bool &$firstSeen): string
    {
        $keepLook = (bool) $this->params->get('h1_keep_look', 1);

        return preg_replace_callback('~<h1\b([^>]*)>(.*?)</h1>~is', function (array $m) use (&$firstSeen, $keepLook): string {
            $this->stats['h1_total']++;

            if (!$firstSeen && $this->hasContent($m[2])) {
                $firstSeen = true;

                return $m[0];
            }

            $this->stats['h1_demoted']++;
            $attributes = $m[1];

            if ($keepLook) {
                $attributes = preg_match('~\bclass\s*=\s*(["\'])~i', $attributes)
                    ? preg_replace('~\bclass\s*=\s*(["\'])~i', 'class=$1h1 ', $attributes, 1)
                    : ' class="h1"' . $attributes;
            }

            return '<h2' . $attributes . '>' . $m[2] . '</h2>';
        }, $html) ?? $html;
    }

    /** A heading "has content" if it contains visible text or an image with an alt text (e.g. a logo). */
    private function hasContent(string $inner): bool
    {
        if (trim(html_entity_decode(strip_tags($inner), ENT_QUOTES, 'UTF-8')) !== '') {
            return true;
        }

        return (bool) preg_match('~<img\b[^>]*\balt\s*=\s*(["\'])\s*[^"\'\s][^"\']*\1~i', $inner);
    }

    // ------------------------------------------------------------------
    // Alt texts
    // ------------------------------------------------------------------

    /** Applies the alt guard only between <main> and </main>; the state is carried across parts. */
    private function guardAltInMain(string $html, bool &$inMain, string $pageTitle): string
    {
        $pieces = preg_split('~(<main\b[^>]*>|</main\s*>)~i', $html, -1, PREG_SPLIT_DELIM_CAPTURE);

        foreach ($pieces as $k => $piece) {
            if (preg_match('~^<main\b~i', $piece)) {
                $inMain = true;
            } elseif (preg_match('~^</main~i', $piece)) {
                $inMain = false;
            } elseif ($inMain) {
                $pieces[$k] = $this->guardAlt($piece, $pageTitle);
            }
        }

        return implode('', $pieces);
    }

    private function guardAlt(string $html, string $pageTitle): string
    {
        $fillEmpty = (bool) $this->params->get('alt_empty', 0);

        return preg_replace_callback('~<img\b[^>]*>~i', function (array $m) use ($fillEmpty, $pageTitle): string {
            $tag = $m[0];

            if (preg_match('~\baria-hidden\s*=\s*(["\'])true\1~i', $tag) || preg_match('~\brole\s*=\s*(["\'])(presentation|none)\1~i', $tag)) {
                return $tag;
            }

            $hasAlt = preg_match('~\balt\s*=\s*(["\'])(.*?)\1~is', $tag, $alt);

            if ($hasAlt && trim($alt[2]) !== '') {
                return $tag;
            }

            if ($hasAlt && !$fillEmpty) {
                return $tag; // alt="" = decorative image, deliberately left alone
            }

            $this->stats['alt_missing']++;
            $text = $this->altText($tag, $pageTitle);

            if ($text === '') {
                return $tag;
            }

            $this->stats['alt_filled']++;
            $tag = preg_replace('~\s*\balt\s*=\s*(["\'])\s*\1~i', '', $tag);

            return preg_replace('~^<img\b~i', '<img alt="' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '"', $tag, 1);
        }, $html) ?? $html;
    }

    /** Builds an alt text from the configured sources, in order. */
    private function altText(string $tag, string $pageTitle): string
    {
        $order  = explode(',', (string) $this->params->get('alt_sources', 'title,file,page'));
        $text   = '';

        foreach ($order as $source) {
            $source = trim($source);

            if ($source === 'title' && preg_match('~\btitle\s*=\s*(["\'])(.*?)\1~is', $tag, $t)) {
                $text = trim(html_entity_decode($t[2], ENT_QUOTES, 'UTF-8'));
            } elseif ($source === 'file' && preg_match('~\bsrc\s*=\s*(["\'])(.*?)\1~is', $tag, $t)) {
                $text = $this->textFromFile($t[2]);
            } elseif ($source === 'page') {
                $text = $pageTitle;
            }

            if ($text !== '') {
                break;
            }
        }

        if ($text === '') {
            return '';
        }

        $prefix = trim((string) $this->params->get('alt_prefix', ''));
        $text   = $prefix !== '' ? $prefix . ' ' . $text : $text;
        $max    = max(40, min(250, (int) $this->params->get('alt_max', 125)));

        return mb_strlen($text) > $max ? rtrim(mb_substr($text, 0, $max - 1)) . '…' : $text;
    }

    /** "images/demo/observatory-at-night-1024x768.jpg" → "Observatory at Night". Hash-like names give no text. */
    private function textFromFile(string $src): string
    {
        $name = rawurldecode(pathinfo((string) parse_url(html_entity_decode($src, ENT_QUOTES, 'UTF-8'), PHP_URL_PATH), PATHINFO_FILENAME));
        $name = preg_replace('~[-_]\d{2,4}x\d{2,4}$~', '', $name);         // size suffixes like -1024x768
        $name = preg_replace('~^(img|dsc|dscn|dcim|pxl|image|bild|foto|photo)[-_]?\d*~i', '', $name);
        $name = trim(preg_replace('~[\s._-]+~', ' ', (string) $name));

        if ($name === '' || preg_match('~^[\d\s]+$~', $name) || preg_match('~^[a-f0-9]{16,}$~i', str_replace(' ', '', $name))) {
            return '';
        }

        // Words start with a capital letter, small connecting words stay lower case (except at the start):
        // "sternwarte bei nacht" → "Sternwarte bei Nacht", "observatory at night" → "Observatory at Night".
        $words = explode(' ', $name);

        foreach ($words as $k => $word) {
            if ($k > 0 && \in_array(mb_strtolower($word, 'UTF-8'), self::SMALL_WORDS, true)) {
                $words[$k] = mb_strtolower($word, 'UTF-8');
            } else {
                $words[$k] = mb_strtoupper(mb_substr($word, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($word, 1, null, 'UTF-8');
            }
        }

        return implode(' ', $words);
    }

    /** Document title without the site name Joomla may add before or after it. */
    private function pageTitle(): string
    {
        $app   = $this->getApplication();
        $title = trim((string) $app->getDocument()->getTitle());
        $site  = trim((string) $app->get('sitename'));

        if ($site !== '' && $title !== $site) {
            $title = preg_replace('~^\Q' . $site . '\E\s*[-–|:]\s*|\s*[-–|:]\s*\Q' . $site . '\E$~u', '', $title) ?? $title;
        }

        return trim($title);
    }

    // ------------------------------------------------------------------
    // Report
    // ------------------------------------------------------------------

    /** Remembers pages with findings; removes pages that are in order again. One small query per page view. */
    private function writeReport(): void
    {
        $app = $this->getApplication();

        if (strtoupper($app->getInput()->getMethod()) !== 'GET') {
            return;
        }

        // Joomla keeps the status as a pending header (e.g. "404") until the response is sent.
        foreach ($app->getHeaders() as $header) {
            if (strtolower((string) ($header['name'] ?? '')) === 'status' && (int) $header['value'] !== 200) {
                return;
            }
        }

        $url  = mb_substr(Uri::getInstance()->toString(['path', 'query']), 0, 400);
        $hash = sha1($url);
        $s    = $this->stats;
        $bad  = $s['h1_total'] === 0 || $s['h1_demoted'] > 0 || $s['alt_missing'] > 0;

        try {
            $db = $this->getDatabase();

            if (!$bad) {
                $db->setQuery($db->getQuery(true)->delete($db->quoteName(self::TABLE))->where($db->quoteName('url_hash') . ' = :h')->bind(':h', $hash))->execute();

                return;
            }

            $now    = Factory::getDate()->toSql();
            $values = [$db->quote($hash), $db->quote($url), (int) $s['h1_total'], (int) $s['h1_demoted'], (int) $s['alt_missing'], (int) $s['alt_filled'], $db->quote($now)];
            $cols   = implode(',', $db->quoteName(['url_hash', 'url', 'h1_total', 'h1_demoted', 'alt_missing', 'alt_filled', 'last_seen']));
            $set    = [];

            foreach (['url', 'h1_total', 'h1_demoted', 'alt_missing', 'alt_filled', 'last_seen'] as $c) {
                $set[] = $db->quoteName($c) . ' = ' . ($db->getServerType() === 'postgresql' ? 'EXCLUDED.' . $db->quoteName($c) : 'VALUES(' . $db->quoteName($c) . ')');
            }

            $sql = 'INSERT INTO ' . $db->quoteName(self::TABLE) . ' (' . $cols . ') VALUES (' . implode(',', $values) . ') '
                . ($db->getServerType() === 'postgresql' ? 'ON CONFLICT (' . $db->quoteName('url_hash') . ') DO UPDATE SET ' : 'ON DUPLICATE KEY UPDATE ')
                . implode(', ', $set);

            $db->setQuery($sql)->execute();
        } catch (\Throwable $e) {
            // The report is a help, never a reason to break a page.
        }
    }
}
