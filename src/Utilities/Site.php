<?php

namespace Utilities;

class Site
{
    public static function configure()
    {
        $donenv = new \Utilities\DotEnv("parameters.env");
        \Utilities\Context::setArrayToContext($donenv->load());
        date_default_timezone_set(\Utilities\Context::getContextByKey("TIMEZONE"));
        \Utilities\Context::setContext('CURRENT_YEAR', date("Y"));
    }
    public static function getPageRequest()
    {
        $pageRequest = Context::getContextByKey("PUBLIC_DEFAULT_CONTROLLER");
        if (Security::isLogged()) {
            $user = \Dao\Security\Security::getUsuarioByCod(Security::getUserId());
            if (!$user || $user["userest"] !== \Dao\Security\Estados::ACTIVO) {
                Security::logout();
                Nav::invalidateNavData();
            }
        }
        if (Security::isLogged()) {
            $pageRequest = Context::getContextByKey("PRIVATE_DEFAULT_CONTROLLER");
        }
        $requestedPage = $_GET["page"] ?? null;
        if (is_string($requestedPage) && preg_match('/^[a-z0-9]+(?:[_.-][a-z0-9]+)*$/iD', $requestedPage)) {
            $pageRequest = str_replace(array("_", "-", "."), "\\", $requestedPage);
        }

        $returnTo = $_GET["redirto"] ?? "";
        if (is_string($returnTo) && !preg_match('/[\x00-\x20\\\\]/', $returnTo)) {
            $parts = parse_url($returnTo);
            $localPath = '/' . trim(Context::getContextByKey("BASE_DIR"), '/') . '/index.php';
            if ($parts && !isset($parts['scheme']) && !isset($parts['host'])
                && in_array($parts['path'] ?? '', ['index.php', '/index.php', $localPath], true)
                && substr($returnTo, 0, 2) !== '//') {
                Context::setContext("redirto", $returnTo);
            }
        }
        Context::setContext("request_uri", $_SERVER["REQUEST_URI"] ?? "");
        Context::setContext("siteNotice", htmlspecialchars($_SESSION["siteNotice"] ?? "", ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8"));
        unset($_SESSION["siteNotice"]);
        return "Controllers\\" . $pageRequest;
    }
    public static function redirectTo($url)
    {
        if (Context::getContextByKey("USE_URLREWRITE") == "1") {
            header("Location:" . \Views\Renderer::rewriteUrl($url));
        } else {
            header("Location:" . $url);
        }

        die();
    }
    public static function redirectToWithMsg($url, $msg)
    {
        $_SESSION["siteNotice"] = (string) $msg;
        self::redirectTo($url);
    }
    public static function addLink($href)
    {
        $tmpLinks = \Utilities\Context::getContextByKey("SiteLinks");
        if ($tmpLinks === "") {
            $tmpLinks = array($href);
        } else {
            $tmpLinks[] = $href;
        }
        \Utilities\Context::setContext("SiteLinks", $tmpLinks);
    }
    public static function addBeginScript($src)
    {
        $tmpSrcs = \Utilities\Context::getContextByKey("BeginScripts");
        if ($tmpSrcs === "") {
            $tmpSrcs = array($src);
        } else {
            $tmpSrcs[] = $src;
        }
        \Utilities\Context::setContext("BeginScripts", $tmpSrcs);
    }
    public static function addEndScript($src)
    {
        $tmpSrcs = \Utilities\Context::getContextByKey("EndScripts");
        if ($tmpSrcs === "") {
            $tmpSrcs = array($src);
        } else {
            $tmpSrcs[] = $src;
        }
        \Utilities\Context::setContext("EndScripts", $tmpSrcs);
    }
    public static function logError($ex, $errorCode)
    {
        error_log($ex->getMessage());
        \Utilities\Context::setContext("ERROR_CODE", $errorCode);
        \Utilities\Context::setContext("ERROR_MSG", htmlspecialchars($ex->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8"));
    }
}
