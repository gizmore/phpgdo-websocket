<?php
namespace GDO\Websocket\Server;

use GDO\CLI\CLI;
use GDO\Core\Application;
use GDO\Core\Debug;
use GDO\Core\GDT;
use GDO\Core\GDO_DBException;
use GDO\Core\Logger;
use GDO\Core\Method\Stub;
use GDO\Core\ModuleLoader;
use GDO\DB\Database;
use GDO\Form\GDT_Form;
use GDO\Language\Trans;
use GDO\Session\GDO_Session;
use GDO\Websocket\Method\Run;
use GDO\Websocket\Module_Websocket;

# Load config
require_once 'protected/config.php'; # <-- You might need to adjust this path.
require_once 'GDO7.php';

CLI::init();

# Autoloader for ratchet
require_once 'GDO/Websocket/gwf4-ratchet/autoload.php';

# Init some config like
$_SERVER['REQUEST_URI'] = 'ws.php';
$_REQUEST['_ajax'] = '1';
$_REQUEST['_fmt'] = 'json';
$_REQUEST['_mo'] = 'Websocket';
$_REQUEST['_me'] = 'Run';
global $me;
$me = Stub::make();

# Bootstrap
class GWS_ServerMain extends Application
{

	public function isCLI(): bool { return true; }

	public function isWebsocket(): bool { return true; }

}

$app = GWS_ServerMain::init();
$app->cli();
$app->verb(GDT_Form::POST);
$app->modeDetected(GDT::RENDER_BINARY);

Application::$MODE = GDT::RENDER_TEXT;
Trans::$ISO = GDO_LANGUAGE;
Logger::init(null, Logger::ALL & ~Logger::BUFFERED); # 1st init as guest
Debug::init();
Debug::enableErrorHandler();
Debug::setDieOnError(false);
Debug::setMailOnError(GDO_SEND_ERROR_MAILS);
Database::init();
GDO_Session::init(GDO_SESS_NAME, GDO_SESS_DOMAIN, GDO_SESS_TIME, !GDO_SESS_JS, GDO_SESS_HTTPS);
$loader = ModuleLoader::instance();
// Build the long-running worker's command registry from the installed modules.
// A transient database failure during boot can leave the shared module cache empty.
if (GDO_DB_ENABLED)
{
	try
	{
		Database::instance()->getLink();
	}
	catch (GDO_DBException $ex)
	{
		fwrite(STDERR, "WebSocket startup aborted: database unavailable.\n");
		exit(1);
	}
	$modules = $loader->loadModules(true, false);
	if (!isset($modules['websocket']) || !$modules['websocket']->isEnabled())
	{
		fwrite(STDERR, "WebSocket startup aborted: installed Websocket module unavailable.\n");
		exit(1);
	}
}
else
{
	$loader->loadModulesCache();
}
if (!$loader->initModules())
{
	fwrite(STDERR, "WebSocket startup aborted: module initialization failed.\n");
	exit(1);
}
Trans::inited();
define('GDO_CORE_STABLE', true); # all fine? @deprecated

# Create WS
Run::make()->run();
