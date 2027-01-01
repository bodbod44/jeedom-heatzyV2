<?php

/* This file is part of Jeedom.
 *
* Jeedom is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* Jeedom is distributed in the hope that it will be useful,
* but WITHOUT ANY WARRANTY; without even the implied warranty of
* MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
* GNU General Public License for more details.
*
* You should have received a copy of the GNU General Public License
* along with Jeedom. If not, see <http://www.gnu.org/licenses/>.
*/

/* * ***************************Includes********************************* */
require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';

/* xxxxxxxxxxx bodbod */
$s = require_once('heatzyHttpGizwits.class.php');
if( $s != 1 ) 
	log::add('heatzy', 'error', __METHOD__.'(ln '.__LINE__.')'.' : error require_once='.$s);

/* xxxxxxxxxxx bodbod */
/*$s = require_once('heatzyLocalGizwits.class.php');
if( $s != 1 ) 
	log::add('heatzy', 'error', __METHOD__.'(ln '.__LINE__.')'.' : error require_once='.$s);*/

/* xxxxxxxxxxx bodbod */
$s = require_once('heatzySynchro.class.php');
if( $s != 1 ) 
	log::add('heatzy', 'error', __METHOD__.'(ln '.__LINE__.')'.' : error require_once='.$s);


/**
 * 
 * @brief Class heatzy                    
 *
 */
class heatzy extends eqLogic {
    /*
         public static function Affiche_trame( $trame , $tab = false ) {
       
       $chrs = [];
       for ($i = 0; $i<strlen($trame); $i++)    {
         $chrs[] = ord($trame[$i]);
         //log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : '.$i.'='.ord($trame[$i]) );
       }
       if( $tab )
         log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : taille='.strlen($trame).' - '.var_export( $chrs , true) );
       else
       	log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : taille='.strlen($trame).' - '.bin2hex( $trame ) );
       
     }
  
  public static function send($s, $hex) { fwrite($s, hex2bin($hex)); return bin2hex(fread($s, 512)); }
//$read = '000000030400009002';
  
  public static function frame($cmd, $payload = '') {
    $body = "\x00" . pack('n', $cmd) . $payload;      // flag + cmd + payload
    return "\x00\x00\x00\x03" . chr(strlen($body)) . $body;
}
  
  // Fonction de remplacement du mode
	public static function remplacerMode(string $statut, int $valeur): string {
    $statut[0] = chr(((ord($statut[0]) & ~0x07) | $valeur) & 0xFF);
    return $statut;
}*/
  
  
   public static function test() {
     
		//LocalGizwits::Cherche() ;
     //$message = self::getConsignes('noax33KdpDsRGMJHNnvnhV') ;
        HttpGizwits::ListerWriteFileDataPoint() ;
     
     return ;

     
             // Usage: php heatzy_lan.php <IP> <PASSCODE> <ACTION>
        // Actions : confort, eco, horsgel, arret, status
	log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : test..' );
     
	//noax33KdpDsRGMJHNnvnhV-192.168.3.211-2cf432536348-4.1.2
        $ip = '192.168.3.211';
        $passcode = 'TBSYRGXOLI' ;
        $action = 'horsgel';
        $port = 12416;
     
     $mask = '01' . str_repeat('00', 11);   // bit 0 du premier octet
	$frame = hex2bin('00000003' . '11' . '00' . '0090' . '00' . $mask . '00');

        // Trames Gizwits LAN (Heatzy Pilote)
        $frames = [
            'confort'  => hex2bin('0000000309000093000000010100'),
            'eco'      => hex2bin('0000000309000093000000010101'),
            //'horsgel'  => hex2bin('0000000309000093000000010103'),
          	//'horsgel'  => hex2bin('000000030C0000900000000101000101'),
          	//'horsgel'  => hex2bin('00000003' . '09' . '00' . '0090' . '01' . '01' . '02'),
          	'horsgel'  => $frame ,
            'arret'    => hex2bin('0000000309000093000000010103'),
            'status'   => hex2bin('000000030400009002'), // Requête lecture d'état (0x0090)
        ];

        if (!isset($frames[$action])) {
            exit("Action invalide\n");
        }

        // Ouverture de la connexion TCP locale
        $socket = @fsockopen($ip, $port, $errno, $errstr, 3);
        if (!$socket) {
            exit("Erreur connexion ($errno): $errstr\n");
        }
     	else
          log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : Connexion etablie' );

        stream_set_timeout($socket, 2);
     
     	log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : stream_set_timeout..' );
     

        // 1. Authentification locale avec le passcode (commande 0x0008)
        $passLen = strlen($passcode);
        $pktLen = 5 + $passLen; // flag(1) + cmd(2) + lenPass(2) + pass
        $loginPacket = hex2bin('00000003') . chr($pktLen) . hex2bin('000008') . pack('n', $passLen) . $passcode;
		self::Affiche_trame( $loginPacket ) ;    
        log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : $loginPacket'.bin2hex($loginPacket) );
        
        fwrite($socket, $loginPacket);
        $loginAck = fread($socket, 64);

        // Vérification du succès du login (0x0009 avec octet de statut = 0x00)
          /*  Retour login : 00 00 00 03 04 00 00 09 [STATUS]
          • 00 00 00 03 : En-tête fixe du protocole (version).
          • 04 : Longueur des octets restants de la trame (4 octets).
          • 00 : Flag (toujours 00).
          • 00 09 : Code de commande (User login response).
          • [STATUS] : Code de retour de la connexion :
              • 00 : Authentification réussie (le client est connecté et peut envoyer des commandes 0x90 / 0x93 ou des pings 0x15).
              • 01 (ou toute valeur ≠ 00) : Échec du login (passcode invalide ou expiré).*/
        if (strlen($loginAck) != 9 || substr( $loginAck , 0 , 8 )  != hex2bin('0000000304000009') || ord($loginAck[8]) !== 0x00) {
            fclose($socket);
          	log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : Echec authentification passcode ('.$passcode.')'.bin2hex($loginAck) );
            //exit("Echec authentification passcode\n");          
        }
     	else
       		log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : Authentification OK - $loginAck:'.bin2hex($loginAck).' ($passcode='.$passcode.')' );


        usleep(100000); // Pause 100ms (100000)
     
     
     $retour = self::send( $socket, '000000030400009002') ;
     log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' :'.$retour );
     
        	fwrite($socket, hex2bin('000000030400009002') );
  			usleep(200000);
           $resp = fread($socket, 256);
           log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : STATUS ('.ord($resp[9]).') : '.strlen($resp).'-'.bin2hex($resp) );  
     self::Affiche_trame( $resp , true ) ; 
     $retour2 = substr( $resp , 9 , 96 ) ;
     self::Affiche_trame( $retour2 , true ) ; 
     
     $retour3 = substr_replace($retour2, hex2bin( '01' ), 0, 1);
     self::Affiche_trame( $retour3 , true ) ; 
     
     $retour3 = self::remplacerMode( $retour2 , 1 ) ;
     self::Affiche_trame( $retour3 , true ) ; 
     
     
     /*
     00 00 00 03 74              en-tête + longueur (116)
00 00 93                    cmd 0x0093
00 00 00 02                 sn
01                          P0_WRITE
00 00 00 00 00 00 00 00 00 00 00 01      flags (12 octets)
     */
     
     log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : ENVOI '.'00000003740000930000000201000000000000000000000001'.bin2hex($retour3) );  
     fwrite($socket, hex2bin('00000003740000930000000201000000000000000000000001').$retour3 );
     $ret = fread($socket, 512);
     
     log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : STATUS ORDRE ('.bin2hex($ret) );  
     
     fclose($socket);
     return ;
     
     
foreach (['00','01','02','03'] as $val) {
    //usleep(500000);
  $mask = '01' . str_repeat('00', 4);
    
  //self::Affiche_trame( '00000003'.'11'.'00'.'0090'.'01'.$mask.$val , true ) ;    
  //echo "write $val : " . send($s, '00000003'.'11'.'00'.'0090'.'01'.$mask.$val) . "\n";
  	log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' :'."write  ".'00000003'.'11'.'00'.'0093'.'01'.$mask.$val." : " . self::send($socket, '00000003'.'11'.'00'.'0090'.'01'.$mask.$val) );

  
  
  	/*	fwrite($socket, self::frame(0x0093, pack('N', $sn++) . "\x01" . '01') );  
  		$resp = fread($socket, 128);
  		usleep(100000);
  		log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : STATUS ('.ord($resp[9]).'):'.bin2hex($resp) );  */
  
  
  usleep(100000);
  
          // 2. Envoi de la commande ou demande de statut
     	//log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : fwrite($socket, $frames[$action])... ('.bin2hex($frames[$action]).')' );
        	fwrite($socket, hex2bin('000000030400009002') );
  			usleep(200000);
           $resp = fread($socket, 128);
           log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : STATUS ('.ord($resp[9]).'):'.bin2hex($resp) );  
           $modes = [0 => 'Confort', 1 => 'Eco', 2 => 'Hors-gel', 3 => 'Arret'];  
           log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' MODE = : '.$modes[ord($resp[9])] ?? "Inconnu ($modeByte)" );
  
} //for
     
     
     log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' SORTIE DE BOUCLE' );
     
     
     
     
     

        // 2. Envoi de la commande ou demande de statut
     	log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : fwrite($socket, $frames[$action])... ('.bin2hex($frames[$action]).')' );
        fwrite($socket, $frames[$action]);

         // Si demande de statut, lecture de la réponse (0x0091)
         if ($action === 'status') {
           $resp = fread($socket, 128);
           log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : $resp:'.$resp );
           if (strlen($resp) >= 14) {
             log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : strlen($resp) >= 14' );
             // L'octet d'état du mode se trouve généralement à la fin de la trame d'état

             self::Affiche_trame( $resp , false ) ;


           $modeByte = ord(substr($resp, -1));
           $modes = [0 => 'Confort', 1 => 'Eco', 2 => 'Hors-gel', 3 => 'Arret'];
           //log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : '.$modes[$modeByte] ?? "Inconnu ($modeByte)" );
           log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : '.$modes[ord($resp[9])] ?? "Inconnu ($modeByte)" );
           //echo $modes[$modeByte] ?? "Inconnu ($modeByte)";
         }
         else
           log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : strlen($resp) < 14' );
       }
      else{
           $resp = fread($socket, 128);
           log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : $resp:'.bin2hex($resp) );
        log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : $action='.$action );
      }

      fclose($socket);

   }
    
    
    
    
    
    
    
    
    /*     * *************************Attributs****************************** */
    //  public static $_widgetPossibility = array('custom' => true, 'custom::layout' => false);
    
    public static $_widgetPossibility = array('custom' => array(
      'visibility' => true,
      'displayName' => array('dashboard' => true, 'view' => true),
      'optionalParameters' => true,
    ));
    
    //public static $_encryptConfigKey = array('password', 'apiKey');
  
    /**
     * @var $_HeatzyMode Différent mode de fonctionnement du module heatzy
     *      /!\ Les clefs des valeurs du tableau correspond
     *      aux valeurs supportées par les devices
     */
