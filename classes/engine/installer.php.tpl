<?php
/*
 * Site Porter installer. Put it next to its archives in the public folder of the new site and open it with the browser.
 *
 * Site Porter is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License
 * as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later version.
 * It is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY. See <http://www.gnu.org/licenses/>.
 * Copyright 2027 Daniele Lolli (UncleDan).
 *
 * Written for old versions of PHP too: where the version is wrong it has to say so, not to break.
 */
error_reporting(E_ALL);
ini_set('display_errors', '0');
umask(0022);
$P = /*DATA*/array()/*END*/;
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
if (!$P) {
    http_response_code(404);
    exit;
}
if (PHP_VERSION_ID < 70100) {
    http_response_code(500);
    exit('PHP ' . $P['phpmin'] . ' or later is needed, here it is ' . PHP_VERSION . '.');
}

// ---------------------------------------------------------------- Texts.
function texts() {
    return array(
        'title' => array('{0}: new site', '{0}: nuovo sito'),
        'made' => array('Package created on {0}.', 'Pacchetto creato il {0}.'),
        'noscript' => array('JavaScript is needed.', 'Serve JavaScript.'),
        'password' => array('Password of the package', 'Password del pacchetto'),
        'password_help' => array('The one chosen when the package was created. For backups, the password of the backups at that time.', 'Quella scelta quando il pacchetto è stato creato. Per i backup, la password dei backup di quel momento.'),
        'continue' => array('Continue', 'Continua'),
        'checks' => array('Checks', 'Controlli'),
        'recheck' => array('Fix the points marked and check again', 'Sistema i punti segnati e ricontrolla'),
        'php_ok' => array('PHP {0}', 'PHP {0}'),
        'php_no' => array('PHP {1} or later is needed, here it is {0}. It is usually changed in the control panel of the hosting.', 'Serve PHP {1} o successivo, qui c\'è {0}. Di solito si cambia dal pannello dell\'hosting.'),
        'php_new' => array('The old site used PHP {1}, here it is {0}. If something does not work, choose {1} in the control panel of the hosting.', 'Il vecchio sito usava PHP {1}, qui c\'è {0}. Se qualcosa non funziona scegli {1} nel pannello dell\'hosting.'),
        'ext_ok' => array('PHP extensions', 'Estensioni di PHP'),
        'ext_no' => array('These PHP extensions are missing: {0}. They are usually turned on in the control panel of the hosting.', 'Mancano le estensioni di PHP: {0}. Di solito si attivano dal pannello dell\'hosting.'),
        'part_ok' => array('Archives: {0}, {1}', 'Archivi: {0}, {1}'),
        'part_no' => array('{0} is missing: put it next to this file, without changing its name.', 'Manca {0}: va messo accanto a questo file, senza cambiargli nome.'),
        'part_cut' => array('{0} is {1} bytes instead of {2}: the upload was interrupted. Upload it again in binary mode.', '{0} pesa {1} byte invece di {2}: il caricamento si è interrotto. Ricaricalo in modalità binaria.'),
        'write_ok' => array('The public folder can be written', 'Cartella pubblica scrivibile'),
        'write_no' => array('PHP cannot write in {0}.', 'PHP non può scrivere in {0}.'),
        'busy_ok' => array('No other program in the public folder', 'Nessun altro programma nella cartella pubblica'),
        'busy_no' => array('There is already another program in the public folder ({0}): use an empty domain or subdomain.', 'Nella cartella pubblica c\'è già un altro programma ({0}): usa un dominio o un sottodominio vuoto.'),
        'space_ok' => array('Disk space', 'Spazio su disco'),
        'space_no' => array('About {0} are needed, and {1} are free.', 'Servono circa {0} liberi, ce ne sono {1}.'),
        'http' => array('This page is open in http: passwords and data travel in clear. Turn on the certificate and open it again in https before going on with real data.', 'Questa pagina è aperta in http: password e dati viaggiano in chiaro. Prima di continuare con dati veri attiva il certificato e riaprila in https.'),
        'memory' => array('PHP has only {0} of memory: at least 128M are needed.', 'PHP ha solo {0} di memoria: ne servono almeno 128M.'),
        'vars' => array('max_input_vars is {0}: Moodle asks for 5000. It is changed in the control panel of the hosting.', 'max_input_vars vale {0}: Moodle chiede 5000. Si cambia dal pannello dell\'hosting.'),
        'db' => array('Database', 'Database'),
        'db_help' => array('It must already exist and be empty. It is created in the control panel of the hosting, with a user that has all the permissions.', 'Deve esistere già ed essere vuoto. Si crea dal pannello dell\'hosting, con un utente che abbia tutti i permessi.'),
        'server' => array('Server', 'Server'),
        'dbname' => array('Name of the database', 'Nome del database'),
        'user' => array('User', 'Utente'),
        'dbpassword' => array('Password', 'Password'),
        'use' => array('What is the new site for?', 'A che cosa serve il nuovo sito?'),
        'copy' => array('It is a test copy.', 'È una copia di prova.'),
        'replace' => array('It replaces the old one.', 'Sostituisce il vecchio.'),
        'login' => array('People log in as before.', 'Si entra con le stesse credenziali di prima.'),
        'present' => array('Files already here', 'File già presenti'),
        'move' => array('Move those in the way to {0}. They are not deleted.', 'Sposta quelli che danno fastidio in {0}. Non vengono eliminati.'),
        'more' => array('Other settings', 'Altre impostazioni'),
        'address' => array('Address of the site', 'Indirizzo del sito'),
        'codedir' => array('Folder of the program', 'Cartella del programma'),
        'datadir' => array('Folder of the data', 'Cartella dei dati'),
        'inside' => array('PHP cannot write outside the public folder: this folder will be inside it, closed. The installer checks that it cannot be read from the web.', 'Fuori dalla cartella pubblica PHP non può scrivere: questa cartella starà al suo interno, chiusa. L\'installer controlla che non si legga dal web.'),
        'outside' => array('Outside the public folder of the site.', 'Fuori dalla cartella pubblica del sito.'),
        'install' => array('Install', 'Installa'),
        'checking' => array('Checking', 'Controllo in corso'),
        'started' => array('Installation started', 'Installazione iniziata'),
        'keepopen' => array('Do not close this page.', 'Non chiudere questa pagina.'),
        'restart' => array('Start again', 'Ricomincia da capo'),
        'done' => array('The site is installed and answers.', 'Il sito è installato e risponde.'),
        'last' => array('Last step', 'Ultimo passo'),
        'clean_help' => array('Delete the installer and the archives: leaving them is a risk.', 'Elimina l\'installer e gli archivi: lasciarli è un rischio.'),
        'clean' => array('Delete them and open the site', 'Elimina e apri il sito'),
        'phase_sums' => array('Checking the archives', 'Controllo gli archivi'),
        'phase_probe' => array('Trying out the server', 'Provo il server'),
        'phase_code' => array('Copying the program', 'Copio il programma'),
        'phase_structure' => array('Creating the tables', 'Creo le tabelle'),
        'phase_rows' => array('Loading the data', 'Carico i dati'),
        'phase_files' => array('Loading the files', 'Carico i file'),
        'phase_count' => array('Checking the data', 'Controllo i dati'),
        'phase_settings' => array('Writing the configuration', 'Scrivo la configurazione'),
        'phase_publish' => array('Publishing the site', 'Pubblico il sito'),
        'phase_check' => array('Opening the new site', 'Apro il nuovo sito'),
        'e_session' => array('The session is over: reload the page.', 'La sessione è finita: ricarica la pagina.'),
        'e_password' => array('The password of the package is wrong.', 'La password del pacchetto non è corretta.'),
        'e_address' => array('The address must be like {0}, with nothing else at the end.', 'L\'indirizzo deve essere come {0}, senza altro in fondo.'),
        'e_https' => array('The address is in https but this page is open in http. Turn on the certificate and open it again in https.', 'L\'indirizzo è in https ma questa pagina è aperta in http. Attiva il certificato e riaprila in https.'),
        'e_path' => array('Folders must be written with their full path.', 'Le cartelle vanno scritte con il percorso completo.'),
        'e_contains' => array('The folder {0} cannot contain the public part of the site.', 'La cartella {0} non può contenere la parte pubblica del sito.'),
        'e_notempty' => array('The folder {0} is not empty: write another one.', 'La cartella {0} non è vuota: indicane un\'altra.'),
        'e_separate' => array('Program and data must be in two separate folders.', 'Programma e dati devono stare in due cartelle separate.'),
        'e_mkdir' => array('Cannot create the folder {0}.', 'Non riesco a creare la cartella {0}.'),
        'e_write' => array('Cannot write {0}: check permissions and space.', 'Non riesco a scrivere {0}: controlla permessi e spazio.'),
        'e_move' => array('Cannot move {0}.', 'Non riesco a spostare {0}.'),
        'e_dbname' => array('Write name and user of the database.', 'Indica nome e utente del database.'),
        'e_dbhost' => array('The server of the database is not valid.', 'Il server del database non è valido.'),
        'e_dblogin' => array('The database refuses user or password.', 'Il database rifiuta utente o password.'),
        'e_dbmissing' => array('The database "{0}" does not exist, or the user cannot use it: create it in the control panel of the hosting.', 'Il database "{0}" non esiste o l\'utente non può usarlo: va creato dal pannello dell\'hosting.'),
        'e_dbsilent' => array('The server of the database does not answer at this address: check server and port in the control panel of the hosting.', 'Il server del database non risponde a questo indirizzo: controlla server e porta nel pannello dell\'hosting.'),
        'e_dbfamily' => array('The old site used {0}, here it is {1}. The same kind of database is needed.', 'Il vecchio sito usava {0}, qui c\'è {1}. Serve lo stesso tipo di database.'),
        'e_dbversion' => array('{0} {1} or later is needed, here it is {2}.', 'Serve {0} {1} o successivo, qui c\'è {2}.'),
        'e_dbfull' => array('The database "{0}" is not empty: it has {1} tables. An empty one is needed: nothing is deleted.', 'Il database "{0}" non è vuoto: ha {1} tabelle. Ne serve uno vuoto: non cancello niente.'),
        'e_dbrights' => array('The user of the database does not have all the permissions: it must be able to create, change and delete tables.', 'L\'utente del database non ha tutti i permessi: deve poter creare, modificare ed eliminare tabelle.'),
        'e_dbpacket' => array('The database refuses a row of {0} because it is too large (max_allowed_packet): ask the hosting to raise it.', 'Il database rifiuta una riga di {0} perché è troppo grande (max_allowed_packet): chiedi all\'hosting di alzarlo.'),
        'e_db' => array('The database answers: {0}', 'Il database risponde: {0}'),
        'e_use' => array('Choose whether the new site is a test copy or replaces the old one.', 'Scegli se il nuovo sito è una copia di prova o sostituisce il vecchio.'),
        'e_present' => array('There are files to move in the public folder: your consent is needed.', 'Nella cartella pubblica ci sono file da spostare: serve la conferma.'),
        'e_damaged' => array('{0} is damaged or does not belong to this installer: upload it again.', '{0} è danneggiato o non è di questo installer: ricaricalo.'),
        'e_zip' => array('Cannot open {0}.', 'Non riesco ad aprire {0}.'),
        'e_chunk' => array('The content of {0} is damaged.', 'Il contenuto di {0} è danneggiato.'),
        'e_names' => array('The archive contains paths that are not allowed.', 'L\'archivio contiene percorsi non ammessi.'),
        'e_exposed' => array('The private folders can be read from the web: this server ignores .htaccess files. Write a folder outside the public one, or ask the hosting.', 'Le cartelle riservate si leggono dal web: questo server ignora i file .htaccess. Indica una cartella fuori da quella pubblica, oppure chiedi al fornitore.'),
        'e_layout' => array('This version of Moodle keeps most of its files outside the public folder, and this hosting accepts neither links nor rewrite rules. In the control panel make the domain point to a folder named "public" (for example {0}), move these files there and open the installer again.', 'Questa versione di Moodle tiene la maggior parte dei file fuori dalla cartella pubblica, e questo hosting non accetta né collegamenti né regole di riscrittura. Nel pannello fai puntare il dominio a una cartella chiamata "public" (per esempio {0}), sposta lì questi file e riapri l\'installer.'),
        'e_count' => array('The table {0} has {1} rows instead of {2}. Start again.', 'La tabella {0} ha {1} righe invece di {2}. Ricomincia da capo.'),
        'e_config' => array('Cannot write the configuration: {0} was not found.', 'Non riesco a scrivere la configurazione: non trovo {0}.'),
        'e_check' => array('The program is installed, but its login page answers {0}. The reason is in the error log of the server.', 'Il programma è installato, ma la pagina di accesso risponde {0}. Il motivo è nel registro degli errori del server.'),
        'e_unfinished' => array('The installation is not finished.', 'L\'installazione non è finita.'),
        'e_finished' => array('The installation has already reached the end.', 'L\'installazione è già arrivata alla fine.'),
        'e_delete' => array('Cannot delete {0}: delete it by hand.', 'Non riesco a eliminare {0}: eliminalo a mano.'),
        'e_stopped' => array('PHP stopped: {0}', 'PHP si è interrotto: {0}'),
        'e_cut' => array('The server cut the request short ({0}).', 'Il server ha interrotto la richiesta ({0}).'),
        'e_silent' => array('The server does not answer.', 'Il server non risponde.'),
        'e_error' => array('Error: {0}', 'Errore: {0}'),
        'n_previous' => array('The files that were here are in {0}.', 'I file che erano qui sono in {0}.'),
        'n_missing' => array('{0} files were already missing on the old site.', '{0} file mancavano già nel vecchio sito.'),
    ) + site_texts();
}
function lang() {
    if (isset($_GET['lang']) && in_array($_GET['lang'], array('en', 'it'), true)) {
        $_SESSION['lang'] = $_GET['lang'];
    }
    if (isset($_SESSION['lang'])) {
        return $_SESSION['lang'];
    }
    return isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) && preg_match('/^it\b/i', $_SERVER['HTTP_ACCEPT_LANGUAGE']) ? 'it' : 'en';
}
function t($k) {
    static $t = null;
    if (!$t) {
        $t = texts();
    }
    $x = $t[$k][lang() === 'it' ? 1 : 0];
    $r = array();
    foreach (array_slice(func_get_args(), 1) as $i => $v) {
        $r['{' . $i . '}'] = $v;
    }
    return strtr($x, $r);
}

