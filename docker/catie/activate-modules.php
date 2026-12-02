<?php
/**
 * CATIE — active au démarrage du conteneur les modules listés dans DOLI_ACTIVATE_MODULES
 * (appelé par docker-entrypoint) : php84 activate-modules.php modGaaspard [modX …]
 *
 * Seulement ceux qui ne sont pas encore actifs : un module déjà actif n'est pas touché
 * (pour recharger un descripteur modifié, désactiver / réactiver dans Dolibarr ou lancer
 * le script d'activation du module).
 */

if (PHP_SAPI !== 'cli') {
	exit(1);
}
define('NOSESSION', 1);
define('NOREQUIREMENU', 1);
define('NOREQUIREHTML', 1);
define('NOREQUIREAJAX', 1);

require_once '/var/www/html/master.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/user/class/user.class.php';

global $db, $user;

$res = $db->query("SELECT rowid FROM ".MAIN_DB_PREFIX."user WHERE admin = 1 AND statut = 1 ORDER BY rowid LIMIT 1");
$obj = $res ? $db->fetch_object($res) : null;
if (!$obj) {
	fwrite(STDERR, "activate-modules : aucun administrateur actif, rien d'activé.\n");
	exit(1);
}
$user = new User($db);
$user->fetch($obj->rowid);
$user->loadRights();

$status = 0;
foreach (array_slice($argv, 1) as $module) {
	if (!preg_match('/^mod[A-Za-z0-9_]+$/', $module)) {
		fwrite(STDERR, "activate-modules : nom invalide « $module ».\n");
		$status = 1;
		continue;
	}
	$key = strtolower(substr($module, 3));
	if (isModEnabled($key)) {
		print "activate-modules : $module déjà actif.\n";
		continue;
	}
	$result = activateModule($module);
	if (!empty($result['errors'])) {
		fwrite(STDERR, "activate-modules : $module : ".implode(' ; ', $result['errors'])."\n");
		$status = 1;
	} else {
		print "activate-modules : $module activé.\n";
	}
}
exit($status);