//class heatzy extends eqLogic
    public static $_HeatzyMode  = array('Confort', 'Eco', 'HorsGel', 'Off','Confort-1','Confort-2');
    public static $_HeatzyMode2 = array('cft', 'eco', 'fro', 'off','cft1','cft2');

    /**
     * @brief La fonction deamon_info() sera appelée par le core lors de l’affichage du cadre suivant dans la page de configuration de votre plugin
     */
//class heatzy extends eqLogic
    public static function deamon_info() {
        $return = array();
        $return['log'] = 'heatzy';
        $return['state'] = 'nok';

        // 1. Vérification du démon Python
        $py_running = false;
        $pid_file = jeedom::getTmpFolder('heatzy') . '/deamon_cloud.pid';
        if (file_exists($pid_file)) {
            if (@posix_getsid(trim(file_get_contents($pid_file)))) {
                $py_running = true;
            } else {
                shell_exec(system::getCmdSudo() . 'rm -rf ' . $pid_file . ' 2>&1 > /dev/null');
            }
        }

        // 2. Vérification du démon Node.js
        $node_running = false;
        $pid_file_node = jeedom::getTmpFolder('heatzy') . '/deamon_node.pid';
        if (file_exists($pid_file_node)) {
            if (@posix_getsid(trim(file_get_contents($pid_file_node)))) {
                $node_running = true;
            } else {
                shell_exec(system::getCmdSudo() . 'rm -rf ' . $pid_file_node . ' 2>&1 > /dev/null');
            }
        }

        // Les deux démons doivent être actifs pour que l'état soit OK
        $return['py_running']   = $py_running;
        $return['node_running'] = $node_running;
        if (
                ($py_running   || !config::byKey('Activate_cloud','heatzy',true) )
             && ($node_running || !config::byKey('Activate_local','heatzy',true) )
            ) {
            $return['state'] = 'ok';
        }

        $return['launchable'] = 'ok';
        // Force le type de connexion (API/WS) si non valorisé
        if( config::byKey('email', 'heatzy' , '') == '') {
            $return['launchable'] = 'nok';
            $return['launchable_message'] = __('L\'email du compte Heatzy n\'est pas configuré', __FILE__);
        } elseif( config::byKey('password', 'heatzy' , '') == '') {
            $return['launchable'] = 'nok';
            $return['launchable_message'] = __('Le mot de passe du compte n\'est pas configuré', __FILE__);
        } elseif( config::byKey('UserToken', 'heatzy' , '') == '') {
            $return['launchable'] = 'nok';
            $return['launchable_message'] = __('Le token n\'a pas été récupéré (relancez une synchronisation)', __FILE__);
        } elseif( strtotime( config::byKey('ExpireToken', 'heatzy' , '') ) <= time() ) {
            $return['launchable'] = 'nok';
            $return['launchable_message'] = __('Le token est expiré (relancez une synchronisation)', __FILE__);
        } elseif( !is_numeric( config::byKey('socketport_cloud', 'heatzy' , '') ) || !is_numeric( config::byKey('socketport_node', 'heatzy' , '') ) ) {
            $return['launchable'] = 'nok';
            $return['launchable_message'] = __('Ports non numérique (le plugin va le remplacer)', __FILE__);
            if( !is_numeric( config::byKey('socketport_cloud', 'heatzy' , '') ) )
                config::save('socketport_cloud'  , self::getUnusedPort()  , 'heatzy');
            if( !is_numeric( config::byKey('socketport_node', 'heatzy' , '') ) )
                config::save('socketport_node'  , self::getUnusedPort()  , 'heatzy');
        } elseif( config::byKey('uid', 'heatzy' , '') == '' ) {
            $return['launchable'] = 'nok';
            $return['launchable_message'] = __('uid non valorisé (relancez une synchronisation)', __FILE__);
        }
      
        //log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : '.$return['state'].'-'.$return['launchable'] );
      
        if( $return['state'] == 'ok'){
            if( $return['launchable'] == 'nok' ){
                // Si le demon est déjà lancé alors que les parametres ne sont plus reunis (modif après lancement)
                log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : envoi stop au demon...');
                self::sendToDaemon( 'stop' , '' , array() ) ;
                //sleep(1);
            }
        }
        else{
            $plugin = plugin::byId('heatzy');
            $dep_info = $plugin->dependancy_info(true);
            if( $dep_info['state'] != 'ok' ){
                $return['launchable'] = 'nok';
                $return['launchable_message'] = __('dépendance KO. Relancez manuellement les dépendances)', __FILE__);
            }
        }
      
        return $return;
    }
    
    /**
     * @brief La fonction deamon_start() est comme son nom l’indique la méthode qui sera appelée par le core pour démarrer votre démon
     */
//class heatzy extends eqLogic
    public static function deamon_start() {
        log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : deamon_start...');
        self::deamon_stop();
        $deamon_info = self::deamon_info();
        if ($deamon_info['launchable'] != 'ok') {
            throw new Exception(__('Veuillez vérifier la configuration', __FILE__));
        }

        // --- 1. Lancement du démon Python ---
        if( config::byKey('Activate_cloud','heatzy',true) ){
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : start demon cloud...');
            $path = realpath(dirname(__FILE__) . '/../../resources/heatzyd');
            $cmd = system::getCmdPython3('heatzy') . " {$path}/heatzyd_cloud.py";
            $cmd .= ' --loglevel '    . log::convertLogLevel(log::getLogLevel('heatzy'));
            $cmd .= ' --socketport '  . config::byKey('socketport_cloud', 'heatzy', 55099);
            $cmd .= ' --callback '    . network::getNetworkAccess('internal', 'http:127.0.0.1:port:comp') . '/plugins/heatzy/core/php/jeeHeatzy.php';
            $cmd .= ' --apikey '      . jeedom::getApiKey('heatzy');
            $cmd .= ' --pid '         . jeedom::getTmpFolder('heatzy') . '/deamon_cloud.pid';
            $cmd .= ' --appid '       . HttpGizwits::$HeatzyAppId;
            $cmd .= ' --token '       . config::byKey('UserToken', 'heatzy', 'xxx-token-xxx');
            $cmd .= ' --uid '         . config::byKey('uid', 'heatzy', 'xxx-uid-xxx');

            log::add('heatzy', 'info', 'Lancement démon Python');
            exec($cmd . ' >> ' . log::getPathToLog('heatzy_daemon') . ' 2>&1 &');
        }
        else
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : Pas de démarrage cloud');

        // --- 2. Lancement du démon Node.js ---
        if( config::byKey('Activate_local','heatzy',true) ){
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : start demon local...');
            $path_node = realpath(dirname(__FILE__) . '/../../resources/nodejs_daemon');
            $pid_file_node = jeedom::getTmpFolder('heatzy') . '/deamon_node.pid';
            //$cmd_node = 'node ' . $path_node . '/demon_node.js';
            $cmd_node = 'TZ=' . escapeshellarg(config::byKey('timezone', 'core', 'Europe/Paris')) . ' node ' . $path_node . '/demon_node.js';
            $cmd_node .= ' --loglevel ' . log::convertLogLevel(log::getLogLevel('heatzy'));
            $cmd_node .= ' --socketport ' . config::byKey('socketport_node', 'heatzy', 55098);
            $cmd_node .= ' --callback ' . network::getNetworkAccess('internal', 'http:127.0.0.1:port:comp') . '/plugins/heatzy/core/php/jeeHeatzyNode.php';
            $cmd_node .= ' --apikey ' . jeedom::getApiKey('heatzy');
            $cmd_node .= ' --pid ' . $pid_file_node;

            log::add('heatzy', 'info', 'Lancement démon Node.js');
            exec($cmd_node . ' >> ' . log::getPathToLog('heatzy_node') . ' 2>&1 &');
        }

        // --- 3. Attente du démarrage effectif des DEUX démons ---
        $i = 0;
        while ($i < 20) {
            $deamon_info = self::deamon_info();
            if ($deamon_info['state'] == 'ok') {
                break;
            }
            sleep(1);
            $i++;
        }
        if ($i >= 20) {
            log::add('heatzy', 'error', __('Impossible de lancer les démons Heatzy (Python ou Node.js), vérifiez les logs', __FILE__), 'unableStartDeamon');
            return false;
        }

        message::removeAll('heatzy', 'unableStartDeamon');
        return true;
    }

    /**
     * @brief ette méthode sera utilisée pour stopper le démon: on récupère le pid du démon, qui a été écrit dans le “pid_file” et on envoi le kill système au process.
     */
//class heatzy extends eqLogic
    public static function deamon_stop() {
        // 1. Arrêt Python
        $pid_file = jeedom::getTmpFolder('heatzy') . '/deamon_cloud.pid';
        if (file_exists($pid_file)) {
            $pid = intval(trim(file_get_contents($pid_file)));
            system::kill($pid);
        }
        system::kill('heatzyd_cloud.py');

        // 2. Arrêt Node.js
        $pid_file_node = jeedom::getTmpFolder('heatzy') . '/deamon_node.pid';
        if (file_exists($pid_file_node)) {
            $pid = intval(trim(file_get_contents($pid_file_node)));
            system::kill($pid);
        }
        system::kill('nodejs_daemon/demon_node.js');

        sleep(1);
        log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : démons stoppés');
    }
    /**
     * @Elle reçoit donc en paramètre un tableau de valeur et se charge de l’envoyer au socket du démon qui pourra donc lire ce tableau dans la méthode read_socket().
     */