// ---------------------------------------------------------------- Helpers.
class Stop extends Exception {
}
function stop($k) {
    throw new Stop(call_user_func_array('t', func_get_args()));
}
function h($x) {
    return htmlspecialchars((string) $x, ENT_QUOTES, 'UTF-8');
}
function is_https() {
    return (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
}
function root() {
    return rtrim(str_replace('\\', '/', __DIR__), '/');
}
/** Path of this folder in the address, without the last slash: "" or "/shop". */
function base_path() {
    return rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
}
function is_inside($x, $d) {
    return strpos(rtrim($x, '/') . '/', rtrim($d, '/') . '/') === 0;
}
function megabytes($x) {
    return number_format($x / 1048576, 0, '', ' ') . ' MB';
}
function write_file($f, $x, $mode = null) {
    if (@file_put_contents($f, $x) !== strlen($x)) {
        stop('e_write', $f);
    }
    if ($mode !== null) {
        @chmod($f, $mode);
    }
}
function make_dir($d, $mode = 0755) {
    if (!is_dir($d) && !@mkdir($d, $mode, true) && !is_dir($d)) {
        stop('e_mkdir', $d);
    }
}
/** The address of a folder inside the public one. */
function web_path($d) {
    return base_path() . implode('/', array_map('rawurlencode', explode('/', substr($d, strlen(root())))));
}
const MARK = '.siteporter-installer'; // Put in the folders created here: only those can be used again.

ini_set('session.use_strict_mode', '1');
session_name('siteporter');
session_set_cookie_params(0, '/', '', is_https(), true);
if (!function_exists('session_start') || !@session_start()) {
    http_response_code(500);
    exit('PHP cannot open a session: ask your hosting provider.');
}
if (empty($_SESSION['t']) || $_SESSION['p'] !== $P['id']) {
    // Another package starts again.
    $_SESSION = array('p' => $P['id'], 't' => bin2hex(random_bytes(16))) + (isset($_SESSION['lang']) ? array('lang' => $_SESSION['lang']) : array());
}
$S = &$_SESSION;

/** Working folder inside the public one, for what has to be on the same disk. The name cannot be guessed. */
function work_dir() {
    global $P;
    return root() . '/siteporter-' . $P['id'];
}

/** The highest folder outside the public part. The folder of an added domain is often inside the public one of the main domain. */
function base_dir() {
    $r = root();
    $p = explode('/', $r);
    $names = array('public_html', 'htdocs', 'httpdocs', 'www', 'html', 'web', 'public', 'webroot');
    $up = dirname($r);
    foreach ($p as $i => $x) {
        if ($i > 1 && in_array(strtolower($x), $names, true)) {
            $high = implode('/', array_slice($p, 0, $i));
            if ($high !== '/var' && @is_writable($high)) {
                $up = $high;
            }
            break;
        }
    }
    return $up !== '/' && @is_writable($up) ? $up : $r;
}
function is_free($d, $id) {
    return !@file_exists($d) || (@is_dir($d) && count(@scandir($d) ?: array()) === 2) || trim((string) @file_get_contents("$d/" . MARK)) === $id;
}
/** Proposes free folders for program and data. */
function propose($id) {
    $b = base_dir();
    $n = $b === root() ? 'moodle-' . substr($id, 0, 6) : 'moodle';
    for ($i = 1; !is_free("$b/$n", $id) || !is_free("$b/{$n}data", $id); $i++) {
        $n = preg_replace('/_\d+$/', '', $n) . '_' . ($i + 1);
    }
    return array("$b/$n", "$b/{$n}data");
}
/** True when the domain already points to a folder named "public" whose parent can be used. */
function is_native() {
    $up = dirname(root());
    return basename(root()) === 'public' && base_path() === '' && @is_writable($up) && !file_exists("$up/lib") && !file_exists("$up/config.php");
}

// ---------------------------------------------------------------- Checks.
/** @return array[] Each one is [result: yes, no, warn; text]. */
function checks($P) {
    $r = array();
    $v = PHP_VERSION;
    $r[] = version_compare($v, $P['phpmin'], '>=') ? array('yes', t('php_ok', $v)) : array('no', t('php_no', $v, $P['phpmin']));
    if (version_compare(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION, $P['phpfrom'], '>')) {
        $r[] = array('warn', t('php_new', $v, $P['phpfrom']));
    }
    $m = array_filter($P['extensions'], function ($x) {
        return !extension_loaded($x);
    });
    $r[] = $m ? array('no', t('ext_no', implode(', ', $m))) : array('yes', t('ext_ok'));
    $bad = false;
    $total = 0;
    foreach ($P['parts'] as $x) {
        $f = root() . '/' . $x['name'];
        $total += $x['bytes'];
        if (!is_file($f)) {
            $r[] = array('no', t('part_no', $x['name']));
            $bad = true;
        } else if (filesize($f) !== $x['bytes']) {
            $r[] = array('no', t('part_cut', $x['name'], filesize($f), $x['bytes']));
            $bad = true;
        }
    }
    if (!$bad) {
        $r[] = array('yes', t('part_ok', count($P['parts']), megabytes($total)));
    }
    $r[] = @is_writable(root()) ? array('yes', t('write_ok')) : array('no', t('write_no', root()));
    $b = site_present(root());
    $r[] = $b ? array('no', t('busy_no', $b)) : array('yes', t('busy_ok'));
    $free = function_exists('disk_free_space') ? @disk_free_space(root()) : false;
    if ($free !== false) {
        $need = $P['raw'] * 1.05 + 5e7;
        $r[] = $free > $need ? array('yes', t('space_ok')) : array('no', t('space_no', megabytes($need), megabytes($free)));
    }
    if (!is_https()) {
        $r[] = array('warn', t('http'));
    }
    $m = ini_get('memory_limit');
    if ((int) $m > 0 && preg_match('/M$/i', $m) && (int) $m < 128) {
        $r[] = array('warn', t('memory', $m));
    }
    return array_merge($r, site_checks());
}
/** Name of a file that shows there is already a program, or an empty string. */
function site_present($d) {
    foreach (array('config.php', 'wp-config.php', 'wp-load.php', 'configuration.php', 'version.php', 'index.php') as $x) {
        if (file_exists("$d/$x")) {
            return $x;
        }
    }
    return '';
}
/** What is already in the public folder, apart from our files and those of the hosting. */
function present($P) {
    $ours = array('.', '..', basename(__FILE__), '.well-known', 'cgi-bin', '.user.ini', 'php.ini', '.ftpquota', 'error_log', basename(work_dir()));
    foreach ($P['parts'] as $x) {
        $ours[] = $x['name'];
    }
    return array_values(array_filter(array_diff(scandir(root()) ?: array(), $ours), function ($x) {
        return !is_file(root() . "/$x/" . MARK) && !preg_match('/^siteporter-.*-installer\.php$|\.part\d+\.zip$/', $x);
    }));
}

// ---------------------------------------------------------------- Database.
if (class_exists('mysqli')) { // Without it the checks say so.
    /** Connection that always complains by exception. */
    class Db extends mysqli {
        #[\ReturnTypeWillChange]
        public function query($q, $mode = MYSQLI_STORE_RESULT) {
            $r = parent::query($q, $mode);
            if ($r === false) {
                throw new mysqli_sql_exception($this->error, $this->errno);
            }
            return $r;
        }
    }
}
function connect($c) {
    mysqli_report(MYSQLI_REPORT_OFF);
    $d = new Db();
    $d->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);
    if (!@$d->real_connect($c['socket'] !== '' ? 'localhost' : $c['host'], $c['user'], $c['password'], $c['name'], $c['socket'] !== '' ? 0 : $c['port'], $c['socket'] !== '' ? $c['socket'] : null)) {
        throw new mysqli_sql_exception((string) $d->connect_error, $d->connect_errno);
    }
    $d->set_charset('utf8mb4');
    $d->query("SET SESSION sql_mode = 'NO_AUTO_VALUE_ON_ZERO', FOREIGN_KEY_CHECKS = 0, UNIQUE_CHECKS = 0");
    return $d;
}
function q($x) {
    return '`' . str_replace('`', '``', $x) . '`';
}
/** Checks version and permissions of the database: it must be empty, or hold only an interrupted attempt of this package. */
function check_database($c, $P) {
    try {
        $d = connect($c);
    } catch (mysqli_sql_exception $x) {
        $n = $x->getCode();
        if (in_array($n, array(1045, 1698), true)) {
            stop('e_dblogin');
        }
        in_array($n, array(1044, 1049), true) ? stop('e_dbmissing', $c['name']) : stop('e_dbsilent');
    }
    $v = (string) $d->query('SELECT VERSION()')->fetch_row()[0];
    $maria = stripos($v, 'mariadb') !== false;
    preg_match('/(\d+\.\d+)\.\d+(?=-mariadb)|^(\d+\.\d+)/i', $v, $m);
    $n = $m[count($m) - 1];
    $family = $maria ? 'mariadb' : 'mysql';
    $names = array('mariadb' => 'MariaDB', 'mysql' => 'MySQL');
    if ($family !== $P['dbfamily']) {
        stop('e_dbfamily', $names[$P['dbfamily']], $names[$family]);
    }
    if (version_compare($n, $P['dbmin'], '<')) {
        stop('e_dbversion', $names[$family], $P['dbmin'], $n);
    }
    $t = array();
    foreach ($d->query('SHOW TABLES')->fetch_all() as $x) {
        $t[] = $x[0];
    }
    if ($t) {
        $ours = in_array('siteporter_installer', $t, true) && $d->query('SELECT package FROM siteporter_installer')->fetch_row()[0] === $P['id'];
        if (!$ours) {
            stop('e_dbfull', $c['name'], count($t));
        }
        // Ours goes last: if this is cut short, the next attempt still recognises it.
        foreach (array_merge(array_diff($t, array('siteporter_installer')), array('siteporter_installer')) as $x) {
            $d->query('DROP TABLE ' . q($x));
        }
    }
    try {
        $d->query('CREATE TABLE siteporter_installer (package CHAR(16) NOT NULL PRIMARY KEY, part INT NOT NULL DEFAULT 0, entry INT NOT NULL DEFAULT 0) ENGINE=InnoDB');
        $d->query('ALTER TABLE siteporter_installer ADD INDEX siteporter_x (part)');
        $d->query("INSERT INTO siteporter_installer (package) VALUES ('{$P['id']}')");
    } catch (mysqli_sql_exception $x) {
        stop('e_dbrights');
    }
}
/** Whether the server knows a collation. It is tried out: the lists of MariaDB do not have the full names. */
function knows($d, $collation) {
    static $known = array();
    if (!isset($known[$collation])) {
        try {
            $d->query("SELECT CONVERT('' USING " . strtok($collation, '_') . ") COLLATE $collation");
            $known[$collation] = true;
        } catch (mysqli_sql_exception $x) {
            $known[$collation] = false;
        }
    }
    return $known[$collation];
}
/** Collations this server does not know are replaced with a common one. */
function adapt($create, $d) {
    return preg_replace_callback('/\bCOLLATE([ =]+)(\w+)/i', function ($m) use ($d) {
        return knows($d, $m[2]) ? $m[0] : 'COLLATE' . $m[1] . strtok($m[2], '_') . '_unicode_ci';
    }, $create);
}

