<?php

declare(strict_types=1);

/*
 * This file is part of fiedsch/ligaverwaltung-bundle.
 *
 * (c) 2016- Andreas Fieger
 *
 * @package Ligaverwaltung
 * @link https://github.com/fiedsch/contao-ligaverwaltung-bundle/
 * @license https://opensource.org/licenses/MIT
 */

use Contao\System;

System::loadLanguageFile('modules', 'de');

$GLOBALS['TL_LANG']['tl_content']['config_legend'] = 'Konfiguration';
$GLOBALS['TL_LANG']['tl_content']['auswahl_legend'] = 'Auswahl';


$GLOBALS['TL_LANG']['tl_content']['verband'] = [
    'Verband',
    'Verband dessen Ligen, Mannschaften etc. dargestellt werden sollen.',
];

$GLOBALS['TL_LANG']['tl_content']['saison'] = [
    'Saisons',
    'Saisons die für die Auswahl berücksichtigt werden sollen.',
];

$GLOBALS['TL_LANG']['tl_content']['liga'] = [
    'Liga',
    'Liga deren Daten dargestellt werden sollen',
];

$GLOBALS['TL_LANG']['tl_content']['mannschaft'] = [
    'Mannschaft',
    'Mannschaft deren Daten dargestellt werden sollen',
];

$GLOBALS['TL_LANG']['tl_content']['filtermannschaft'] = [
    'Mannschaft',
    'Falls angegeben: Mannschaft deren Daten dargestellt werden sollen',
];

$GLOBALS['TL_LANG']['tl_content']['spielort'] = [
    'Spielort',
    'Spielort dessen Daten dargestellt werden sollen',
];

$GLOBALS['TL_LANG']['tl_content']['showdetails'] = [
    'Details anzeigen',
    'Details wie E-Mail-Adresse oder Telefonnummer anzeigen',
];

$GLOBALS['TL_LANG']['tl_content']['rankingtype'] = [
    'Art des Rankings',
    'Mannschaftsranking: Ranking aller Mannschaften der Liga, Spielerranking: Ranking der Spieler einer Mannschaft.',
];

$GLOBALS['TL_LANG']['tl_content']['begegnung'] = [
    'Begegnung',
    'Begegnung (Spiel zwischen zwei Mannschaften).',
];

$GLOBALS['TL_LANG']['tl_content']['rankingfield'] = [
    'Highlight anzeigen',
    'Typ des Highlights für das das Ranking erstellt werden soll',
];

$GLOBALS['TL_LANG']['tl_content']['liga'] = [
    'Liga',
    'Liga, die in diesem CE berücksichtigt werden soll',
];

$GLOBALS['TL_LANG']['tl_content']['ligen'] = [
    'Ligen',
    'Ligen, die in diesem CE berücksichtigt werden sollen',
];

$GLOBALS['TL_LANG']['tl_content']['dataentrypage'] = [
    'Dateneingabe-Seite',
    'Seite, auf der ein Modul vom Typ "'.$GLOBALS['TL_LANG']['MOD']['liga_begegnungserfassung'][0].'" enthalten ist.'
];

$GLOBALS['TL_LANG']['tl_content']['begegnungsliste'] = [
    'Auswahlliste für Begegnungserfassung',
    'Auswahlliste von Begegnungen für Begegnungserfassung.'
];

$GLOBALS['TL_LANG']['tl_content']['dataentrypage'] = [
    'Dateneingabe-Seite',
    'Seite, auf der ein Modul vom Typ "'.$GLOBALS['TL_LANG']['MOD']['liga_begegnungserfassung'][0].'" enthalten ist.'
];