//class heatzy extends eqLogic
    public static function sendToDaemon( $action , $did , $params) {
        if($action != 'stop'){ // sinon risque de boucle avec info
            $deamon_info = self::deamon_info();
          if ($deamon_info['py_running'] != 'ok') {
              throw new Exception("Le démon cloud n'est pas démarré");
          }
          //else
          //  log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : Le démon est démarre');
        }
  
        $message['apikey'] = jeedom::getApiKey('heatzy');
        $message['utc_mess']   = strtotime(date('Y-m-d H:i:s') ) ;
        $message['date_mess']  = date('Y-m-d H:i:s') ;
      
        $payLoad = json_encode($params);
        //log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : $payLoad='.$payLoad);
        
        if( $action == 'login' ){
            $params['cmd'] = 'login_req' ;
        } else if( $action == 'read' ){
            $message['message']['cmd'] = 'c2s_read' ;
            $message['message']['data']['did'] = $did ;
            $message['message']['data']['names'] = array( 'derog_mode' , 'derog_time' ) ;
        } else if( $action == 'execute' ){
            if( isset($params['attrs']) ){
                //{ "cmd": "c2s_write", "data": { "did": "xxxxxxxxxx", "attrs": { "name1": "", "name2": <value2>, } } }
                $message['message']['cmd'] = 'c2s_write' ;
                $message['message']['data']['did'] = $did ;
                $message['message']['data']['attrs'] = $params['attrs'] ;
            }
            else if( isset($params['raw']) ){
                //{"cmd":"s2c_raw","data":{"did":"xxxxxxxxxx","raw":[0,0,0,3,109,0,0,145,4,6,36 ...
                $message['message']['cmd'] = 'c2s_raw' ;
                $message['message']['data']['did'] = $did ;
                $message['message']['data']['raw']   = $params['raw'] ;
            }
            else
                log::add('heatzy', 'error', __METHOD__.'(ln '.__LINE__.')'.' : Type de message non connu - $params='.var_export( $params , true ));
              //= '{ "cmd": "c2s_write", "data": { "did": "'.$did.'", "attrs": '.$payLoad.' } }' ;
        } else if( $action == 'stop' ){
            $message['message']['cmd'] = 'stop' ;
            $message['message']['data']['did'] = $did ;
            $message['message']['data']['attrs'] = $params['attrs'] ;
        } else if( $action == 'log_level' ){
            $message['message']['cmd'] = 'log_level' ;
            $message['message']['log_level'] = log::convertLogLevel(log::getLogLevel('heatzy')) ;
            //$message['message']['data']['did'] = $did ;
            //$message['message']['data']['attrs'] = $params['attrs'] ;
        } else{
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : $action non trouvé ('.$action.')');
            return ;
        }
      
        log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : $mess ('.json_encode($message).')');
            
        if( isset($message['message']['cmd']) ){
            $payLoad = json_encode($message) ;
            $socket = socket_create(AF_INET, SOCK_STREAM, 0);
            socket_connect($socket, '127.0.0.1', config::byKey('socketport_cloud', 'heatzy', '55099'));
            socket_write($socket, $payLoad, strlen($payLoad));
            socket_close($socket);
        }
        else{
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : cmd null');
        }
    }
    
    
    public static function sendToNodeDaemon($_cmd, $_ip, $_product_key, $_consignes, $_sync = false, $_timeout = 10) {
        $deamon_info = self::deamon_info();
        if ($deamon_info['node_running'] != 'ok') {
            throw new Exception("Le démon node n'est pas démarré");
        }
        
        log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : $_consignes='.var_export( $_consignes , true ));
        
        $_params['apikey']      = jeedom::getApiKey('heatzy');
        $_params['sync']        = (bool) $_sync;
        
        $_params['cmd']         = (string) $_cmd ;
        $_params['ip']          = (string) $_ip;
        $_params['product_key'] = (string) $_product_key;
        $_params['command']     = $_consignes;
        
        log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : $_params='.var_export( $_params , true ));
                
        $payLoad = json_encode($_params);

        $socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
        socket_set_option($socket, SOL_SOCKET, SO_RCVTIMEO, array('sec' => $_timeout, 'usec' => 0));

        try {
            if (!@socket_connect($socket, '127.0.0.1', config::byKey('socketport_node', 'heatzy', 55098))) {
                throw new Exception("Connexion au démon impossible : " . socket_strerror(socket_last_error($socket)));
            }
            if (socket_write($socket, $payLoad, strlen($payLoad)) === false) {
                throw new Exception("Envoi au démon impossible : " . socket_strerror(socket_last_error($socket)));
            }
            // Ferme uniquement le sens écriture : Node reçoit 'end', PHP peut encore lire
            socket_shutdown($socket, 1);

            $response = '';
            while (true) {
                $chunk = @socket_read($socket, 4096);
                if ($chunk === false) {
                    throw new Exception("Pas de réponse du démon : " . socket_strerror(socket_last_error($socket)));
                }
                if ($chunk === '') break; // Node a fermé : réponse complète
                $response .= $chunk;
            }
        } finally {
            socket_close($socket);
        }

        log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' $response :'.$response );
        
        $result = json_decode($response, true);
        if (!is_array($result) || $result['state'] !== 'ok') {
            //throw new Exception("Erreur démon : " . ($result['result'] ?? 'réponse invalide'));
            return false ;
        }
        else{
            if( $_sync )
                return $result['result'] ?? false;
            else
                return true;
        }
    }
  
  
     
    /**
     * @brief Fonction qui permet de fournir un port non utilisé pour le demon
     */  
    public static function getUnusedPort(): ?int 
    {
        $ports = range(55000, 55150);
        shuffle($ports);

        foreach ($ports as $port) {
            $connection = @fsockopen('localhost', $port);
            
            if (!is_resource($connection)) {
                return $port;
            }
            
            fclose($connection);
        }

        return null; // Retourne null si aucun port n'est libre
    }
  
      /**
     * @brief Fonction qui permet de fournir la liste des ports utilisés
     */  
    public static function getUsedPort(){
        $port = 000;
        $max_port = 55150;
        $result = '' ;
        while($port <= $max_port){
            $connection = @fsockopen('localhost', $port);
            if (is_resource($connection))
                $result .= ( $result == '' ? '' : ' | ').$port ;
            $port++;
        }
        return $result ;
    }
     
    /**
     * @brief Fonction qui permet de tirer un nouveau token utilisateur
     */
//class heatzy extends eqLogic
    public static function Login() {

        $email = config::byKey('email', 'heatzy', '');
        $password = config::byKey('password', 'heatzy', '');
        
        /// Login
        $aResult = HttpGizwits::Login($email, $password );
        if ($aResult === false) {
            log::add('heatzy', 'warning', __METHOD__.'(ln '.__LINE__.')'.' : impossible de se connecter a: '.HttpGizwits::$UrlGizwits);
            return false;
        }
        //log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' $aResult :'.var_export($aResult, true));
         
        $TokenExpire = date('Y-m-d H:i:s', $aResult['expire_at']);
        $UserToken = $aResult['token'];
        $uid = $aResult['uid'];
        
        if( config::byKey('UserToken', 'heatzy', '') != $UserToken || config::byKey('ExpireToken', 'heatzy', '') != $TokenExpire || config::byKey('uid', 'heatzy', '') != $uid){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Génération du token heatzy : '.config::byKey('ExpireToken', 'heatzy', '').' -> '.$TokenExpire );
            
            message::add("Heatzy", 'Génération du token heatzy : '.config::byKey('ExpireToken', 'heatzy', '').' -> '.$TokenExpire);
            
            // Sauvagrde les nouvelles valeurs
            config::save('UserToken'  , $UserToken  , 'heatzy'); /// => Sauvegarde du token utilisateur
            config::save('uid'        , $uid        , 'heatzy'); /// => uid
            config::save('ExpireToken', $TokenExpire, 'heatzy'); /// => Sauvegarde de l'expiration du token
            
            //self::sendToDaemon( 'stop' , '' , array() ) ; // Force le demon a s'eteindre pour un redémarrage avec le nouveau token
            self::deamon_start() ; // Force le demon a redémarrer avec le nouveau token
        }
        
        return true ;
    }
    
    /**
     * @brief Fonction permettant de récupérer les infos en local ou cloud
     */
//class heatzy extends eqLogic
    public function getConsignes() {
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')');
        $LocalFirst   = $this->getConfiguration('LocalFirst', true) ;
        $Active_cloud = $this->getConfiguration('Active_cloud', false) ;
        $deamon_info = self::deamon_info(); //$deamon_info['state'] == 'ok'
        $done = false ;
        
        if( $LocalFirst == true && $deamon_info['node_running'] ){
            /*$Consignes['cmd'] = 'getconsigne' ;
            $Consignes['product_key'] = $this->getConfiguration('product_key', true) ;
            $Consignes['ip'] = $this->getConfiguration('ip', true) ;*/
            $done = self::sendToNodeDaemon('getconsigne', $this->getConfiguration('ip', true), $this->getConfiguration('product_key', true), '', true ) ;
        }
        
        if( $done === false && $deamon_info['py_running'] && $Active_cloud ){
            // Il faut passer le demon en synchrone
            //$done = self::sendToDaemon( 'execute' , $this->getLogicalId() , $Consignes ) ;
        }
        
        if( $done === false ){
            $done = HttpGizwits::GetConsigne( $this->getLogicalId());
        }
        
        if( $done === false && $deamon_info['node_running'] ){
            /*$Consignes['cmd'] = 'getconsigne' ;
            $Consignes['product_key'] = $this->getConfiguration('product_key', true) ;
            $Consignes['ip'] = $this->getConfiguration('ip', true) ;*/
            $done = self::sendToNodeDaemon('getconsigne', $this->getConfiguration('ip', true), $this->getConfiguration('product_key', true), '', true ) ;
        }
        
        // Si aucun mode n'a réussi
        if( $done === false ){
            log::add('heatzy', 'error',  __METHOD__.'(ln '.__LINE__.')'.' : Impossible de récupérer les infos');
            $this->checkAndUpdateCmd('IsOnLine', false );
        }
        else
            $this->checkAndUpdateCmd('IsOnLine', true );
        
        //log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.' : '.var_export( $done ,true) );
        
        return $done ;
    }
    
    /**
     * @brief Fonction permettant de donner une consigne en local ou cloud
     */