// ---------------------------------------------------------------- Change of address.
/** What to replace: old address and its variants => new ones. */
function replacements($c, $cfg) {
    $r = array();
    $old = preg_replace('~^https?://~', '', $cfg['address']);
    $new = preg_replace('~^https?://~', '', $c['address']);
    if ($cfg['address'] !== $c['address']) {
        foreach (array('http://', 'https://') as $s) {
            $r["$s$old"] = $c['address'];
        }
        if ($old !== $new) {
            $r["//$old"] = "//$new";
        }
        foreach ($r as $a => $b) {
            $r[str_replace('/', '\/', $a)] = str_replace('/', '\/', $b);
            $r[rawurlencode($a)] = rawurlencode($b);
        }
    }
    if (isset($cfg['codepath']) && substr_count($cfg['codepath'], '/') > 1 && $cfg['codepath'] !== root()) {
        $r[$cfg['codepath']] = root();
        $r[str_replace('/', '\/', $cfg['codepath'])] = str_replace('/', '\/', root());
    }
    unset($r[$c['address']]);
    return $r;
}
/** Replaces in a text, also inside serialized values, whose lengths have to be written again. */
class Fixer {
    private $map;
    private $regex;
    public function __construct($map) {
        $this->map = $map;
        if ($map) {
            $k = array_map(function ($x) {
                return preg_quote($x, '~');
            }, array_keys($map));
            usort($k, function ($a, $b) {
                return strlen($b) - strlen($a);
            });
            // Not when the name goes on: example.org must not match example.org.uk, nor /site match /site2.
            $this->regex = '~(?:' . implode('|', $k) . ')(?![A-Za-z0-9_-]|\.[A-Za-z0-9]|:\d)~';
        }
    }
    public function fix($x) {
        if (!$this->map || strlen($x) < 8) {
            return $x;
        }
        if (preg_match('/^(a|O|C):\d+:|^s:\d+:"/', $x)) {
            $y = $this->serialized($x);
            if ($y !== null) {
                return $y;
            }
        }
        $map = $this->map;
        $y = preg_replace_callback($this->regex, function ($m) use ($map) {
            return $map[$m[0]];
        }, $x);
        return $y === null ? $x : $y;
    }
    /** Walks a serialized value and writes it again. Null if it is not one. */
    private function serialized($x) {
        $n = strlen($x);
        $o = '';
        for ($i = 0; $i < $n;) {
            $c = $x[$i];
            if ($c === '}') {
                $o .= '}';
                $i++;
            } else if ($c === 's' && preg_match('/\Gs:(\d+):"/', $x, $m, 0, $i)) {
                $i += strlen($m[0]);
                $l = (int) $m[1];
                if (substr($x, $i + $l, 2) !== '";') {
                    return null;
                }
                $y = $this->fix((string) substr($x, $i, $l));
                $o .= 's:' . strlen($y) . ':"' . $y . '";';
                $i += $l + 2;
            } else if (preg_match('/\G(?:N;|[bidrR]:[^;{}"]*;|a:\d+:\{|O:\d+:"[^"]*":\d+:\{|E:\d+:"[^"]*";)/', $x, $m, 0, $i)) {
                $o .= $m[0];
                $i += strlen($m[0]);
            } else if (preg_match('/\GC:(\d+):"([^"]*)":(\d+):\{/', $x, $m, 0, $i)) {
                $i += strlen($m[0]);
                $y = $this->fix((string) substr($x, $i, (int) $m[3]));
                $o .= "C:{$m[1]}:\"{$m[2]}\":" . strlen($y) . ":{{$y}}";
                $i += (int) $m[3] + 1;
            } else if (trim(substr($x, $i)) === '') {
                return $o . substr($x, $i);
            } else {
                return null;
            }
        }
        return $o;
    }
}

