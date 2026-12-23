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

namespace Fiedsch\Ligaverwaltung\Controller\ContentElement;

use Contao\Config;
use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\Date;
use Contao\PageModel;
use Contao\StringUtil;
use Contao\System;
use Fiedsch\Ligaverwaltung\Helper\DCAHelper;
use Fiedsch\Ligaverwaltung\Helper\UrlHelper;
use Fiedsch\Ligaverwaltung\Model\BegegnungModel;
use Fiedsch\Ligaverwaltung\Model\LigaModel;
use Fiedsch\Ligaverwaltung\Model\MannschaftModel;
use Fiedsch\Ligaverwaltung\Trait\TlModeTrait;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Exception;
use Symfony\Component\Routing\Exception\ExceptionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use function Symfony\Component\String\u;

#[AsContentElement(
    type: 'spielplan',
    category: 'ligaverwaltung',
    template: 'content_element/spielplan'
)]
class SpielplanController extends AbstractContentElementController
{

    use TlModeTrait;

    public function __construct(private readonly ContentUrlGenerator $contentUrlGenerator)
    {
    }

    /**
     * @throws Exception
     * @throws ExceptionInterface
     */
    public function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        $this->setData($template, $model);

        return $template->getResponse();
    }

    /**
     * @throws Exception
     * @throws ExceptionInterface
     */
    private function setData(FragmentTemplate $template, ContentModel $model): void
    {
        $template->wildcard = '### ' . u($GLOBALS['TL_LANG']['CTE']['spielplan'][0])->upper() . ' ###';

        $liga = LigaModel::findById($model->liga);
        $template->liga = $liga;

        if (!$liga) {
            $template->details = sprintf('Liga mit der ID %d %s', $model->liga, DCAHelper::DOES_NOT_EXIST);
        } else {
            $saison = $liga->getRelated('saison');
            $template->details = sprintf('%s %s', $liga->name, $saison->name);
        }
        if ($this->isBackend()) {
            return;
        }

        if (!$liga) {
            return;
        }
        $template->ligaId = $model->liga;
        $template->mannschaftId = $model->mannschaft;

        // Name für den Kalender (iCal Download) aus der (ersten) Root-Page
        $rootPages = PageModel::findBy(
            ['type=?'],
            ['root'],
            [
                'order' => 'id ASC',
                'limit' => 1,
                'return' => 'Model',
            ]
        );
        $template->calendarBaseName = $rootPages->title;

        $columns = ['pid=?'];
        $conditions = [$model->liga];

        $order = 'spiel_tag ASC, spiel_am ASC';

        if ($model->mannschaft) {
            $columns[] = '(home=? OR away=?)';
            $conditions[] = $model->mannschaft;
            $conditions[] = $model->mannschaft;
            // hier chronologisch, da es Spielverschiebungen geben kann
            // TODO: ist allerdings problematisch, wenn noch kein neues Spieldatum eingegeben wurde (das Feld also leer ist :-o(
            // TODO: ist allerdings problematisch, wenn noch kein neues Spieldatum eingegeben wurde (das Feld also leer ist :-o(
            $order = 'spiel_am ASC, spiel_tag ASC';
        }
        $begegnungen = BegegnungModel::findBy(
            $columns,
            $conditions,
            ['order' => $order]
        );

        if (null === $begegnungen) {
            $template->spiele = [];
            return;
        }

        $spiele = [];

        foreach ($begegnungen as $begegnung) {

            if (!$begegnung->home) {
                continue;
            }

            $already_played = $begegnung->isAlreadyPlayed();

            /** @var MannschaftModel $home */
            $home = $begegnung->getRelated('home');
            /** @var MannschaftModel $away */
            $away = $begegnung->getRelated('away');

            // Voreilig gelöschte Heimmannschaft (hätte auf inaktiv gesetzt werden sollen)
            if ($begegnung->home && !$home) {
                continue;
            }
            // Dito mit der Gastmannschaft
            if ($begegnung->away && !$away) {
                continue;
            }

            // "(geplant) spielfrei" oder "Gegner nicht mehr aktiv":
            //
            // Achtung: wir könnten $begegnung->isSpielfrei() verwenden, aber es gibt zusätzlich
            // auch noch die folgenden zu beachtenden Situationen:
            // Heim oder Gegner nicht mehr aktiv und Spiel noch nicht gespielt
            $spielfrei_home = !$away || (!$away->active && !$already_played);
            $spielfrei_away = !$home || (!$home->active && !$already_played);
            $spielfrei = $spielfrei_home || $spielfrei_away;
            // Nicht mehr aktive Heimmanschaft, die an diesem Spieltag
            // spielfrei gehabt hätte (wäre dann spielfrei gegen Spielfrei)
            if (!$home?->active && !$away) {
                continue;
            }
            $spielort = $home->getRelated('spielort');

            $spielortlabel = $spielort->name;
            $spielortlink = null;

            if ($spielort->spielortpage && $spielortpage = PageModel::findById($spielort->spielortpage)) {
                $spielortlink = $this->contentUrlGenerator->generate($spielortpage, ['id' => $spielort->id], UrlGeneratorInterface::ABSOLUTE_PATH);
            }

            $spiel = [
                'home' => [
                    'name' => $home?->name,
                    'link' => UrlHelper::getPageLink(UrlHelper::TEAMPAGE_SETTINGS_KEY, $home?->id),
                    'score' => $begegnung->getScoreHome(),
                    'legs' => $begegnung->getLegsHome(),
                    'noshow' => $begegnung->isNoShowHome(),
                    'active' => $home?->active ?? true,
                ],
                'away' => [
                    'name' => $away?->name,
                    'link' => UrlHelper::getPageLink(UrlHelper::TEAMPAGE_SETTINGS_KEY, $away?->id),
                    'score' => $begegnung->getScoreAway(),
                    'legs' => $begegnung->getLegsAway(),
                    'noshow' => $begegnung->isNoShowAway(),
                    'active' => $away?->active ?? true, // wenn nicht gesetzt, dann spielfrei (und dies ist "active")
                ],

                // es interessiert nicht, wann und wo "Spielfei" stattfindet:
                'am' => $spielfrei ? '' : sprintf('%s. %s',
                    Date::parse('D', $begegnung->spiel_am),
                    Date::parse(Config::get('dateFormat'), $begegnung->spiel_am)
                ),
                'um' => $spielfrei ? '' : Date::parse(Config::get('timeFormat'), $begegnung->spiel_am),
                'spielort' => $spielfrei ? '' : $spielortlabel,
                'spielortlink' => $spielortlink,
                'score_link' => $begegnung->getScoreLinkTarget(),
                'spiel_tag' => $begegnung->spiel_tag,
                // 'kommentar' => $begegnung->kommentar,
                'postponed' => $begegnung->postponed,
                'spielfrei' => $spielfrei,
                'played' => $begegnung->isAlreadyPlayed() && !$begegnung->isNoShowHome() && !$begegnung->isNoShowAway(),
                'counted' => $begegnung->isAlreadyPlayed() && $home?->isActive() && $away?->isActive(),
            ];

            if ($model->mannschaft) {
                $spiel['heimspiel'] = $home->id === $model->mannschaft;
            }

            $spiele[$begegnung->spiel_tag][] = $spiel;
        }

        $template->spiele = $spiele;

        $template->ical_link = System::getContainer()
            ->get('router') // TODO: inject and use
            ->generate('spielplan_ical', [
                'ligaid' => $model->liga,
                'mannschaftid' => $model->mannschaft,
            ]);

        $headlineUnit = StringUtil::deserialize($model->headline)['unit'];
        $subheadlineUnit = preg_match('/h(\d)/', $headlineUnit, $match) ? (int)$match[1]+1 : 3;
        $template->subheadlineUnit = $subheadlineUnit;
    }
}