//class heatzy extends eqLogic
    public function SetConsignes( $Consignes ) {
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')');
        $LocalFirst   = $this->getConfiguration('LocalFirst', true) ;
        $Active_cloud = $this->getConfiguration('Active_cloud', false) ;
        $deamon_info = self::deamon_info(); //$deamon_info['state'] == 'ok'
        $done = false ;
                
        if( $LocalFirst == true && $deamon_info['node_running'] ){
            /*$Consignes['command'] = $Consignes['attrs'] ;
            $Consignes['cmd'] = 'setconsigne' ;
            $Consignes['product_key'] = $this->getConfiguration('product_key', true) ;
            $Consignes['ip'] = $this->getConfiguration('ip', true) ;*/
            $done = self::sendToNodeDaemon('setconsigne', $this->getConfiguration('ip', true), $this->getConfiguration('product_key', true), $Consignes['attrs'], false ) ;
            $this->updateHeatzyDid();
        }

        if( $done === false && $deamon_info['py_running'] && $Active_cloud ){
            self::sendToDaemon( 'execute' , $this->getLogicalId() , $Consignes ) ; 
            $done = true ; // si appel OK
        }

        if( $done === false && $Active_cloud ){
            $Result = HttpGizwits::SetConsigne( $this->getLogicalId(), $Consignes);
            
            if( $Result != false && !isset($Result['error_message']) ){
                $done = true ; // si appel OK
                sleep(2); // tempo de 1sec pour laisser le temps a l'API de le prendre en compte et le restituer
                $this->updateHeatzyDid();
            }
        }
        
        if( $done === false && $deamon_info['node_running'] ){
            /*$Consignes['command'] = $Consignes['attrs'] ;
            $Consignes['cmd'] = 'setconsigne' ;
            $Consignes['product_key'] = $this->getConfiguration('product_key', true) ;
            $Consignes['ip'] = $this->getConfiguration('ip', true) ;*/
            $done = self::sendToNodeDaemon('setconsigne', $this->getConfiguration('ip', true), $this->getConfiguration('product_key', true), $Consignes['attrs'], false ) ;
        }
        
        $this->checkAndUpdateCmd('IsOnLine', $done );
        
        // Si aucun mode n'a réussi
        if( $done === false ){
            log::add('heatzy', 'error',  __METHOD__.'(ln '.__LINE__.')'.' : Impossible d\'executer l\'action');
            $this->setStatus('timeout','1');
            $this->checkAndUpdateCmd('IsOnLine', false );
        }
        else
            $this->checkAndUpdateCmd('IsOnLine', true );
        
    }
  
    /**
     * @brief Fonction de mise à jour du device did
     */
//class heatzy extends eqLogic
    public function updateHeatzyDid( $aDevice = array() , $force = false ) {

        if( !cache::exist('Heatzy_CptError') ){
            cache::set( 'Heatzy_CptError' , 0) ;
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': INIT cache' );
        }
        //log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.' : cache='.cache::byKey('Heatzy_CptError')->getValue() );

        if( empty($aDevice) ) {
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': empty($aDevice)' );
            /// Lecture de l'etat
            $aDevice = $this->getConsignes();
            if($aDevice === false) {
                log::add('heatzy', 'warning',  __METHOD__.'(ln '.__LINE__.')'.' : impossible de se connecter à:'.HttpGizwits::$UrlGizwits);
                $this->setStatus('timeout','1');
                $this->save();
                cache::set('Heatzy_CptError', cache::byKey('Heatzy_CptError')->getValue() + 1 );
                return false;
            }
            else if(isset($aDevice['error_message']) && isset($aDevice['error_code'])) {
                log::add('heatzy', 'error',  __METHOD__.'(ln '.__LINE__.')'.' : '.$this->getLogicalId().' - '.$aDevice['error_code'].' - '.$aDevice['error_message'].' - '.$aDevice['detail_message']);
                cache::set('Heatzy_CptError', cache::byKey('Heatzy_CptError')->getValue() + 1 );
                return false;
            }

              // Si pas d'erreur, on réinitialise le garde fou
              cache::set('Heatzy_CptError', 0 );
        } // if empty
      
        /// Mise à jour de la derniere communication
        if(isset($aDevice['updated_at']) && $aDevice['updated_at'] != 0 ) {
            //$this->setStatus('timeout','0');
            $this->setConfiguration('lastCommunication', date('Y-m-d H:i:s', $aDevice['updated_at']));
        }
        
        //log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.' : '.'-'.var_export( $aDevice ,true) );

        if( $aDevice['attr']['mode'] == 'cft' ) {        /// Confort
            $KeyMode = 'Confort';
        }
        else if( $aDevice['attr']['mode'] == 'cft1' ) {  /// Confort-1
            $KeyMode = 'Confort-1';
        }
        else if( $aDevice['attr']['mode'] == 'cft2' ) {  /// Confort-2
            $KeyMode = 'Confort-2';
        }
        else if( $aDevice['attr']['mode'] == 'eco' ) {   /// Eco
            $KeyMode = 'Eco';
        }
        else if( $aDevice['attr']['mode'] == 'fro' ) {   /// HorsGel
            $KeyMode = 'HorsGel';
        }
        else if( $aDevice['attr']['mode'] == 'stop' ) {  /// Off
            $KeyMode = 'Off';
        }
        else if( in_array( $aDevice['attr']['mode'] , array('u505cu6b62', 'u8212u9002', 'u7ecfu6d4e', 'u89e3u51bb') ) ) {
            /// Premiere version du module pilote (TEST)          
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Premiere version du module pilote (V1) '.$aDevice['attr']['mode'] );
          
            if( $aDevice['attr']['mode'] == 'u8212u9002') {  /// Confort
                $KeyMode = 'Confort';
            }
            else if( $aDevice['attr']['mode'] == 'u7ecfu6d4e') { /// Eco
                $KeyMode = 'Eco';
            }
            else if( $aDevice['attr']['mode'] == 'u89e3u51bb') { /// HorsGel
                $KeyMode = 'HorsGel';
            }
            else if( $aDevice['attr']['mode'] == 'u505cu6b62') { /// Off
                $KeyMode = 'Off';
            }
        }
        else {       /// Premiere version du module pilote
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Premiere version du module pilote (V2) '.$aDevice['attr']['mode'] );
            //# Heatzy Gen 1 commands
            //ARR_GET_HEATZY=( "1;u505cu6b62" "2;u8212u9002" "3;u7ecfu6d4e" "4;u89e3u51bb" )
            //ARR_SET_HEATZY=( "1;[1,1,3]" "2;[1,1,0]" "3;[1,1,1]" "4;[1,1,2]" )
            //# Heatzy Gen 2 commands
            //ARR_GET_PILOTE2=( "1;stop" "2;cft" "3;eco" "4;fro" )
            $mode1 = $mode2 = 0;
            $mode1=ord(substr($aDevice['attr']['mode'], 1,1));
            $mode2=ord(substr($aDevice['attr']['mode'], 2,1));
            
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': $aDevice[attr][mode]='.$aDevice['attr']['mode'] );
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': substr-ord='.substr($aDevice['attr']['mode'], 1,1).'->'.ord(substr($aDevice['attr']['mode'], 1,1)) );
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': substr-ord='.substr($aDevice['attr']['mode'], 2,1).'->'.ord(substr($aDevice['attr']['mode'], 2,1)) );

            if($mode1 == 136 && $mode2 == 146) {  /// Confort
                $KeyMode = 'Confort';
            }
            else if($mode1 == 187 && $mode2 == 143) { /// Eco
                $KeyMode = 'Eco';
            }
            else if($mode1 == 167 && $mode2 == 163) { /// HorsGel
                $KeyMode = 'HorsGel';
            }
            else if($mode1 == 129 && $mode2 == 156) { /// Off
                $KeyMode = 'Off';
            }/*
            else {
                log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': '.$this->getLogicalId().' non connecte');
                  $this->checkAndUpdateCmd('IsOnLine', 0 ); 
                  $this->save(); /// Enregistre les info  
                  $this->setStatus('timeout','1');
                return false;
            }*/
        }
      
        // Recherche la valeur de la clef du mode courant
        //log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.'): Mode '.$KeyMode);
        $aKeyVal = array_keys(self::$_HeatzyMode, $KeyMode);
        $this->checkAndUpdateCmd('EtatConsigne', $aKeyVal[0]);
        $this->checkAndUpdateCmd('mode', $KeyMode);

        /*
        // Mode courant (peut être différent du mode consigne (pour gérer la t° par exemple)
        if( isset ($aDevice['attr']['cur_mode']) )
            if( is_numeric( $aDevice['attr']['cur_mode'] ) )
                $this->checkAndUpdateCmd('CurMode', $aDevice['attr']['cur_mode']);
            else
                if( in_array( $aDevice['attr']['cur_mode'] , self::$_HeatzyMode2 ) )
                    $this->checkAndUpdateCmd('CurMode', array_keys(self::$_HeatzyMode2, $aDevice['attr']['cur_mode'] )[0] );
                else
                    log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Mode non trouvé dans $_HeatzyMode2 ('.$aDevice['attr']['cur_mode'].')' );
                */
                
      
        // Consigne de température du mode éco (eco_temp ou eco_tempH+eco_tempL selon type de module)
        // L : La température est exprimée en dixièmes de degrés
        // H : La température est exprimée en dizaines de degrés
        if( isset ($aDevice['attr']['eco_temp']) )
            $this->checkAndUpdateCmd('eco_temp', floatval( $aDevice['attr']['eco_temp'] / 10 ) );
        if( isset ($aDevice['attr']['eco_tempH']) && isset ($aDevice['attr']['eco_tempL']) )
            $this->checkAndUpdateCmd('eco_temp', floatval( bindec(str_pad(decbin($aDevice['attr']['eco_tempH']),  8, "0", STR_PAD_LEFT).str_pad(decbin($aDevice['attr']['eco_tempL']),  8, "0", STR_PAD_LEFT))) / 10 );

        // Consigne de température du mode confort (cft_temp ou cft_tempH+cft_tempL selon type de module)
        // L : La température est exprimée en dixièmes de degrés
        // H : La température est exprimée en dizaines de degrés
        if( isset ($aDevice['attr']['cft_temp']) )
            $this->checkAndUpdateCmd('cft_temp', floatval( $aDevice['attr']['cft_temp'] / 10 ) );
        if( isset ($aDevice['attr']['cft_tempH']) && isset ($aDevice['attr']['cft_tempL']) )
            $this->checkAndUpdateCmd('cft_temp', floatval( bindec(str_pad(decbin($aDevice['attr']['cft_tempH']),  8, "0", STR_PAD_LEFT).str_pad(decbin($aDevice['attr']['cft_tempL']),  8, "0", STR_PAD_LEFT))) / 10 );

        // cur_temp : Température de la pièce, lue par le capteur. La température est exprimée en dixièmes de degrés. (cur_temp ou cur_tempH+cur_tempL selon type de module)
        // L : La température est exprimée en dixièmes de degrés
        // H : La température est exprimée en dizaines de degrés
        if( isset ($aDevice['attr']['cur_temp']) )
            $this->checkAndUpdateCmd('cur_temp', floatval( $aDevice['attr']['cur_temp'] / 10 ) );
        if( isset ($aDevice['attr']['cur_tempH']) && isset ($aDevice['attr']['cur_tempL']) )
            $this->checkAndUpdateCmd('cur_temp', floatval( bindec(str_pad(decbin($aDevice['attr']['cur_tempH']),  8, "0", STR_PAD_LEFT).str_pad(decbin($aDevice['attr']['cur_tempL']),  8, "0", STR_PAD_LEFT))) / 10 );

        // t1_temp : t° de la sonde. 
        if( isset ($aDevice['attr']['t1_temp']) )
            $this->checkAndUpdateCmd('t1_temp', $aDevice['attr']['t1_temp'] );

        // t2_temp : t° de sortie. 
        if( isset ($aDevice['attr']['t2_temp']) )
            $this->checkAndUpdateCmd('t2_temp', $aDevice['attr']['t2_temp'] );
        
        // Taux d’humidité de l’air dans la pièce (%). 
        if( isset ($aDevice['attr']['cur_humi']) )
            $this->checkAndUpdateCmd('cur_humi', $aDevice['attr']['cur_humi'] );

        // Allumage du radiateur
        if( isset ($aDevice['attr']['on_off']) )
            $this->checkAndUpdateCmd('plugzy', $aDevice['attr']['on_off'] );

        // Activation du mode programmation
        if( isset ($aDevice['attr']['timer_switch']) )
            $this->checkAndUpdateCmd('etatprog', $aDevice['attr']['timer_switch'] );

        // Activation du verrouillage (lock_switch)
        if( isset ($aDevice['attr']['lock_switch']) )
            $this->checkAndUpdateCmd('etatlock', $aDevice['attr']['lock_switch'] );

        // Activation du verrouillage (LOCK_C)
        if( isset ($aDevice['attr']['LOCK_C']) )//Lock_C_State
            $this->checkAndUpdateCmd('Lock_C_State', $aDevice['attr']['LOCK_C'] );
            
        // Activation de la détection de fenêtre ouverte 
        if( isset ($aDevice['attr']['window_switch']) )
            $this->checkAndUpdateCmd('WindowSwitch', $aDevice['attr']['window_switch'] );
        
        // Mode dérogation
            // 0 : pas de dérogation
            // 1 : mode vacances
            // 2 : mode boost
            // 3 : détection de presence
        if( isset ($aDevice['attr']['derog_mode']) ){
            $this->checkAndUpdateCmd('derog_mode', $aDevice['attr']['derog_mode'] );
          
            // Temps de dérogation
            //  vacances en jours (j)
            //  boost en minutes (min)
            $derog_time = isset ($aDevice['attr']['derog_time']) ? $aDevice['attr']['derog_time'] : 0 ;
            $this->checkAndUpdateCmd('derog_time_vacances', $aDevice['attr']['derog_mode'] == '1' ? $derog_time : 0 );
            $this->checkAndUpdateCmd('derog_time_boost'   , $aDevice['attr']['derog_mode'] == '2' ? $derog_time : 0 );
        }

        // Détéction de présence 
        // A retravailler pour intégrer la consigne (pour éviter les faux positifs)
        if( $aDevice['attr']['derog_mode'] == 3 && array_keys(self::$_HeatzyMode, $KeyMode)[0] == 0){
            $this->checkAndUpdateCmd('detect_presence', 1 );
        }
        else{
            $this->checkAndUpdateCmd('detect_presence', 0 );
        }
        
        // Puissance consommée (en W) 
        // L : La puissance est exprimée en dixièmes
        // H : La puissance est exprimée en dizaines
        if( isset ($aDevice['attr']['cur_power']) )
            $this->checkAndUpdateCmd('cur_power', $aDevice['attr']['cur_power'] );
        if( isset ($aDevice['attr']['cur_powerH']) && isset ($aDevice['attr']['cur_powerL']) )
            $this->checkAndUpdateCmd('cur_power', floatval( bindec(str_pad(decbin($aDevice['attr']['cur_powerH']),  8, "0", STR_PAD_LEFT).str_pad(decbin($aDevice['attr']['cur_powerL']),  8, "0", STR_PAD_LEFT))) / 10 );
        
        // Intensité consommée (en A)  
        if( isset ($aDevice['attr']['cur_current']) )
            $this->checkAndUpdateCmd('cur_current', $aDevice['attr']['cur_current'] );
        
        // Tension du réseau (en V) 
        if( isset ($aDevice['attr']['cur_voltage']) )
            $this->checkAndUpdateCmd('cur_voltage', $aDevice['attr']['cur_voltage'] );

        // Puissance du signal 
        if( isset ($aDevice['attr']['signal_power']) )
            $this->checkAndUpdateCmd('signal_power', $aDevice['attr']['signal_power'] );

        // energy_saving 
        if( isset ($aDevice['attr']['energy_saving']) )
            $this->checkAndUpdateCmd('energy_saving', $aDevice['attr']['energy_saving'] );
        
        // kill_switch 
        if( isset ($aDevice['attr']['kill_switch']) )
            $this->checkAndUpdateCmd('kill_switch', $aDevice['attr']['kill_switch'] );
        
        $this->CalculExterne( $aDevice ) ;
        
        $this->save(); /// Enregistre les info
      
        $this->toHtml('mobile');
        $this->toHtml('dashboard');
        $this->refreshWidget();
      
        return true;
    }


      /**
     * @brief Fonction qui permet de gerer les parametres et calcul externe a heatzy
     * 
     * @param tableau retour API
     */