// ---------------------------------------------------------------- Archives.
function open_zip($P, $i) {
    $z = new ZipArchive();
    if ($z->open(root() . '/' . $P['parts'][$i]['name']) !== true) {
        stop('e_zip', $P['parts'][$i]['name']);
    }
    return $z;
}
function decrypt($P, $S, $x, $name) {
    $y = strlen((string) $x) < 29 ? false : openssl_decrypt(substr($x, 28), 'aes-256-gcm', base64_decode($S['k']), OPENSSL_RAW_DATA, substr($x, 0, 12), substr($x, 12, 16), $P['id'] . "|$name");
    if ($y === false) {
        stop('e_chunk', $name);
    }
    return unserialize(gzinflate($y), array('allowed_classes' => false));
}
/** Structure of the database and configuration of the old site. */
function package_config($P, $S) {
    static $x = null;
    if ($x === null) {
        $z = open_zip($P, count($P['parts']) - 1);
        $x = decrypt($P, $S, $z->getFromName('data/config'), 'config');
        $z->close();
    }
    return $x;
}
/** Goes through the entries of a kind, from the position reached, until time is over. True when they are finished. */
function entries($P, &$at, $end, $prefix, $do) {
    $z = null;
    $n = 0;
    while (true) {
        if (!$z) {
            if (!isset($P['parts'][$at[0]])) {
                return true;
            }
            $z = open_zip($P, $at[0]);
        }
        if ($at[1] >= $z->numFiles) {
            $z->close();
            $z = null;
            $at = array($at[0] + 1, 0);
            continue;
        }
        $name = $z->getNameIndex($at[1]);
        if (strpos($name, $prefix) !== 0) {
            return true;
        }
        if ($n++ && microtime(true) >= $end) {
            return false;
        }
        $x = $z->getFromIndex($at[1]);
        if ($x === false) {
            stop('e_chunk', $name);
        }
        $next = array($at[0], $at[1] + 1);
        $do(substr($name, strpos($name, '/') + 1), $x, $next);
        $at = $next;
    }
}
function safe_name($n) {
    if ($n === '' || $n[0] === '/' || strpos("/$n/", '/../') !== false || strpos($n, '\\') !== false || strpos($n, "\0") !== false) {
        stop('e_names');
    }
    return $n;
}

// ---------------------------------------------------------------- Steps.
function phases() {
    return array('sums', 'probe', 'code', 'structure', 'rows', 'files', 'count', 'settings', 'publish', 'check');
}
function next_phase(&$S) {
    $k = phases();
    $S['phase'] = $k[array_search($S['phase'], $k, true) + 1];
    $S['n'] = 0;
}
/** Folder where the program is put at first. */
function staging($c) {
    return $c['mode'] === 'links' || $c['mode'] === 'rewrite' ? $c['code'] : $c['staging'];
}
function deny($d) {
    write_file("$d/.htaccess", "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder deny,allow\nDeny from all\n</IfModule>\n", 0644);
}

