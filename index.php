<?php


use Utilities\Context;
use Utilities\Site;

ini_set("display_errors", "0");
ini_set("zend.exception_ignore_args", "1");
require __DIR__ . '/vendor/autoload.php';
session_start();

try {
    Site::configure();
    Site::addEndScript("public/js/password-visibility.js");
    $pageRequest = Site::getPageRequest();
    if (!class_exists($pageRequest) || !is_subclass_of($pageRequest, \Controllers\IController::class)
        || !(new \ReflectionClass($pageRequest))->isInstantiable()) {
        $instance = new \Controllers\Error();
    } else {
        $instance = new $pageRequest();
    }
    $instance->run();
    die();
} catch (\Controllers\PrivateNoAuthException $ex) {
    $instance = new \Controllers\NoAuth();
    $instance->run();
    die();
} catch (\Controllers\PrivateNoLoggedException $ex) {
    $redirTo = urlencode(Context::getContextByKey("request_uri"));
    Site::redirectTo("index.php?page=Sec_Login&redirto=" . $redirTo);
    die();
} catch (Exception $ex) {
    Site::logError($ex, 500);
    $instance = new \Controllers\Error();
    $instance->run();
    die();
} catch (Error $ex) {
    Site::logError($ex, 500);
    $instance = new \Controllers\Error();
    $instance->run();
    die();
}