//class heatzy extends eqLogic
    public function CalculExterne($aDevice) {
                
        // Prise en compte d'un capteur d'humidité externe
        $CapteurExtHumi = $this->getConfiguration('CapteurExtHumi', '');
        $humi = -99 ;
        if( $CapteurExtHumi != '' ){ // Si capteur externe est bien parametré
            preg_match_all("/#([0-9]*)#/", $CapteurExtHumi, $matches);
            if (count($matches[1]) == 1) { // Si numéro de commande numérique
                $res = cmd::byId( $matches[1][0] )->execCmd() ;
                if( is_numeric($res) ){
                    $humi = $res ;
                    if (!is_object($this->getCmd(null, 'cur_humi')) )
                        $this->CreateCmd( 'cur_humi' ) ;
                    $this->checkAndUpdateCmd('cur_humi', $humi );
                }
            }
        }
        if( !isset($aDevice['attr']['cur_humi']) && $humi == -99 )
            $this->checkAndUpdateCmd('cur_humi', $humi ); // Sert a valoriser une commande qui serait présente mais obselete (pour montrer un probleme
        
        // Prise en compte d'un capteur de température externe
        $CapteurExtTemp = $this->getConfiguration('CapteurExtTemp', '');
        $Temp = -99 ;
        if( $CapteurExtTemp != '' ){ // Si capteur externe est bien parametré
            preg_match_all("/#([0-9]*)#/", $CapteurExtTemp, $matches);
            if (count($matches[1]) == 1) { // Si numéro de commande numérique
                $res = cmd::byId( $matches[1][0] )->execCmd() ;
                if( is_numeric($Temp) ){
                    $Temp = $res ;
                    if (!is_object($this->getCmd(null, 'cur_temp')) )
                        $this->CreateCmd( 'cur_temp' ) ;
                    $this->checkAndUpdateCmd('cur_temp', $Temp );
                }
            }
        }
        if( !isset($aDevice['attr']['cur_temp']) && !isset($aDevice['attr']['cur_tempH']) && $Temp == -99 )
            $this->checkAndUpdateCmd('cur_temp', $Temp ); // Sert a valoriser une commande qui serait présente mais obselete (pour montrer un probleme
      
        
        // Calcul de la tendance de température
          // Detecte si une fenetre est ouverte (basé sur la tendance (chute de température)
        $TendanceDegre = $this->getConfiguration('TendanceDegre', '2');
        $TendanceDuree = $this->getConfiguration('TendanceDuree', '5');
        $cur_temp = $this->getCmd(null, 'cur_temp');

          
        if ( is_object($cur_temp) && is_numeric($TendanceDegre) && is_numeric($TendanceDuree) ){
            $Temp = $cur_temp->execCmd() ;
            if( $Temp > -50 && $Temp < 100 ){
                $CurTemp = $this->getCmd(null, 'cur_temp'); 
                if (!is_object($this->getCmd(null, 'WindowOpened')))
                    $this->CreateCmd( 'WindowOpened' ) ;
                if (!is_object($this->getCmd(null, 'Tendance')))
                        $this->CreateCmd( 'Tendance' ) ;
                $startTendance = date('Y-m-d H:i:s', strtotime(date('Y-m-d H:i:s') .' - '.$TendanceDuree.' min'));
                $tendance = Round( $cur_temp->getTendance( $startTendance , date('Y-m-d H:i:s') ) , 4 ) ;
                $this->checkAndUpdateCmd('Tendance', $tendance );
                //log::add('heatzy', 'debug',  $this->getLogicalId().' : WindowOpened : tendance='.$tendance );
                if( $tendance <= -($TendanceDegre / $TendanceDuree ) ) {
                    $this->checkAndUpdateCmd('WindowOpened', true );
                }
                else{
                    $WindowOpened = $this->getCmd(null, 'WindowOpened');
                    $ValueDate = strtotime( $WindowOpened->getValueDate() ) ;
                    $now = strtotime(date('Y-m-d H:i:s') ) ;
                    //log::add('heatzy', 'debug',  $this->getLogicalId().' : WindowOpened : tendance='.$tendance.' - '.$ValueDate.' - '.$now );
                    if( $tendance >= ($TendanceDegre / $TendanceDuree ) || ($now - $ValueDate) >= 1800 ){  // tendance inverse ou 30min
                        $this->checkAndUpdateCmd('WindowOpened', false );    
                    }
                }
            }
        }
    }

    /**
     * @brief Fonction qui permet de créer les équipements
     * 
     * @param tableau infos
     */