/** Reads the form, checks everything and prepares the folders. Nothing of the site is touched. */
function prepare($P, &$S, $in) {
    foreach (checks($P) as $x) {
        if ($x[0] === 'no') {
            throw new Stop($x[1]);
        }
    }
    $v = function ($k) use ($in) {
        return isset($in[$k]) && is_string($in[$k]) ? trim($in[$k]) : '';
    };
    $c = array('address' => rtrim($v('address'), '/'));
    if (!preg_match('~^https?://[A-Za-z0-9.-]+(:\d{1,5})?(/[A-Za-z0-9._\~-]+)*$~D', $c['address'])) {
        stop('e_address', 'https://site.example.org');
    }
    if (strpos($c['address'], 'https://') === 0 && !is_https()) {
        stop('e_https');
    }
    $c['web'] = rtrim((string) parse_url($c['address'], PHP_URL_PATH), '/'); // Path of the site in its address.
    $dirs = $P['layout'] === 'public' && !is_native() ? array('code') : array();
    if ($P['datadir']) {
        $dirs[] = 'data';
    }
    foreach ($dirs as $k) {
        $c[$k] = rtrim($v($k), '/');
        if (!preg_match('~^/[^\x00-\x1f\'"\\\\]+$~D', $c[$k]) || strpos($c[$k] . '/', '/../') !== false || strpos($c[$k], '//') !== false) {
            stop('e_path');
        }
        if ($c[$k] === root() || is_inside(root(), $c[$k])) {
            stop('e_contains', $c[$k]);
        }
        if (!is_free($c[$k], $P['id'])) {
            stop('e_notempty', $c[$k]);
        }
    }
    if (isset($c['code'], $c['data']) && (is_inside($c['data'], $c['code']) || is_inside($c['code'], $c['data']))) {
        stop('e_separate');
    }
    $c['db'] = array('host' => 'localhost', 'port' => 3306, 'socket' => '', 'name' => $v('dbname'), 'user' => $v('dbuser'), 'password' => isset($in['dbpassword']) ? (string) $in['dbpassword'] : '');
    $x = $v('server') === '' ? 'localhost' : $v('server');
    if (preg_match('~^(?:localhost)?:?(/[^:]+)$~', $x, $m)) {
        $c['db']['socket'] = $m[1];
    } else if (preg_match('~^([A-Za-z0-9._-]+)(?::(\d{1,5}))?$~D', $x, $m)) {
        $c['db']['host'] = isset($m[2]) && $m[1] === 'localhost' ? '127.0.0.1' : $m[1]; // With "localhost" the port would be ignored.
        $c['db']['port'] = isset($m[2]) ? (int) $m[2] : 3306;
    } else {
        stop('e_dbhost');
    }
    if ($c['db']['name'] === '' || $c['db']['user'] === '') {
        stop('e_dbname');
    }
    if (!in_array($v('use'), array('copy', 'replace'), true)) {
        stop('e_use');
    }
    $c['copy'] = $v('use') === 'copy';
    if (present($P) && $v('move') !== '1') {
        stop('e_present');
    }
    package_config($P, $S);
    $c['mode'] = $P['layout'] === 'public' ? (is_native() ? 'native' : 'links') : 'plain';
    $c['staging'] = work_dir() . '/site';
    if ($c['mode'] === 'native') {
        $c['staging'] = dirname(root()) . '/siteporter-' . $P['id'];
        $c['code'] = dirname(root());
    }
    make_dir(work_dir());
    write_file(work_dir() . '/' . MARK, $P['id']);
    if (isset($c['data'])) {
        make_dir($c['data'], 0750);
        write_file($c['data'] . '/' . MARK, $P['id'], 0600);
    }
    if ($c['mode'] === 'links') {
        make_dir($c['code']);
        write_file($c['code'] . '/' . MARK, $P['id'], 0600);
    }
    check_database($c['db'], $P);
    $S['c'] = $c;
    $S['phase'] = 'sums';
    $S['n'] = 0;
    $S['at'] = array(0, 0);
    unset($S['published']);
}

/** Small files that the browser tries to open, to know what this server allows. */
function probes($P, &$S) {
    $c = $S['c'];
    $S['probe'] = bin2hex(random_bytes(8));
    $x = $S['probe'];
    $d = work_dir() . "/probe-$x";
    $w = web_path($d);
    make_dir("$d/links");
    make_dir("$d/rules/app/public");
    make_dir("$d/real/sub");
    $php = "<?php echo '$x';";
    write_file("$d/real/sub/index.php", $php, 0644);
    write_file("$d/real/sub/plain.txt", $x, 0644);
    write_file("$d/rules/app/public/index.php", $php, 0644);
    write_file("$d/rules/app/public/plain.txt", $x, 0644);
    write_file("$d/rules/app/secret.txt", $x, 0644);
    write_file("$d/rules/.htaccess", rewrite_rules("$w/rules", 'app'), 0644);
    $r = array('rules1' => "$w/rules/index.php", 'rules2' => "$w/rules/plain.txt", 'rules3' => "$w/rules/app/secret.txt", 'plain' => "$w/real/sub/plain.txt");
    if ($c['mode'] === 'links') {
        // The same kind of link that will be made, from the public folder to the folder of the program.
        make_dir($c['code'] . "/probe-$x/sub");
        write_file($c['code'] . "/probe-$x/sub/index.php", $php, 0644);
        write_file($c['code'] . "/probe-$x/sub/plain.txt", $x, 0644);
        if (function_exists('symlink') && @symlink($c['code'] . "/probe-$x/sub", "$d/links/sub")) {
            $r += array('links1' => "$w/links/sub/index.php", 'links2' => "$w/links/sub/plain.txt");
        }
    }
    foreach (array('code', 'data') as $k) {
        if (isset($c[$k]) && $c['mode'] !== 'native' && is_inside($c[$k], root()) || ($k === 'data' && isset($c[$k]) && is_inside($c[$k], root()))) {
            deny($c[$k]);
            write_file($c[$k] . "/probe-$x.txt", $x, 0644);
            @chmod($c[$k], 0755); // Or the file could be unreadable only because of its permissions.
            $r["secret$k"] = web_path($c[$k]) . "/probe-$x.txt";
        }
    }
    return array('probes' => $r, 'sign' => $x);
}
/** Decides what to do with what the browser has seen: "yes" or an error status for each address. */
function probed($P, &$S, $seen) {
    $c = $S['c'];
    $x = $S['probe'];
    $yes = function ($k) use ($seen) {
        return isset($seen[$k]) && $seen[$k] === 'yes';
    };
    remove_tree(work_dir() . "/probe-$x");
    foreach (array('code', 'data') as $k) {
        if (isset($c[$k])) {
            @unlink($c[$k] . "/probe-$x.txt");
            if ($k === 'code' && $c['mode'] === 'links') {
                remove_tree($c[$k] . "/probe-$x");
            }
        }
    }
    if (isset($c['data'])) {
        @chmod($c['data'], 0750);
    }
    if (!isset($seen['plain'])) {
        stop('e_session');
    }
    $rules = $yes('rules1') && $yes('rules2') && !$yes('rules3');
    $S['rules'] = $rules;
    if ($yes('secretdata')) {
        stop('e_exposed');
    }
    if ($c['mode'] === 'links' && (!$yes('links1') || !$yes('links2') || $yes('secretcode'))) {
        // Without links, the program goes inside the public folder behind rewrite rules.
        if (!$rules) {
            stop($yes('secretcode') ? 'e_exposed' : 'e_layout', dirname(root()) . '/public');
        }
        $old = $c['code'];
        $n = is_inside($old, root()) ? $old : root() . '/moodle';
        for ($i = 2; !is_free($n, $P['id']); $i++) {
            $n = root() . "/moodle_$i";
        }
        if ($n !== $old) {
            @unlink("$old/" . MARK);
            @rmdir($old);
        }
        $c['code'] = $n;
        $c['mode'] = 'rewrite';
        make_dir($n);
        write_file("$n/" . MARK, $P['id'], 0600);
    }
    make_dir($c['staging']);
    deny(work_dir());
    $S['c'] = $c;
    next_phase($S);
}
function remove_tree($d) {
    if (is_link($d) || is_file($d)) {
        @unlink($d);
        return;
    }
    foreach (@scandir($d) ?: array() as $x) {
        if ($x !== '.' && $x !== '..') {
            remove_tree("$d/$x");
        }
    }
    @rmdir($d);
}
/** Keeps this file reachable. The line goes away together with it. */
function installer_rule() {
    return 'RewriteCond %{REQUEST_URI} !/' . preg_quote(basename(__FILE__), '~') . "$\n";
}
/** Rules that send every request to the public folder of a program kept inside. */
function rewrite_rules($base, $dir) {
    $q = preg_quote("$base/", '~');
    return "<IfModule mod_rewrite.c>\nRewriteEngine On\nRewriteBase $base/\nRewriteCond %{REQUEST_URI} !^$q" . preg_quote($dir, '~') . "/public/\n"
        . "RewriteCond %{REQUEST_URI} !^{$q}\\.well-known/\n" . installer_rule() . "RewriteRule ^(.*)$ $dir/public/$1 [L]\n</IfModule>\n";
}
/** Of the old .htaccess only the choice of the PHP version is kept: many hostings write it there. */
function php_lines($s) {
    $r = '';
    $s = str_replace("\r", '', $s);
    if (preg_match_all('~^# php -- BEGIN cPanel.*?^# php -- END cPanel[^\n]*\n?~ms', $s, $m)) {
        $r .= implode("\n", $m[0]) . "\n";
        $s = str_replace($m[0], '', $s);
    }
    if (preg_match_all('~^[ \t]*(AddHandler|AddType|SetHandler|suPHP_ConfigPath|FcgidWrapper|Action)\b[^\n]*php[^\n]*$~mi', $s, $m)) {
        $r .= implode("\n", array_map('trim', $m[0])) . "\n";
    }
    return $r;
}

