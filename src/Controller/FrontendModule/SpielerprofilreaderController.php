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

namespace Fiedsch\Ligaverwaltung\Controller\FrontendModule;

use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\FilesModel;
use Contao\MemberModel;
use Contao\ModuleModel;
use Contao\Input;
use Contao\CoreBundle\Exception\PageNotFoundException;
use Fiedsch\Ligaverwaltung\Helper\UrlHelper;
use Fiedsch\Ligaverwaltung\Model\LigaModel;
use Fiedsch\Ligaverwaltung\Model\MannschaftModel;
use Fiedsch\Ligaverwaltung\Model\SaisonModel;
use Fiedsch\Ligaverwaltung\Model\SpielerModel;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DBALException;
use Exception;

#[AsFrontendModule(
    type: 'spielerprofilreader',
    category: 'ligaverwaltung',
    template: 'frontend_module/spielerprofilreader'
)]
class SpielerprofilreaderController extends AbstractFrontendModuleController
{
    public function __construct(private readonly Connection $connection) {
    }

    /**
     * @throws DBALException
     */
    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        $this->setData($template, $model, $request);

        return $template->getResponse();
    }

    /**
     * @throws DBALException
     */
    private function setData(FragmentTemplate $template, ModuleModel $model, Request $request): void
    {
        $id = Input::get('id');
        // spieler.html?id=123 (id Parameter) vs.
        // spieler/123.html (auto_item)
        if (!$id) {
            $id = Input::get('auto_item');
        }

        if (empty($id)) {
            throw new PageNotFoundException('Erforderlicher Parameter id fehlt');
        }

        $spieler = SpielerModel::findById($id);
        if (!$spieler) {
            throw new PageNotFoundException('Spieler nicht gefunden');
        }

        $member = MemberModel::findById($spieler->member_id);
        if (!$member) {
            throw new PageNotFoundException('Mitglied zum Spieler nicht gefunden');
        }

        $mannschaft = MannschaftModel::findById($spieler->pid);
        if (!$mannschaft) {
            throw new PageNotFoundException('Mannschaft zum Spieler nicht gefunden');
        }

        $liga = LigaModel::findById($mannschaft->liga);
        if (!$liga) {
            throw new PageNotFoundException('Liga zur Mannschaft des Spielers nicht gefunden');
        }

        $saison = SaisonModel::findById($liga->saison);
        if (!$saison) {
            throw new PageNotFoundException('Saison zur Liga der Mannschaft des Spielers nicht gefunden');
        }

        $template->liga = $liga;
        $template->saison = $saison;
        $template->mannschaft = $mannschaft;
        $template->spieler = $spieler->row();
        $avatar = FilesModel::findByUuid($member->avatar);
        $template->member = [
            'anonymize' => $member->anonymize,
            'firstname' => $member->firstname,
            'lastname'  => $member->lastname,
            'avatar' => $avatar ? $avatar->path : '',
            // Für TCs die Kontaktinfo
            'isTc' => $spieler->teamcaptain || $spieler->co_teamcaptain,
            'mobile' => $member->mobile,
            'phone' => $member->phone,
            'email' => $member->email,
            'gender' => $member->gender,
        ];
        $template->spiele = $this->getSpieleForSpieler($spieler, $liga);
        $template->mannschaftsseiteUrl = UrlHelper::getPageLink(UrlHelper::TEAMPAGE_SETTINGS_KEY, $mannschaft->id);
    }

    /**
     * @throws DBALException
     */
    protected function getSpieleForSpieler(SpielerModel $spieler, LigaModel $liga): array
    {
        $sql = <<<SQL
SELECT
    tl_spiel.slot, tl_spiel.home, tl_spiel.away, tl_spiel.home2, tl_spiel.away2, tl_spiel.score_home, tl_spiel.score_away, tl_spiel.spieltype
    , tl_begegnung.spiel_tag as spiel_tag, tl_begegnung.home as begegnung_home, tl_begegnung.away as begegnung_away
    , tl_liga.name as liga_name
    , tl_saison.name as saison_name
    , tl_mannschaft_home.name as mannschaft_home_name, tl_mannschaft_home.id as mannschaft_home_id, tl_mannschaft_away.name as mannschaft_away_name, tl_mannschaft_away.id as mannschaft_away_id
    , tl_member_home.firstname as member_home_firstname, tl_member_home.lastname as member_home_lastname
    , tl_member_away.firstname as member_away_firstname, tl_member_away.lastname as member_away_lastname
    , tl_member_home2.firstname as member_home2_firstname, tl_member_home2.lastname as member_home2_lastname
    , tl_member_away2.firstname as member_away2_firstname, tl_member_away2.lastname as member_away2_lastname
FROM tl_spiel
LEFT JOIN tl_begegnung ON (tl_spiel.pid = tl_begegnung.id)
LEFT JOIN tl_mannschaft as tl_mannschaft_home ON (tl_begegnung.home = tl_mannschaft_home.id)
LEFT JOIN tl_mannschaft as tl_mannschaft_away ON (tl_begegnung.away = tl_mannschaft_away.id)
LEFT JOIN tl_liga ON (tl_begegnung.pid = tl_liga.id)
LEFT JOIN tl_saison ON (tl_liga.saison = tl_saison.id)
-- Spielerdaten
LEFT JOIN tl_spieler as tl_spieler_home ON (tl_spieler_home.id = tl_spiel.home)
LEFT JOIN tl_spieler as tl_spieler_away ON (tl_spieler_away.id = tl_spiel.away)
LEFT JOIN tl_spieler as tl_spieler_home2 ON (tl_spieler_home2.id = tl_spiel.home2 AND tl_spiel.home2 > 0)
LEFT JOIN tl_spieler as tl_spieler_away2 ON (tl_spieler_away2.id = tl_spiel.away2 AND tl_spiel.away2 > 0)
LEFT JOIN tl_member as tl_member_home ON (tl_spieler_home.member_id = tl_member_home.id)
LEFT JOIN tl_member as tl_member_away ON (tl_spieler_away.member_id = tl_member_away.id)
LEFT JOIN tl_member as tl_member_home2 ON (tl_spieler_home2.member_id = tl_member_home2.id AND tl_spiel.home2 > 0) -- Doppel
LEFT JOIN tl_member as tl_member_away2 ON (tl_spieler_away2.member_id = tl_member_away2.id AND tl_spiel.away2 > 0) -- Doppel
WHERE (
    tl_spiel.home = :spieler_id OR tl_spiel.away = :spieler_id -- Einzel
    OR tl_spiel.home2 = :spieler_id OR tl_spiel.away2 = :spieler_id -- Doppel
    ) AND tl_begegnung.published=1
ORDER BY tl_begegnung.spiel_tag ASC, tl_spiel.slot ASC
SQL;

        $statement = $this->connection->prepare($sql);
        $statement->bindValue('spieler_id', $spieler->id);
        $result = $statement->executeQuery();
        $spiele = $result->fetchAllAssociative();

        return $spiele;
    }

}
