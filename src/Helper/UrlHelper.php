<?php

namespace Fiedsch\Ligaverwaltung\Helper;

use Contao\Config;
use Contao\PageModel;
use Contao\CoreBundle\Exception\PageNotFoundException;

class UrlHelper
{
    public const string TEAMPAGE_SETTINGS_KEY = 'teampage';
    public const string SPIELERPROFIL_PAGE_KEY = 'spielerprofilpage';

    /**
     * "Translate" an URL with id parameter to a folder url style URL.
     * Example:
     * original url
     *     http://contao5.local/spielbericht.html?id=9045
     * result will be
     *     http://contao5.local/spielbericht/9045.html
     *
     * Note: this is just a hack that should be removed, once the url generation is properly implemented (by us)!
     * TODO: do not use hard coded '.html'. Use $page->urlSuffix instead (with $page as in self::getPageLink())
          *        Especially see https://docs.contao.org/5.x/dev/framework/page-controllers/#url-generation
     */
    public static function asFolderUrl(string $url, string $parameterName = 'id', string $urlSuffix = '.html'): string
    {
        $pattern = sprintf('/^(.+)%s\?%s=(\d+)$/',  $urlSuffix, $parameterName);
        preg_match($pattern, $url, $matches);
        if ($matches) {
            return sprintf('%s/%d.html', $matches[1], $matches[2]);
        }

        return $url;
    }

    /**
     * @return string the url to the page configured in the setting or an empty String, if the is no such setting
     * @throws PageNotFoundException if we can't determinte the url and $settingMustBeAvailable is set to true
     */
    public static function getPageLink(string $settingsKey, string|int|null $id = null, bool $settingMustBeAvailable = false): string
    {
        $pageId = Config::get($settingsKey);
        if (!$pageId && $settingMustBeAvailable) {
            throw new PageNotFoundException("Missing setting '$settingsKey'!");
        }
        $page = PageModel::findById($pageId);
        if (!$page && $settingMustBeAvailable) {
            throw new PageNotFoundException("Page for $settingsKey could not be found!");
        }
        if (null === $id && $settingMustBeAvailable) {
            throw new PageNotFoundException("Missing id for '$settingsKey'!");
        }

        if (!$id || !$page) {
            return '';
        }

        // TODO: Replace deprecated %page->getFrontendUrl() by using $contentUrlGenerator->generate($page, ['id' => $id], UrlGeneratorInterface::ABSOLUTE_PATH);
        //       and then possibly self::asForderUrl() (but see the comment there also!)
        //
        // No technical requirement, but we want the URLs to match the style of the website's pages
        if (Config::get('folderUrl')) {
            $url = $page->getFrontendUrl('/id/'.$id);
        } else {
            $url = $page->getFrontendUrl('?id='.$id);
        }
        //$url = $page->getFrontendUrl('/id/'.$id);

        return $url;
    }
}