/** A step of a few seconds. Every step can be repeated without harm. */
function advance($P, &$S) {
    $c = $S['c'];
    $r = array();
    $max = (int) ini_get('max_execution_time');
    // The page asks for shorter and shorter steps when the server cuts them.
    $pace = isset($_POST['pace']) ? min(5, max(0, (int) $_POST['pace'])) : 0;
    $end = microtime(true) + ($max > 0 ? min(8, max(2, $max / 4)) : 8) / pow(2, $pace);
    foreach (array('set_time_limit' => 0, 'ignore_user_abort' => true) as $f => $x) {
        if (function_exists($f)) {
            @$f($x);
        }
    }
    switch ($S['phase']) {
        case 'sums':
            $x = $P['parts'][$S['n']];
            if (!hash_equals($x['sha256'], (string) hash_file('sha256', root() . '/' . $x['name']))) {
                stop('e_damaged', $x['name']);
            }
            $S['n']++;
            $r['part'] = $S['n'] / count($P['parts']);
            if ($S['n'] >= count($P['parts'])) {
                next_phase($S);
            }
            break;
        case 'probe':
            return probes($P, $S);
        case 'code':
            $d = staging($c);
            $done = entries($P, $S['at'], $end, 'site/', function ($n, $x) use ($d, &$S) {
                $f = "$d/" . safe_name($n);
                make_dir(dirname($f));
                write_file($f, $x, 0644);
                $S['n']++;
            });
            $r['part'] = $S['n'] / max(1, $P['chunks']['code']);
            if ($done) {
                next_phase($S);
            }
            break;
        case 'structure':
            $d = connect($c['db']);
            $x = package_config($P, $S);
            $names = array_keys($x['tables']);
            for (; $S['n'] < count($names) && microtime(true) < $end; $S['n']++) {
                $d->query('DROP TABLE IF EXISTS ' . q($names[$S['n']]));
                $d->query(adapt($x['tables'][$names[$S['n']]]['create'], $d));
            }
            $r['part'] = $S['n'] / count($names);
            if ($S['n'] >= count($names)) {
                $d->query(sprintf('UPDATE siteporter_installer SET part = %d, entry = %d', $S['at'][0], $S['at'][1]));
                next_phase($S);
            }
            break;
        case 'rows':
            $d = connect($c['db']);
            $x = package_config($P, $S);
            $fixer = new Fixer(replacements($c, $x['config']));
            // The position is in the database, in the same transaction as the rows.
            $at = array_map('intval', $d->query('SELECT part, entry FROM siteporter_installer')->fetch_row());
            $packet = (int) $d->query('SELECT @@max_allowed_packet')->fetch_row()[0];
            $done = entries($P, $at, $end, 'data/db-', function ($n, $raw, $next) use ($P, &$S, $d, $x, $fixer, $packet) {
                $chunk = decrypt($P, $S, $raw, $n);
                $d->query('START TRANSACTION');
                insert_rows($d, $chunk, $x['tables'][$chunk['t']]['columns'], $fixer, $packet, $x['config']['prefix']);
                $d->query(sprintf('UPDATE siteporter_installer SET part = %d, entry = %d', $next[0], $next[1]));
                $d->query('COMMIT');
                $S['n'] = (int) substr($n, 3);
            });
            $S['at'] = $at;
            $r['part'] = $S['n'] / max(1, $P['chunks']['db']);
            if ($done) {
                next_phase($S);
            }
            break;
        case 'files':
            $roots = array('code' => staging($c), 'data' => isset($c['data']) ? $c['data'] : '');
            $done = entries($P, $S['at'], $end, 'data/file-', function ($n, $raw) use ($P, &$S, $roots) {
                foreach (decrypt($P, $S, $raw, $n) as $x) {
                    $data = $x['r'] === 'data';
                    $f = $roots[$x['r']] . '/' . safe_name($x['n']);
                    make_dir(dirname($f), $data ? 0750 : 0755);
                    $h = @fopen($f, 'c+b');
                    if (!$h || ($x['o'] === 0 && !ftruncate($h, 0)) || fseek($h, $x['o']) !== 0 || fwrite($h, $x['d']) !== strlen($x['d']) || !fclose($h)) {
                        stop('e_write', $f);
                    }
                    if ($x['o'] === 0) {
                        @chmod($f, $data ? 0640 : 0644);
                    }
                }
                $S['n']++;
            });
            $r['part'] = $S['n'] / max(1, $P['chunks']['file']);
            if ($done) {
                next_phase($S);
            }
            break;
        case 'count':
            $d = connect($c['db']);
            $x = package_config($P, $S);
            $names = array_keys($x['tables']);
            for (; $S['n'] < count($names) && microtime(true) < $end; $S['n']++) {
                $t = $names[$S['n']];
                $n = (int) $d->query('SELECT COUNT(*) FROM ' . q($t))->fetch_row()[0];
                if ($n !== $x['tables'][$t]['rows']) {
                    stop('e_count', $t, $n, $x['tables'][$t]['rows']);
                }
            }
            $r['part'] = $S['n'] / count($names);
            if ($S['n'] >= count($names)) {
                next_phase($S);
            }
            break;
        case 'settings':
            $d = connect($c['db']);
            $x = package_config($P, $S);
            $S['notes'] = site_settings($P, $c, $x['config'], $d, staging($c), !empty($S['rules']));
            $d->query('DROP TABLE IF EXISTS siteporter_installer');
            next_phase($S);
            break;
        case 'publish':
            $S['moved'] = publish($P, $S, $c) || !empty($S['moved']);
            next_phase($S);
            break;
    }
    return $r;
}
/** Writes the rows of a chunk. */
function insert_rows($d, $chunk, $columns, $fixer, $packet, $prefix) {
    $names = array_keys($columns);
    $table = substr($chunk['t'], strlen($prefix));
    $kinds = array();
    $max = array();
    foreach ($names as $i => $n) {
        $kinds[$i] = $columns[$n][0];
        if ($kinds[$i] === 'text') {
            $kinds[$i] = site_replaces($table, $n);
        }
        $max[$i] = $columns[$n][1];
    }
    $start = 'INSERT INTO ' . q($chunk['t']) . ' (' . implode(',', array_map('q', $names)) . ') VALUES ';
    $limit = min(1000000, max(200000, (int) ($packet / 2)));
    $sql = '';
    $send = function () use (&$sql, $d, $start, $packet, $chunk) {
        if ($sql !== '') {
            if (strlen($sql) + strlen($start) >= $packet) {
                stop('e_dbpacket', $chunk['t']);
            }
            $d->query($start . $sql);
            $sql = '';
        }
    };
    foreach ($chunk['r'] as $row) {
        $v = array();
        foreach ($row as $i => $x) {
            if ($x === null) {
                $v[] = 'NULL';
                continue;
            }
            switch ($kinds[$i]) {
                case 'binary':
                    $v[] = $x === '' ? "''" : "_binary'" . $d->real_escape_string($x) . "'";
                    continue 2;
                case 'bit':
                    $v[] = (string) (int) $x;
                    continue 2;
                case 'encoded':
                    $y = base64_decode($x, true);
                    $z = $y === false ? $x : $fixer->fix($y);
                    $x = $y === false || $z === $y ? $x : base64_encode($z);
                    break;
                case 'replace':
                    $x = $fixer->fix($x);
                    if ($max[$i] && strlen($x) > $max[$i]) {
                        $x = mb_substr($x, 0, $max[$i], 'UTF-8');
                    }
                    break;
            }
            $v[] = "'" . $d->real_escape_string($x) . "'";
        }
        $l = '(' . implode(',', $v) . ')';
        if ($sql !== '' && strlen($sql) + strlen($l) > $limit) {
            $send();
        }
        $sql .= ($sql === '' ? '' : ',') . $l;
    }
    $send();
}
/** Puts the site in the public folder. Until now nothing was visible. */
function publish($P, &$S, $c) {
    $r = root();
    $moved = false;
    $old = work_dir() . '/previous';
    $aside = function ($n) use ($r, $old, &$moved) {
        if (!file_exists("$r/$n") && !is_link("$r/$n")) {
            return;
        }
        make_dir($old);
        if (!@rename("$r/$n", "$old/$n")) {
            stop('e_move', $n);
        }
        $moved = true;
    };
    if (empty($S['published'])) {
        $S['php'] = is_file("$r/.htaccess") ? php_lines((string) file_get_contents("$r/.htaccess")) : '';
        $aside('.htaccess');
        foreach (array('index.html', 'index.htm', 'default.html', 'default.htm', 'default.php', 'home.html') as $x) {
            $aside($x);
        }
        $S['published'] = true;
    }
    $rules = site_rules($P, $c, !empty($S['rules']));
    if ($c['mode'] === 'rewrite') {
        $rules = rewrite_rules($c['web'], basename($c['code'])) . $rules;
    }
    // From one place to the other, entry by entry; if it is repeated it finds only what is left.
    $move = function ($from, $to, $aside) {
        foreach (array_diff(@scandir($from) ?: array(), array('.', '..', MARK)) as $x) {
            if ($aside) {
                $aside($x);
            }
            if (!@rename("$from/$x", "$to/$x")) {
                stop('e_move', $x);
            }
        }
        @unlink("$from/" . MARK);
        @rmdir($from);
    };
    switch ($c['mode']) {
        case 'plain':
            $move($c['staging'], $r, $aside);
            break;
        case 'native':
            if (is_dir($c['staging'] . '/public')) {
                $move($c['staging'] . '/public', $r, $aside);
            }
            $move($c['staging'], dirname($r), null);
            break;
        case 'links':
            foreach (array_diff(scandir($c['code'] . '/public') ?: array(), array('.', '..')) as $x) {
                $to = $c['code'] . "/public/$x";
                if (is_link("$r/$x") && readlink("$r/$x") === $to) {
                    continue;
                }
                $aside($x);
                if (!@symlink($to, "$r/$x")) {
                    stop('e_write', "$r/$x");
                }
            }
            break;
        case 'rewrite':
            deny($c['code']);
            write_file($c['code'] . '/public/.htaccess', "<IfModule mod_authz_core.c>\nRequire all granted\n</IfModule>\n<IfModule !mod_authz_core.c>\nAllow from all\n</IfModule>\n", 0644);
            break;
    }
    if ($S['php'] . $rules !== '') {
        write_file("$r/.htaccess", $S['php'] . $rules, 0644);
    }
    foreach (array('code', 'data') as $k) {
        if (isset($c[$k])) {
            @unlink($c[$k] . '/' . MARK);
        }
    }
    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }
    return $moved;
}