//class heatzy extends eqLogic
    public static function Create_eqLogic( $aDevice , $origine ) {
        
        if( !isset($aDevice['did']) ){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': did non trouvé' );
            return false ;
        }
        
        $eqLogic = eqLogic::byLogicalId( $aDevice['did'] , 'heatzy', false);
        if (! is_object($eqLogic)) {   /// Creation des dids inexistants
            $eqLogic = new heatzy();
            $eqLogic->setIsVisible(1);
            $eqLogic->setCategory('heating', 1);
            $eqLogic->setDisplay('width', '240px');
            $eqLogic->setDisplay('height', '300px');
            
            $eqLogic->setConfiguration('TypeTemplate', '0');
            
            $return['new']++ ;
        }
        else
            $return['update']++ ;
        
        $eqLogic->setEqType_name('heatzy');
        $eqLogic->setLogicalId($aDevice['did']);

        if($aDevice['is_disabled'] === 'false')
            $eqLogic->setIsEnable(0);
        else
            $eqLogic->setIsEnable(1);
        
        if (empty($aDevice['dev_alias'])){
            if( $eqLogic->getName() == null && isset($aDevice['local_alias']) )
                $eqLogic->setName(strtoupper($aDevice['local_alias']));
            else
                $eqLogic->setName(strtoupper($aDevice['mac']));
        }
        else
            $eqLogic->setName($aDevice['dev_alias']);
        
        if(isset($aDevice['mac']))
            $eqLogic->setConfiguration('mac',implode(':',str_split($aDevice['mac'], 2)));
        
        if(isset($aDevice['ip']))
            $eqLogic->setConfiguration('ip',$aDevice['ip']);
        
        if(isset($aDevice['date_ip']))
            $eqLogic->setConfiguration('date_ip',$aDevice['date_ip']);
        
        if(isset($aDevice['passcode']))
            $eqLogic->setConfiguration('passcode',$aDevice['passcode']);
        
        if(isset($aDevice['product_name']))
            $eqLogic->setConfiguration('product_name',$aDevice['product_name']);
        else{
            $tab_Devices = Synchro::LireJSON( '_Devices' ) ;
            if( $tab_Devices !== false)
                if( isset( $tab_Devices[ $aDevice['product_key'] ] ) )
                    $eqLogic->setConfiguration('product_name', $tab_Devices[ $aDevice['product_key'] ]['product_name'] );
        }

        if(isset($aDevice['product_key']))
            $eqLogic->setConfiguration('product_key',$aDevice['product_key']);

        if(isset($aDevice['wifi_soft_version']))
            $eqLogic->setConfiguration('wifi_soft_version',$aDevice['wifi_soft_version']);
        
        if(isset($aDevice['wifi_hard_version']))
            $eqLogic->setConfiguration('wifi_hard_version',$aDevice['wifi_hard_version']);
        
        if(isset($aDevice['mcu_soft_version']))
            $eqLogic->setConfiguration('mcu_soft_version',$aDevice['mcu_soft_version']);
        
        if(isset($aDevice['mcu_hard_version']))
            $eqLogic->setConfiguration('mcu_hard_version',$aDevice['mcu_hard_version']);
        
        if(isset($aDevice['GAgent_version']))
            $eqLogic->setConfiguration('GAgent_version',$aDevice['GAgent_version']);
        
        //if(isset($aDevice['gw_did']))
        //    $eqLogic->setConfiguration('gw_did',$aDevice['gw_did']);
        
        //if(isset($aDevice['type']))
        //    $eqLogic->setConfiguration('type',$aDevice['type']);
    
        /// Si connecté ou pas
        if( $aDevice['is_online'] == 'true')
            $eqLogic->checkAndUpdateCmd('IsOnLine', 1 );
        else
            $eqLogic->checkAndUpdateCmd('IsOnLine', 0 );
        
        /// Si connecté ou pas (local / lan)
        if( $aDevice['is_online_local'] == 'true')
            $eqLogic->checkAndUpdateCmd('IsOnLine_Local', 1 );
        else
            $eqLogic->checkAndUpdateCmd('IsOnLine_Local', 0 );
        
        if( in_array( $origine , array('cloud','local') ) )
            $eqLogic->setConfiguration('Active_'.$origine , true );
      
        $eqLogic->save();
      
          // A mettre après le save (car le save met le statut à 0)
        if( $aDevice['is_online'] == 'true' ){
            $eqLogic->setStatus('timeout','0');
        }
        else{
            $eqLogic->setStatus('timeout','1');
        }
        
        $eqLogic->InitCmds()  ;
        
        $return['eqLogic'] = $eqLogic ;
        
        return $return ;
    }


    /**
     * @brief Fonction qui permet de créer les commandes en fonction du retour de l'API
     * 
     * @param tableau retour API
     */
//class heatzy extends eqLogic
    public function InitCmds() {  

        $tab_Devices = Synchro::LireJSON( '_Devices' ) ;
        if( $tab_Devices === false){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.') Lecture json KO' ) ;
            return false ;
        }

        $product_key  = $this->getConfiguration('product_key', '') ;

        // Si le product_key n'est pas danqs le JSON, on cherche par nom (a defaut, on considère le product_key xxxxx par défaut)
        if( $tab_Devices[$product_key]['cmds'] === null){
            $product_name = $this->getConfiguration('product_name' , '') ;
            $product_key = 'xxxxxx' ;
            foreach ($tab_Devices as $key => $cmd) {
                if( $cmd['product_name']  == $product_name ){
                    $product_key = $key ;
                    break ;
                }
            }
        }

        //log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.') $product_key='.$product_key ) ;
        foreach ($tab_Devices[$product_key]['cmds'] as $cmd) {
            //log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.') Cmds='.$cmd ) ;
            $this->CreateCmd( $cmd ) ;
        }

    }
  
    /**
     * @brief Fonction qui permet de créer les commandes en fonction du retour de l'API
     * 
     * @param tableau retour API
     */
//class heatzy extends eqLogic
    public function CreateCmd( $commande = '' , $MajOrder = false , $MajName = false ) {  
      
        if( $commande == '' Or $commande == null){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Commande vide' );
            return false ;
        }
      
        $json = file_get_contents(__DIR__.'/_Commands.json');
        if ( $json === false ){
            log::add('heatzy', 'error',  __METHOD__.'(ln '.__LINE__.')'.': JSON _Commands.json non trouvé' );
            return false ;
        }
      
        $tab_cmds = json_decode($json, true);
        if( $tab_cmds === false ) return false ;

        //log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Recherche de la commande '.$commande.'...' );
        $cmd = $this->getCmd( null, $tab_cmds[$commande]['LogicalId'] );
        if (!is_object($cmd)) {
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Commande '.$commande.' non trouvé. On va créer' );
            $cmd = new heatzyCmd();

            $cmd->setLogicalId( $tab_cmds[$commande]['LogicalId'] );
            $cmd->setName(  __( $tab_cmds[$commande]['Name'] , __FILE__));
            $cmd->setOrder(     $tab_cmds[$commande]['Order'] );
            $cmd->setType(      $tab_cmds[$commande]['Type'] );
            $cmd->setSubType(   $tab_cmds[$commande]['SubType'] );

            if($tab_cmds[$commande]['Unite']              !== null) $cmd->setUnite( $tab_cmds[$commande]['Unite'] );
            if($tab_cmds[$commande]['Config_infoName']    !== null) $cmd->setConfiguration('infoName', $tab_cmds[$commande]['Config_infoName']);
            if($tab_cmds[$commande]['Config_value']       !== null) $cmd->setConfiguration('value'   , $tab_cmds[$commande]['Config_value']   );
            if($tab_cmds[$commande]['Config_minValue']    !== null) $cmd->setConfiguration('minValue', $tab_cmds[$commande]['Config_minValue']);
            if($tab_cmds[$commande]['Config_maxValue']    !== null) $cmd->setConfiguration('maxValue', $tab_cmds[$commande]['Config_maxValue']);
            if($tab_cmds[$commande]['Config_tempHL']      !== null) $cmd->setConfiguration('tempHL'  , $tab_cmds[$commande]['Config_tempHL']  );
            if($tab_cmds[$commande]['setValue']           !== null) $cmd->setValue( $this->getCmd( null, $tab_cmds[$commande]['setValue'] )->getId() ) ;
            if($tab_cmds[$commande]['Display_param_step'] !== null) $cmd->setDisplay('parameters', ['step' => $tab_cmds[$commande]['Display_param_step'] ]);

            //$cmd->setTemplate('dashboard', 'default');
            //$cmd->setTemplate('mobile', 'default');
            //$cmd->setGeneric_type('GENERIC_INFO');
            //$cmd->setEventOnly(1); // obselete 4.2

            $cmd->setEqLogic_id(   $this->getId() );
            $cmd->setIsHistorized( $tab_cmds[$commande]['IsHistorized'] );
            $cmd->setIsVisible(    $tab_cmds[$commande]['IsVisible'] );
            $cmd->save();

            return true ;
        } // !is_object($cmd)
        else{
            if( $MajOrder ){
                $cmd->setOrder( $tab_cmds[$commande]['Order'] );
                $cmd->save();
            }
            if( $MajName ){
                $cmd->setName(  __( $tab_cmds[$commande]['Name'] , __FILE__));
                $cmd->save();
            }
        }
        return '' ;
    }
    
    /**
    * Fonction permettant de vérifier (et mettre à jour) la programmation pour tout ou partie des modules
    * seulement pour les modules Heatzy et Flam_Week2
    * */
//class heatzy extends eqLogic
    public static function VerifProg( $Dids = null ) {
        //log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.'). : VerifProg '.var_export( $Dids , true) );
        
        if( is_string($Dids) ){
            $Dids = array( $Dids ) ;
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.'). : $conversion tab ='.count($Dids).'-'.var_export( $Dids , true) );
        }
        
        if( $Dids === null ){
            $Dids = array() ;
            foreach (eqLogic::byType('heatzy') as $heatzy) {
                $Dids[] = $heatzy->getLogicalId() ;
            }
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.'). : $Dids null. Valorisation avec '.count($Dids).' modules' );
        }
        
        if( !is_array($Dids) ){
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.'). : Argument invalide' );
            return ;
        }

        foreach($Dids as $Did){
            $heatzy = eqLogic::byLogicalId($Did, 'heatzy' , false) ;

            if( $heatzy ){
                if( in_array( $heatzy->getConfiguration('product_name', '') , array( 'Heatzy' , 'Flam_Week2') ) ){
                    $Tasks = HttpGizwits::GetSchedulerListFull( $heatzy->getLogicalId() ) ;
                    if( $Tasks === false )
                        continue ;

                    log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.'). : count($Tasks)='.count($Tasks) );
                    self::CheckAndUpdateActivProg( $Tasks , $heatzy ) ; //->getLogicalId()
                }
            }
            else
                log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.'). : eqlogic non trouvé' );
        }/// Fin boucle des modules
        return true ;
    }
    
    /**
    * Fonction permettant à partir d'un tablau de tâches de savoir si la programation est active
    * Utile seulement pour les modules Heatzy et Flam_Week2
    * */
