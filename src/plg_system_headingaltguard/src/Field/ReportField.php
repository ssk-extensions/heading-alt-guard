<?php

/**
 * Heading & Alt Guard - report in the plugin settings: pages without H1, with several H1 or with images lacking alt texts.
 *
 * @package    Heading & Alt Guard
 * @copyright  (C) 2026 SSK-Extensions (Schule für mittelalterlichen Schwertschaukampf UG)
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 *
 * This program is free software; you can redistribute it and/or modify it under the terms of the
 * GNU General Public License as published by the Free Software Foundation; either version 2 of the
 * License, or (at your option) any later version. This program is distributed WITHOUT ANY WARRANTY.
 */

namespace SskExtensions\Plugin\System\Headingaltguard\Field;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use SskExtensions\Plugin\System\Headingaltguard\Extension\Headingaltguard;

final class ReportField extends FormField
{
    protected $type = 'Report';

    protected $hiddenLabel = true;

    protected function getLabel()
    {
        return '';
    }

    protected function getInput()
    {
        $e = static fn ($s): string => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

        try {
            $db   = Factory::getContainer()->get(DatabaseInterface::class);
            $rows = $db->setQuery(
                $db->getQuery(true)
                    ->select($db->quoteName(['url', 'h1_total', 'h1_demoted', 'alt_missing', 'alt_filled', 'last_seen']))
                    ->from($db->quoteName(Headingaltguard::TABLE))
                    ->order('CASE WHEN ' . $db->quoteName('h1_total') . ' = 0 THEN 0 ELSE 1 END, '
                        . $db->quoteName('h1_demoted') . ' DESC, ' . $db->quoteName('alt_missing') . ' DESC, ' . $db->quoteName('last_seen') . ' DESC'),
                0,
                300
            )->loadObjectList();
        } catch (\Throwable $ex) {
            return '<div class="alert alert-warning">' . $e(Text::_('PLG_SYSTEM_HEADINGALTGUARD_REPORT_ERROR')) . '</div>';
        }

        if (!$rows) {
            return '<div class="alert alert-success">' . $e(Text::_('PLG_SYSTEM_HEADINGALTGUARD_REPORT_EMPTY')) . '</div>';
        }

        $noH1 = $multi = $alt = 0;

        foreach ($rows as $r) {
            $noH1  += (int) $r->h1_total === 0 ? 1 : 0;
            $multi += (int) $r->h1_demoted > 0 ? 1 : 0;
            $alt   += (int) $r->alt_missing > 0 ? 1 : 0;
        }

        $html = '<p>' . $e(Text::sprintf('PLG_SYSTEM_HEADINGALTGUARD_REPORT_SUMMARY', \count($rows), $noH1, $multi, $alt)) . '</p>'
            . '<div class="table-responsive"><table class="table table-sm table-striped"><thead><tr>'
            . '<th scope="col">' . $e(Text::_('PLG_SYSTEM_HEADINGALTGUARD_REPORT_PAGE')) . '</th>'
            . '<th scope="col">' . $e(Text::_('PLG_SYSTEM_HEADINGALTGUARD_REPORT_H1')) . '</th>'
            . '<th scope="col">' . $e(Text::_('PLG_SYSTEM_HEADINGALTGUARD_REPORT_ALT')) . '</th>'
            . '<th scope="col">' . $e(Text::_('PLG_SYSTEM_HEADINGALTGUARD_REPORT_SEEN')) . '</th>'
            . '</tr></thead><tbody>';

        $root = rtrim(Uri::root(), '/');

        foreach ($rows as $r) {
            if ((int) $r->h1_total === 0) {
                $h1 = '<span class="badge bg-danger">' . $e(Text::_('PLG_SYSTEM_HEADINGALTGUARD_REPORT_NO_H1')) . '</span>';
            } elseif ((int) $r->h1_demoted > 0) {
                $h1 = '<span class="badge bg-warning text-dark">' . $e(Text::sprintf('PLG_SYSTEM_HEADINGALTGUARD_REPORT_DEMOTED', (int) $r->h1_total, (int) $r->h1_demoted)) . '</span>';
            } else {
                $h1 = '<span class="badge bg-success">OK</span>';
            }

            $altCell = (int) $r->alt_missing > 0
                ? '<span class="badge bg-info">' . $e(Text::sprintf('PLG_SYSTEM_HEADINGALTGUARD_REPORT_ALT_COUNT', (int) $r->alt_missing, (int) $r->alt_filled)) . '</span>'
                : '<span class="badge bg-success">OK</span>';

            $link = $root . '/' . ltrim((string) $r->url, '/');
            $html .= '<tr><td><a href="' . $e($link) . '" target="_blank" rel="noopener">' . $e($r->url) . '</a></td>'
                . '<td>' . $h1 . '</td><td>' . $altCell . '</td>'
                . '<td>' . $e(HTMLHelper::_('date', $r->last_seen, Text::_('DATE_FORMAT_LC5'))) . '</td></tr>';
        }

        return $html . '</tbody></table></div><p class="small text-muted">' . $e(Text::_('PLG_SYSTEM_HEADINGALTGUARD_REPORT_NOTE')) . '</p>';
    }
}