// ---------------------------------------------------------------- Requests.
function status($S, $r) {
    $k = phases();
    $i = array_search($S['phase'], $k, true);
    $part = isset($r['part']) && $r['part'] < 1 ? $r['part'] : 0;
    return array('phase' => $S['phase'], 'text' => t('phase_' . $S['phase']), 'percent' => (int) round(100 * ($i + $part) / count($k))) + $r
        + ($S['phase'] === 'check' ? array('url' => base_path() . '/' . site_login()) : array());
}
function answer($P, &$S, $in) {
    $a = isset($in['a']) && is_string($in['a']) ? $in['a'] : '';
    if ($a === 'enter') {
        sleep(1);
        $x = isset($in['password']) && is_string($in['password']) ? $in['password'] : '';
        if ($x === '' || !password_verify($x, $P['hash'])) {
            stop('e_password');
        }
        session_regenerate_id(true);
        $S['in'] = true;
        $S['k'] = base64_encode(hash_pbkdf2('sha256', $x, base64_decode($P['salt']), $P['rounds'], 32, true));
        return array('ok' => 1);
    }
    if (empty($S['in'])) {
        stop('e_session');
    }
    if ($a === 'prepare') {
        if (!empty($S['phase']) && in_array($S['phase'], array('publish', 'check'), true)) {
            stop('e_finished');
        }
        prepare($P, $S, $in);
        return array('ok' => 1);
    }
    if ($a === 'restart') {
        // Nothing is deleted here: prepare() recognises the folders and the tables of this package.
        if (!empty($S['phase']) && $S['phase'] === 'check') {
            stop('e_finished');
        }
        unset($S['phase'], $S['c']);
        return array('ok' => 1);
    }
    if ($a === 'clean') {
        if (empty($S['done'])) {
            stop('e_unfinished');
        }
        if (!is_dir(work_dir() . '/previous')) {
            remove_tree(work_dir());
        }
        foreach ($P['parts'] as $x) {
            if (file_exists(root() . '/' . $x['name']) && !@unlink(root() . '/' . $x['name'])) {
                stop('e_delete', $x['name']);
            }
        }
        $x = (string) @file_get_contents(root() . '/.htaccess');
        if (strpos($x, installer_rule()) !== false) {
            write_file(root() . '/.htaccess', str_replace(installer_rule(), '', $x));
        }
        if (!@unlink(__FILE__)) {
            stop('e_delete', basename(__FILE__));
        }
        $_SESSION = array();
        session_destroy();
        return array('ok' => 1);
    }
    if (empty($S['c']) || empty($S['phase'])) {
        stop('e_session');
    }
    if ($a === 'probed' && $S['phase'] === 'probe' && !empty($S['probe'])) {
        $x = json_decode(isset($in['seen']) ? (string) $in['seen'] : '', true);
        probed($P, $S, is_array($x) ? $x : array());
        return status($S, array());
    }
    if ($a === 'checked' && $S['phase'] === 'check') {
        if (isset($in['status']) && $in['status'] === 'yes') {
            $S['done'] = true;
            return array('done' => 1);
        }
        stop('e_check', isset($in['status']) ? (int) $in['status'] : 0);
    }
    if ($a === 'advance') {
        return status($S, $S['phase'] === 'check' ? array() : advance($P, $S));
    }
    stop('e_session');
}