//class heatzy extends eqLogic
   public static function CheckAndUpdateActivProg( $Tasks , $did = null ) {
        log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.'). : CheckAndUpdateActivProg' );
        
        if( !is_array( $Tasks ) ){
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.'). : Argument invalide' );
            $Tasks = HttpGizwits::GetSchedulerListFull( $heatzy->getLogicalId() ) ;
        }

        $EtatProg1 = null;
        $EtatProg2 = null;
        foreach ($Tasks as $aTask){
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.') Tâche - repeat='.$aTask['repeat'].' - time='.$aTask['time'].' - enabled='.($aTask['enabled'] ? '1' : '0').' - mode='.$aTask['attrs']['mode'] );
            if($aTask['repeat'] === 'mon' &&
               $aTask['date'] === '' &&
               $aTask['time'] === '00:00' &&
               isset( $aTask['attrs']['mode'])  ){
                /// Tâche du lundi trouvé. On sort de la boucle
                $EtatProg1 = $aTask['enabled'] ;
                break;
            } // if
            if(strlen($aTask['repeat']) === 3 &&
               $aTask['date'] === '' &&
               in_array( substr( $aTask['time'] , -2) , array( '00' ,'30' ) ) &&
               isset($aTask['attrs']['mode'])  ){
                // Une tâche en semaine trouvée. On continue a chercher
                $EtatProg2 = $aTask['enabled'] ;
            } // if
        } // foreach
        
        $return = null ;
        if( empty($Tasks) ){ /// Si pas de tâche c'est qu'il n'y a pas de programmation
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.') Prog trouvé. Aucune tâche trouvée' );
            $return = false ;
        }
        else if( $EtatProg1 !== null ){
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.') Prog trouvé. Tâche du lundi 00:00 '.($EtatProg1 ? 'active' : 'inactive') );
            $return = $EtatProg1 ;
        }
        else if( $EtatProg2 !== null ){
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.') Prog trouvé. Tâche en semaine '.($EtatProg2 ? 'active' : 'inactive') );
            $return = $EtatProg2 ;
        }
        else{
            log::add('heatzy', 'error', __METHOD__.'(ln '.__LINE__.') Programmation non determinée');
            $return = false ;
        }
        
        // Si le did est valorisé, il faut le mettre à our (etatprog)
        if( !empty($did) ){
            if( is_string($did) ){
                // Si seul l'id est fourni, chercher l'objet heatzy associé
                log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.') Recherche eqlogic' );
                $did = eqLogic::byLogicalId($did, 'heatzy' , false) ;
            }
            
            if( $did ){
                if ( $did->getStatus('timeout', '0') == '1' )
                    $return = false ;
                log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.') etatprog='.$return );
                $did->checkAndUpdateCmd('etatprog', $return);
                
                $mc = cache::byKey('heatzyWidgetmobile' . $did->getId());
                $mc->remove();
                $mc = cache::byKey('heatzyWidgetdashboard' . $did->getId());
                $mc->remove();

                $did->toHtml('mobile');
                $did->toHtml('dashboard');
                $did->refreshWidget();
            } // if $did
        } // if !empty

        return $return ;
    }
     
    /**
     * @brief Fonction qui permet d'activer/désactiver la programmation
     * 
     * @param $EtatProg        true ou false
     */
//class heatzy extends eqLogic
    public function GestProg($EtatProg) {
        
        $Tasks = HttpGizwits::GetSchedulerListFull( $this->getLogicalId() ) ;
        if( $Tasks === false ){
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.') '.$this->getLogicalId() . ' : GetSchedulerListFull KO' );
            return true ;
        }
        else
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.') '.$this->getLogicalId() . ' : count($Tasks)='.count($Tasks) );
        
        foreach ($Tasks as $aTask){
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.'). : Tâche' );
            
            /// Sauvegarde de l'Id
            $Id = $aTask['id'];
            
            if( strlen($aTask['repeat']) === 3 && $aTask['date'] === '' && isset( $aTask['attrs']['mode'] ) ) {
                /// On envoie le minimum => suppression des données inutiles
                unset($aTask['remark']);
                unset($aTask['end_date']);
                unset($aTask['did']);
                unset($aTask['created_at']);
                unset($aTask['enabled']);
                unset($aTask['updated_at']);
                unset($aTask['product_key']);
                unset($aTask['days']);
                unset($aTask['raw']);
                unset($aTask['start_date']);
                unset($aTask['date']);
                unset($aTask['scene_id']);
                unset($aTask['group_id']);
                unset($aTask['id']);
              
                unset($aTask['attrs_config']) ;
              
                $aTask['enabled']=$EtatProg;
                
                /// Mise a jour de la tache
                $aTaskResul = HttpGizwits::UpdateScheduler($this->getLogicalId(), $Id, $aTask);
                if ($aTaskResul === false ) {
                    log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.') '.$this->getLogicalId().' : Erreur : mise à jour de la tache - '.var_export( $aTaskResul , true) );
                    throw new Exception(__('Erreur : mise à jour de la tache', __FILE__));
                }
                else if ($aTaskResul['id'] != $Id) {
                    log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.') '.$this->getLogicalId().' : Erreur : identifiant de tache invalide - '.var_export( $aTaskResul , true) );
                    throw new Exception(__('Erreur : identifiant de tache invalide', __FILE__));
                }
                else{
                    log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.') '.$this->getLogicalId().' : UpdateScheduler OK '.var_export( $aTaskResul , true) );
                    $Cpt++ ;
                }
            } // critère
        } // foreach
        
        $cmd = $this->getCmd(null, 'ProgOn');
        if( is_object($cmd)){
            $eqLogic->checkAndUpdateCmd( $cmd->getConfiguration('infoName') , $EtatProg ) ;
            $this->toHtml('mobile');
            $this->toHtml('dashboard');
            $this->refreshWidget();
        }
        
        log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.') '.$this->getLogicalId() . ' : '.$Cpt.' taches mise a jour (sur '.count($Tasks).' tâches trouvées)');
        return $Cpt ;
    }

    /**
    * Fonction exécutée automatiquement toutes les minutes par Jeedom
    * synchronisation
    */
//class heatzy extends eqLogic
    public static function cron() {
        
        $ExpireToken = config::byKey('ExpireToken','heatzy','none') ;
        $ExpireTokenTime = strtotime( $ExpireToken ) ;

        if( $ExpireTokenTime <= time() ){ // Si token expiré
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Token expiré ('.$ExpireToken.') - Récupération d un nouveau token' );

            if ( heatzy::Login() ){
                $ExpireToken = config::byKey('ExpireToken','heatzy','none') ;
                $ExpireTokenTime = strtotime( $ExpireToken ) ;
                log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Récupération du token OK ('.$ExpireToken.')' );
            }
            else{
                log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Récupération token KO' );
                return false ;
            }
        }
      
        sleep(20); // Ne pas interférer avec les appels à hh:mm:00

        if( !cache::exist('Heatzy_Synchronize') ) cache::set( 'Heatzy_Synchronize' , 0) ;
      
        // Si Synchronise depuis plus de 15min, on réinit (peut arriver si plantage dans synchronize)
        if( (strtotime(date("Y-m-d H:i:s")) - cache::byKey('Heatzy_Synchronize')->getValue()) > 900 && cache::byKey('Heatzy_Synchronize')->getValue() > 0 ){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Réinit du cache Heatzy_Synchronize car > 600s (='.cache::byKey('Heatzy_Synchronize')->getValue().')' ) ;
            cache::set( 'Heatzy_Synchronize' , 0) ;
        }
      
        //Si synchro en cours, on arrête
        if( cache::byKey('Heatzy_Synchronize')->getValue() > 0){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Arret du cron car Synchronize en cours ...' ) ;
            return false ;
        }
        
        // Mise à jour du statut (Online/Offline + ajout noueau modules)        
        $Freq_status = config::byKey('Freq_status','heatzy','30') ; // Toutes les 30 min par défaut
        if( $Freq_status > 0  ){ // Si param != off
            if( ( date("i") % $Freq_status ) == 0 ){ // Si on tombe bien sur le x minute
                // Le synchronize permet d'aouter les nouveaux modules rattachés et de vérifier le statut online/offline
                $res = Synchro::SynchronizeHeatzy() ;
                log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Synchronize cron = '.var_export($res, true) );
                
                // Le synchronize contient déjà un update (donc pas la peine d'aller plus loin)
                return true ;
            } // ( date("i") % $Freq_status ) == 0
        } //if $Freq_status > 0
      
        // Gestion du max erreur (passage en mode dégradé en cas de cumul d'erreur d'appel API)
        if( !cache::exist('Heatzy_CptError') ){ // Init si non existant
            cache::set( 'Heatzy_CptError' , 0) ;
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': INIT cache' );
        }
        if( cache::byKey('Heatzy_CptError')->getValue() > HttpGizwits::$_MaxError){
              // Dépassement de la limite
            // Le retour à létat normal se fait via l'updateHeatzyDid après la mise à jour du statut (Synchronize)              
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': cache::Compteur erreur > '.HttpGizwits::$_MaxError.' - Mode dégradé' );
            return false ;          
        } 

        // Mise à jour des commandes infos
        $Freq_value = config::byKey('Freq_value','heatzy','2') ; // Toutes les 2 min par défaut si non parametré
        if( $Freq_value > 0 ){ // Si param != off
            if( (date("i") % $Freq_value ) == 0 ){ // Si on tombe bien sur le x minute

                foreach (eqLogic::byType('heatzy') as $heatzy) {

                    $Cmd = $heatzy->getCmd('info', 'IsOnLine') ;
                    $IsOnLine = (is_object($Cmd)) ? $Cmd->execCmd() : 1 ;
                  
                    // Execute le refresh si
                    //  - Eqlogic actif
                    //  - Eqlogic connecté (online)
                    //  - Token pas prêt d'expirer
                    //  - Pas de synchro en cours
                    if($heatzy->getIsEnable() == 1 && $IsOnLine == 1 && ($ExpireTokenTime - 120) > time() && cache::byKey('Heatzy_Synchronize')->getValue() == 0){
                        $Cmd = heatzyCmd::byEqLogicIdCmdName($heatzy->getId(), 'Rafraichir' );
                        if (! is_object($Cmd)) {
                            log::add('heatzy', 'error',  ' La commande :refresh n\'a pas été trouvé' );
                            throw new Exception(__(' La commande refresh n\'a pas été trouvé ', __FILE__));
                        }

                        $Cmd->execCmd(); // cmd refresh

                        $mc = cache::byKey('heatzyWidgetmobile' . $heatzy->getId());
                        $mc->remove();
                        $mc = cache::byKey('heatzyWidgetdashboard' . $heatzy->getId());
                        $mc->remove();

                        $heatzy->toHtml('mobile');
                        $heatzy->toHtml('dashboard');
                        $heatzy->refreshWidget();
                    }
                } // foreach
            } // (date("i") % $Freq_value ) == 0
        } // if $Freq_value > 0
    }

    /**
    * Fonction exécutée automatiquement toutes les 5 minutes par Jeedom
    * synchronisation
    */
    
    public static function cron5() {
        //$res = heatzy::SynchronizeHeatzy() ;
        //log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Synchronize cron5 = '.$res );
    }
  
    /**
    * Fonction exécutée automatiquement toutes les 30minutes par Jeedom
    * seulement pour les modules Heatzy et Flam_Week2
    * */