/*PLATFORM*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $ok = false;
    ob_start();
    register_shutdown_function(function () use (&$ok) {
        if ($ok) {
            return;
        }
        while (ob_get_level()) {
            ob_end_clean();
        }
        $e = error_get_last();
        http_response_code(500);
        echo json_encode(array('error' => t('e_stopped', $e ? preg_replace('/\s+in \/.*$/s', '', $e['message']) : '?'), 'retry' => 1), JSON_PARTIAL_OUTPUT_ON_ERROR);
    });
    try {
        if (!isset($_POST['t']) || !is_string($_POST['t']) || !hash_equals($S['t'], $_POST['t'])) {
            stop('e_session');
        }
        $r = answer($P, $S, $_POST);
    } catch (Stop $x) {
        http_response_code(422);
        $r = array('error' => $x->getMessage());
    } catch (mysqli_sql_exception $x) {
        http_response_code(500);
        $r = array('error' => t('e_db', $x->getMessage()), 'retry' => 1);
    } catch (Throwable $x) {
        http_response_code(500);
        $r = array('error' => t('e_error', $x->getMessage()), 'retry' => 1);
    }
    $ok = true;
    while (ob_get_level()) {
        ob_end_clean();
    }
    echo json_encode($r, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}

// ---------------------------------------------------------------- Page.
$in = !empty($S['in']);
$resume = $in && !empty($S['phase']);
$checks = $in && !$resume ? checks($P) : array();
$bad = array_filter($checks, function ($x) {
    return $x[0] === 'no';
});
$me = rawurlencode(basename(__FILE__));
$here = (is_https() ? 'https' : 'http') . '://' . preg_replace('/[^A-Za-z0-9.:-]/', '', isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '') . base_path();
list($codedir, $datadir) = propose($P['id']);
$present = present($P);
?><!doctype html><html lang="<?= lang() ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Site Porter</title><style>
*{box-sizing:border-box}body{margin:0;font:16px/1.45 system-ui,"Segoe UI",sans-serif;color:#27303a;background:#f5f6f7}main{max-width:42rem;margin:auto;padding:1rem}h1{font-size:1.45rem}h2{font-size:1.1rem;margin:0 0 .4rem}
.card{background:#fff;border:1px solid #d8dce1;border-radius:8px;padding:.9rem 1rem;margin:0 0 .8rem}.mute{color:#5a6675;font-size:.9rem}label{display:block;margin:.6rem 0 .2rem;font-weight:600}input:not([type=radio]):not([type=checkbox]){font:inherit;width:100%;padding:.5rem;border:1px solid #9aa5b1;border-radius:6px;min-height:2.6rem}
.sc{display:flex;gap:.5rem;font-weight:400;align-items:flex-start}.sc input{margin-top:.25rem;width:1.1rem;height:1.1rem;flex:none}button{font:inherit;padding:.5rem .9rem;border-radius:6px;border:1px solid #2f5d8a;background:#2f5d8a;color:#fff;min-height:2.6rem;cursor:pointer}button[disabled]{opacity:.5}
.msg{padding:.7rem 1rem;border-radius:8px;margin:0 0 .8rem;background:#fde8e6;color:#a3241d}.good{background:#e2f3e8;color:#1b6e3c}ul.c{list-style:none;padding:0;margin:0}ul.c li{padding:.15rem 0}ul.c li.no{color:#a3241d;font-weight:600}ul.c li.warn{color:#8a5200}progress{width:100%;height:1.2rem;accent-color:#1b6e3c}code{background:#eef1f4;padding:.1rem .3rem;border-radius:4px;overflow-wrap:anywhere}.lang{float:right;font-size:.9rem}[hidden]{display:none!important}
</style></head><body><main><p class="lang"><a href="?lang=en">English</a> · <a href="?lang=it">Italiano</a></p><h1><?= h(t('title', site_name())) ?></h1><p class="mute"><?= h(t('made', date('Y-m-d H:i', $P['created']))) ?></p>
<noscript><p class="msg"><?= h(t('noscript')) ?></p></noscript><p class="msg" id="error" role="alert" hidden></p>
<?php if (!$in): ?>
<form class="card" id="enter"><label for="pw"><?= h(t('password')) ?></label><input id="pw" name="password" type="password" required autofocus autocomplete="off"><div class="mute"><?= h(t('password_help')) ?></div><p><button><?= h(t('continue')) ?></button></p></form>
<?php else: ?>
<?php if (!$resume): ?><div id="form"><div class="card"><h2><?= h(t('checks')) ?></h2><ul class="c"><?php foreach ($checks as $x): ?><li class="<?= $x[0] ?>"><?= $x[0] === 'yes' ? '✓' : ($x[0] === 'no' ? '✗' : '!') ?> <?= h($x[1]) ?></li><?php endforeach ?></ul><?php if ($bad): ?><p><a href="<?= h($me) ?>"><?= h(t('recheck')) ?></a></p><?php endif ?></div>
<?php if (!$bad): ?><form id="prepare">
<div class="card"><h2><?= h(t('db')) ?></h2><p class="mute"><?= h(t('db_help')) ?></p><label for="s"><?= h(t('server')) ?></label><input id="s" name="server" value="localhost" required><label for="d"><?= h(t('dbname')) ?></label><input id="d" name="dbname" required autocomplete="off"><label for="u"><?= h(t('user')) ?></label><input id="u" name="dbuser" required autocomplete="off"><label for="w"><?= h(t('dbpassword')) ?></label><input id="w" name="dbpassword" type="password" autocomplete="off"></div>
<div class="card"><h2><?= h(t('use')) ?></h2><label class="sc"><input type="radio" name="use" value="copy" required> <span><strong><?= h(t('copy')) ?></strong> <?= h(t('copy_help')) ?></span></label><label class="sc"><input type="radio" name="use" value="replace"> <span><strong><?= h(t('replace')) ?></strong> <?= h(t('replace_help')) ?></span></label><p class="mute"><?= h(t('login')) ?></p></div>
<?php if ($present): ?><div class="card"><h2><?= h(t('present')) ?></h2><p class="mute"><?= h(implode(', ', array_slice($present, 0, 40))) ?></p><label class="sc"><input type="checkbox" name="move" value="1" required> <span><?= h(t('move', basename(work_dir()) . '/previous')) ?></span></label></div><?php endif ?>
<details class="card"><summary><?= h(t('more')) ?></summary><label for="i"><?= h(t('address')) ?></label><input id="i" name="address" required value="<?= h($here) ?>">
<?php if ($P['layout'] === 'public' && !is_native()): ?><label for="cp"><?= h(t('codedir')) ?></label><input id="cp" name="code" required value="<?= h($codedir) ?>"><?php endif ?>
<?php if ($P['datadir']): ?><label for="cd"><?= h(t('datadir')) ?></label><input id="cd" name="data" required value="<?= h($datadir) ?>"><p class="mute"><?= h(t(is_inside($datadir, root()) ? 'inside' : 'outside')) ?></p><?php endif ?></details>
<p><button><?= h(t('install')) ?></button></p></form><?php endif ?></div><?php endif ?>
<div id="work" class="card" <?= $resume && empty($S['done']) ? '' : 'hidden' ?>><h2 id="phase" role="status"><?= h(t('started')) ?></h2><progress id="bar" max="100" value="0"></progress><p class="mute"><?= h(t('keepopen')) ?></p><p id="again" <?= $resume ? '' : 'hidden' ?>><button type="button" id="retry"><?= h(t('continue')) ?></button> <button type="button" id="restart"><?= h(t('restart')) ?></button></p></div>
<?php if (!empty($S['done'])): ?><p class="msg good"><?= h(t('done')) ?></p><div class="card"><h2><?= h(t('last')) ?></h2><p><?= h(t('clean_help')) ?></p><p><button type="button" id="clean"><?= h(t('clean')) ?></button></p></div>
<div class="card" id="notes"><?php foreach ($S['notes'] as $x): ?><p><?= h($x[0]) ?><?php if (isset($x[1])): ?><br><code><?= h($x[1]) ?></code><?php endif ?></p><?php endforeach ?><?php if (!empty($S['moved'])): ?><p><?= h(t('n_previous', work_dir() . '/previous')) ?></p><?php endif ?><?php if ($P['missing']): ?><p><?= h(t('n_missing', $P['missing'])) ?></p><?php endif ?></div><?php endif ?>
<?php endif ?>
<script>(function () {
var T = <?= json_encode($S['t']) ?>, ME = <?= json_encode($me) ?>, X = <?= json_encode(array('cut' => t('e_cut'), 'silent' => t('e_silent'), 'checking' => t('checking'), 'install' => t('install'), 'mark' => site_login_mark())) ?>, tries = 0, pace = 0;
function $(i) { return document.getElementById(i); }
function error(x) { var e = $('error'); e.textContent = x; e.hidden = !x; if (x) e.scrollIntoView({ block: 'nearest' }); }
function send(d) { d.append('t', T); return fetch(ME, { method: 'POST', body: d, credentials: 'same-origin' }).then(function (r) { return r.text().then(function (x) { var j; try { j = JSON.parse(x); } catch (e) { throw { retry: 1, error: X.cut.replace('{0}', r.status) }; } if (j.error) throw j; return j; }); }); }
function act(a, x) { var d = new FormData(); d.append('a', a); for (var k in x || {}) d.append(k, x[k]); return send(d); }
function broken(e) { if (pace < 5) pace++; if ((!e.error || e.retry) && ++tries < 6) return setTimeout(step, 1000 * tries); tries = 0; error(e.error || X.silent); $('again').hidden = false; }
function step() { error(''); $('again').hidden = true; act('advance', { pace: pace }).then(after).catch(broken); }
function see(u, sign) { return fetch(u, { cache: 'no-store', credentials: 'omit' }).then(function (x) { return x.text().then(function (h) { return h.indexOf(sign) >= 0 && h.indexOf('<' + '?php') < 0 ? 'yes' : String(x.status); }); }).catch(function () { return '0'; }); }
function after(r) {
  tries = 0; if (r.done) { location.replace(ME); return; }
  $('phase').textContent = r.text; $('bar').value = r.percent;
  if (r.probes) { var k = Object.keys(r.probes), seen = {}; return Promise.all(k.map(function (n) { return see(r.probes[n], r.sign).then(function (y) { seen[n] = y; }); })).then(function () { return act('probed', { seen: JSON.stringify(seen) }); }).then(after).catch(broken); }
  if (r.phase === 'check') return see(r.url, X.mark).then(function (s) { return act('checked', { status: s }); }).then(after).catch(broken);
  setTimeout(step, 50);
}
var f = $('enter'); if (f) f.addEventListener('submit', function (e) { e.preventDefault(); var b = f.querySelector('button'); b.disabled = true; error(''); var d = new FormData(f); d.append('a', 'enter'); send(d).then(function () { location.replace(ME); }).catch(function (x) { b.disabled = false; error(x.error || X.silent); }); });
var g = $('prepare'); if (g) g.addEventListener('submit', function (e) { e.preventDefault(); var b = g.querySelector('button'); b.disabled = true; b.textContent = X.checking; error(''); var d = new FormData(g); d.append('a', 'prepare'); send(d).then(function () { $('form').hidden = true; $('work').hidden = false; step(); }).catch(function (x) { b.disabled = false; b.textContent = X.install; error(x.error || X.silent); }); });
if ($('retry')) { $('retry').addEventListener('click', step); $('restart').addEventListener('click', function () { act('restart').then(function () { location.replace(ME); }).catch(function (x) { error(x.error || X.silent); }); }); }
if ($('clean')) $('clean').addEventListener('click', function () { act('clean').then(function () { location.href = './'; }).catch(function (x) { error(x.error || X.silent); }); });
})();</script></main></body></html>