//class heatzy extends eqLogic
    public static function cron30() {
        self::VerifProg() ;
    }

    /*
     * Fonction exécutée automatiquement toutes les heures par Jeedom*/
    public static function cronHourly() {
        Synchro::StatsHeatzy() ;
    }
     

    /*
     * Fonction exécutée automatiquement tous les jours par Jeedom*/
//class heatzy extends eqLogic
    public static function cronDaily() {
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': cronDaily' );
        
        $aujourdhui =  strtotime( date( "Y-m-d H:i:s" ) ) ;
        $cible = strtotime( "2025-07-01 00:00:00" ) ;         
        if( $aujourdhui > $cible && (date('w', $aujourdhui )) == '0' ){//0=dimanche
         
            // On cherche leplugin heatzy pour vérifier l'origine de l'installation
            foreach (update::all() as $update) {
                if ($update->getLogicalId() == 'heatzy'){
                    if( $update->getSource()  != 'market' ){
                        message::add("Heatzy", 'Votre plugin HEATZY a été installé depuis une version autre que le market (github ou fichier). La version officielle du plugin HEATZY a été mise à jour sur le market. Je vous invite à aller sur le market et réinstaller le pugin HEATZY. Votre configuration (compte, appareils et commandes) sera conservée. Merci' );
                        break;
                    } //if
                } //if
            } //foreach
        } //if
        
        $aujourdhui =  strtotime( date(  "Y-m-d H:i:s" ) ) ;
        $cible = strtotime( "2026-05-01 00:00:00" ) ;         
        if( $aujourdhui > $cible && (date('w', $aujourdhui )) == '6' ){//6=samedi
         
            foreach ( eqLogic::byType('heatzy') as $eqLogic) {
                if( $eqLogic->getConfiguration('product_name', '') == "Flam_Week2" ){
                    message::add("Heatzy", 'Vous possédez un module Heatzy Flam_Week2 dont la compatibilité avec le plugin peut ne pas être totale. Je vous invite à créer un sujet sur le forum ou à envoyer un message direct à bodbod sur le forum (https://community.jeedom.com/). Ainsi, je pourrais vérifier et ajuster le plugin pour le rendre complétement opérationnel pour le module de type -Flam_Week2-.' );
                    break;
                }
                    
            } //foreach
            foreach ( eqLogic::byType('heatzy') as $eqLogic) {
                if( $eqLogic->getConfiguration('product_name', '') == "INEA" ){
                    message::add("Heatzy", 'Vous possédez un module Heatzy INEA dont la compatibilité avec le plugin peut ne pas être totale. Je vous invite à créer un sujet sur le forum ou à envoyer un message direct à bodbod sur le forum (https://community.jeedom.com/). Ainsi, je pourrais vérifier et ajuster le plugin pour le rendre complétement opérationnel pour le module de type -INEA-.' );
                    break;
                }
                    
            } //foreach
            foreach ( eqLogic::byType('heatzy') as $eqLogic) {
                if( $eqLogic->getConfiguration('product_name', '') == "onyx" ){
                    message::add("Heatzy", 'Vous possédez un module Heatzy onyx dont la compatibilité avec le plugin peut ne pas être totale. Je vous invite à créer un sujet sur le forum ou à envoyer un message direct à bodbod sur le forum (https://community.jeedom.com/). Ainsi, je pourrais vérifier et ajuster le plugin pour le rendre complétement opérationnel pour le module de type -onyx-.' );
                    break;
                }
                    
            } //foreach
        } //if
        
        
        $aujourdhui =  strtotime( date(  "Y-m-d H:i:s" ) ) ;
        $cible = strtotime( "2026-05-01 00:00:00" ) ;         
        if( $aujourdhui > $cible && (date('w', $aujourdhui )) >= '0' ){
            //log::add('heatzy', 'debug',  'CronDaily');
            $rep = Synchro::StatsMessage() ;
            if( $rep != false )
                message::add("Heatzy", $rep );
        } //if
    }

    /*     * *********************Méthodes d'instance************************* */

    /**
     * @brief   Méthode appellée avant la création de votre objet
     */
//class heatzy extends eqLogic
    public function preInsert() {
        
    }

//class heatzy extends eqLogic
    public function postInsert() {
        
    }

//class heatzy extends eqLogic
    public function preSave() {
         
    }
    /**
     * @brief  Méthode appellée après la sauvegarde de votre objet
     *         Creation de la commande refresh
     */
//class heatzy extends eqLogic
    public function postSave() {

    }

    /**
     * Si le nom du module a changé, on le met à jour
     */
//class heatzy extends eqLogic
    public function preUpdate() {
        /*
        if ( $this->getConfiguration('dev_alias', '') != $this->getName() ) {
                    
            $aRes = HttpGizwits::SetBindingInformation($this->getLogicalId(), $this->getName());
            if($aRes === false)
                log::add('heatzy', 'error',  'Impossible de se connecter à:'.HttpGizwits::$UrlGizwits);
            else                
                $this->setConfiguration('dev_alias', $this->getName());    
        }*/
        
    }

//class heatzy extends eqLogic
    public function postUpdate() {
    }
  
//class heatzy extends eqLogic
    public function preRemove() {
        
    }
  
//class heatzy extends eqLogic
    public function postRemove() {
        
    }

//class heatzy extends eqLogic
    public function toHtml($_version = 'dashboard') {
        $replace = $this->preToHtml($_version);
        if (!is_array($replace)) {
            return $replace;
        }
        $_version = jeedom::versionAlias($_version);
        //$product = $this->getConfiguration('product_name', '');
      
      //log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.' : Name='.$this->getName().'- '.$this->getConfiguration('TypeTemplate', '') );
      
        switch( $this->getConfiguration('TypeTemplate', '') ){
            case '0': // template bodbod
                $html = template_replace( array_merge( $replace , $this->ReplacetoHtml()) , getTemplate('core', $_version, 'Dashboard','heatzy')); // template commun (bodbod)
                break;
            case '1': // template thermostat (uniquement pilote_pro)
                if( $this->getConfiguration('product_name' , '') == 'Pilote_Pro' )
                    $html = template_replace( array_merge( $replace , $this->ReplacetoHtml()) , getTemplate('core', $_version, 'Thermostat','heatzy')); // template thermostat
                else
                    $html = template_replace( array_merge( $replace , $this->ReplacetoHtml()) , getTemplate('core', $_version, 'Dashboard','heatzy')); // template commun (bodbod)
                break;
            case '2': // template jeedom
                return parent::toHtml($_version);
                break;
            default :
                $this->setConfiguration('TypeTemplate', '0');
                $this->save() ;
                log::add('heatzy', 'warning', __METHOD__.': TypeTemplate inconnu ('.$this->getConfiguration('TypeTemplate').'), utilisation du template par défaut');
                $html = template_replace( array_merge( $replace , $this->ReplacetoHtml()) , getTemplate('core', $_version, 'Dashboard','heatzy')); // template commun (bodbod)
                break;
        }
        //cache::set('heatzy' . $_version . $this->getId(), $html, 0);
        return $html;
    }

//class heatzy extends eqLogic
    function ReplacetoHtml() {

        foreach ($this->getCmd() as $cmd) {    
            switch($cmd->getType()){
                case 'info':
                    //log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.' : Name='.$this->getName().' - CmdId='.$cmd->getLogicalId().' - CmdName='.$cmd->getName().' - CmdType='.$cmd->getType());

                    $replace['#'.$cmd->getLogicalId().'_id#'] = $cmd->getId();
                    $replace['#'.$cmd->getLogicalId().'_cmd#'] = $cmd->execCmd();
                    $replace['#'.$cmd->getLogicalId().'_unite#'] = $cmd->getUnite();
                    $replace['#'.$cmd->getLogicalId().'_CollectDate#'] = $cmd->getCollectDate() ; 
                    $replace['#'.$cmd->getLogicalId().'_ValueDate#'] = $cmd->getValueDate() ; 
                    $replace['#'.$cmd->getLogicalId().'_history#'] = ($cmd->getIsHistorized()) ? 'history cursor' : '';
                    $replace['none;#'.$cmd->getLogicalId().'_display#'] = ($cmd->getIsVisible() && $cmd->execCmd() != -99) ? '#'.$cmd->getLogicalId().'_display#' : 'none;';
                    break;
                case 'action':
                    //log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.' : Name='.$this->getName().' - CmdId='.$cmd->getLogicalId().' - CmdName='.$cmd->getName().' - CmdType='.$cmd->getType());
                
                    $replace['#'.$cmd->getLogicalId().'_id#'] = is_object($cmd) ? $cmd->getId() : '';
                    $replace['none;#'.$cmd->getLogicalId().'_display#'] = (is_object($cmd) && $cmd->getIsVisible()) ? '#'.$cmd->getLogicalId().'_display#' : 'none;';
                
                    $replace['#'.$cmd->getLogicalId().'_minValue#'] = $cmd->getConfiguration('minValue') ;
                    $replace['#'.$cmd->getLogicalId().'_maxValue#'] = $cmd->getConfiguration('maxValue') ;
                        
                    $t_parameters = $cmd->getDisplay('parameters') ;
                    if( is_array( $t_parameters ) ){
                        $replace['#'.$cmd->getLogicalId().'_step#'] = $t_parameters['step'] ;
                    }

                    break;
                default :
                    log::add('heatzy', 'error',  __METHOD__.'(ln '.__LINE__.')'.' : Type de commande ($cmd->getType()='.$cmd->getType().') inconnu');
                    break;
            } // switch
        } //foreach cmd
        
        if( !isset( $replace ) )
            $replace['xxxxxxxxx'] = 'xxxxxxxxx' ; // Pour ne pas avoir un tableau vide si aucune commande
      
        //log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.' : Name='.$this->getName().'- '.var_export($replace, true) );
        
        return $replace;
    }

    /*     * **********************Getteur Setteur*************************** */
}

/* xxxxxxxxxxx bodbod */
$s = require_once('heatzyCmd.class.php');
if( $s != 1 ) 
	log::add('heatzy', 'error', __METHOD__.'(ln '.__LINE__.')'.' : error require_once heatzyCmd.class.php ='.$s);

?>