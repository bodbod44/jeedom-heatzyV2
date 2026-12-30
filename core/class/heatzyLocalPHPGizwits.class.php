<?php
  /**
 *
 * @brief Class LocalGizwits de communication avec le serveur Gizwits 
 *
 */
  
  
class LocalGizwitsPHP {
	
	const TCP_PORT = 12416;
	
	public static $tab_TypeLocalAutorises = array('Pilote_Pro','Pilote_Soc') ;
  
  	public static function Cherche() {
		log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.'...');

		try {
			$discovery = new LocalGizwitsDiscover('0.0.0.0', 8 );
			$foundDevices = $discovery->discover();
		} catch (Exception $e) {
			log::add('heatzy', 'error', 'Erreur lors du scan : '.var_export($e, true) );
			return false ;
		}
		
		return $foundDevices ;
	} // Cherche()
	
	public static function OpenSocket( $ip ) {
		// Ouverture de la connexion TCP locale
		$socket = @fsockopen($ip, self::TCP_PORT , $errno, $errstr, 3);
		if (!$socket) {
			//exit("Erreur connexion ($errno): $errstr\n");
			log::add('heatzy', 'error', __METHOD__.'(ln '.__LINE__.')'."Erreur connexion ($errno): $errstr\n" );
			return false ;
		}
		else
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : Connexion etablie' );

		stream_set_timeout($socket, 3);

		return $socket ;
	}

	public static function Login( &$socket, $ip, $passcode ) {
		
		if( !isset($socket) )
			$socket = self::OpenSocket( $ip ) ;
		
		// flush
		$retour = fread($socket, 256);
		
		// Authentification locale avec le passcode (commande 0x0008)
		/*
			Envoi : 000000030f000008000axxxxxxxxxxxxxxxxxxxx
					00 00 00 03 | 0F | 00 | 00 08 | 00 0A | <10 octets du passcode>
					header       len  flag  cmd    len pass  passcode
			
			Champ		Taille					Rôle
			-----------+-----------------------+---------------
			Header		4 octets				Toujours 00 00 00 03
			Len			1 à 4 octets (varint)	Nombre d'octets qui suivent (flag + cmd + payload)
			Flag		1 octet					00
			Cmd			2 octets				Code de la commande (0008 pour l'authentification)
			Payload		variable				Données de la commande
		*/

		$passLen = strlen($passcode);
		$pktLen = 5 + $passLen; // flag(1) + cmd(2) + lenPass(2) + pass
		$loginPacket = hex2bin('00000003') . chr($pktLen) . hex2bin('000008') . pack('n', $passLen) . $passcode; //chr($pktLen) ne gère que les longueurs inférieures à 128 octets
		//self::Affiche_trame( $loginPacket ) ;

		fwrite($socket, $loginPacket);
		usleep(100000); // 100ms
		$loginAck = fread($socket, 64);
		log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : $loginAck brut - LongMess '.strlen($loginAck).'- Message:'.bin2hex($loginAck) );
		
		// Vérification du succès du login (0x0009 avec octet de statut = 0x00)
			/*  Retour login : 00 00 00 03 04 00 00 09 [STATUS]
			• 00 00 00 03 : En-tête fixe du protocole (version).
			• 04 : Longueur des octets restants de la trame (4 octets).
			• 00 : Flag (toujours 00).
			• 00 09 : Code de commande (User login response).
			• [STATUS] : Code de retour de la connexion :
			• 00 : Authentification réussie (le client est connecté et peut envoyer des commandes 0x90 / 0x93 ou des pings 0x15).
			• 01 (ou toute valeur ≠ 00) : Échec du login (passcode invalide ou expiré).
		*/
		if (/*strlen($loginAck) != 9 ||*/ substr( $loginAck , 0 , 8 )  != hex2bin('0000000304000009') || ord($loginAck[8]) !== 0x00) {
			fclose($socket);
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : Echec authentification' );
			//exit("Echec authentification passcode\n");
			return false ;
		}
		else{
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : Authentification OK - $loginAck:'.bin2hex($loginAck) );
			return true ;
		}
	}
	
	public static function LoginByDid( &$socket, $did ) {
		
		$eqLogic = eqLogic::byLogicalId( $did , 'heatzy', false);
		
		if( is_object($eqLogic) ) {
			$ip        = $eqLogic->getConfiguration('ip'      , null) ;
			$passcode  = $eqLogic->getConfiguration('passcode', null) ;
			
			if( !isset($ip) || !isset($passcode) ){
				log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : ip ou passcode manquant' );
				return false ;
			}
			else
				return self::Login( $socket, $ip, $passcode ) ;
		} //is_object($eqLogic)
		return false ;
	}
	
	public static function getDataPoints(&$socket , $did ) {
		
		if( empty($did) ){
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : did manquant' );
			return false ;
		}
		
		if (self::LoginByDid($socket , $did) === false){
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : Login KO' );
			return false ;
		}
		
		// flush
		$retour = fread($socket, 256);
		
		/*
			Encodage de la demande
			00 00 00 03 | 04 | 00 | 00 90 | 02
			 header      len  flag  cmd     payload
			 
			Octets			Champ	Valeur
			00 00 00 03		Header	Fixe
			04				Len		4 octets suivent : flag (1) + cmd (2) + payload (1)
			00				Flag	Toujours 00
			00 90			Cmd		Commande « transparente » du client vers le module (requête de contrôle ou de lecture)
			02				Action	02 = lire l'état (read). 01 = écrire (contrôle)
		*/
		//fwrite($socket, hex2bin('000000030400009002') );
		$trame = '000000030400009002' ;
		log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : Trame envoyée='.$trame );
		fwrite($socket, hex2bin($trame) );
		usleep(100000); // 100ms
		/*
			Le module répond avec la commande 00 91 (de mémoire) :
			00 00 00 03 | len | 00 | 00 91 | 03 | <données des datapoints>
			
			00 00 00 03  04 00 00 0900
			00 00 00 03  04 00 00 09
			00 00 00 03 6d 000091030aca3fb
			
			00 91 : réponse à la requête 00 90.
			03 : action « réponse de lecture » (read response).
			Ensuite viennent les valeurs des datapoints, dont le format dépend du produit (Pilote, Glow, Pilote Pro, Flam, etc.),
			car chaque modèle a sa propre définition de datapoints (mode, consigne confort et éco, température, verrouillage, timer, etc.).
		*/
		$retour = fread($socket, 256);
		log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : Retour brut - LongMess '.strlen($retour).'- Message:'.bin2hex($retour) );
		
		if( substr( bin2hex($retour) , 0 , 2*4 ) == '00000003' && substr( bin2hex($retour) , 2*5 , 2*4 ) == '00009103' ){ // if( substr( bin2hex($retour) , 0 , 2*8 ) == '0000000364000091' ){
			$longeur = ord( $retour[4] ) - 4 ; // -4 pour enlever le 00 | 00 91 | 03
			$message_attrs = substr( $retour , 9 , $longeur ) ; // 9 pour exclure la premi_re partie 00 00 00 03 | len | 00 | 00 91 | 03
			$mode = ord($message_attrs[0]) ;
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : $mode='.$mode.' - LongMess '.strlen($message_attrs).'- Message:'.bin2hex($message_attrs) );
			return $message_attrs ;
		}
		else{
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : Réponse KO '.substr( bin2hex($retour) , 0 , 2*4 ).'-'.substr( bin2hex($retour) , 2*5 , 2*4 ).'-'.bin2hex($retour) );
			return false ;
		}
	}
	
	public static function setDataPoints(&$socket, $did, $DataPoints) {
		
		if( empty($did) || empty($DataPoints)  ){
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : did ou message manquant' );
			return false ;
		}
		
		if( self::LoginByDid($socket , $did) === false){
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : Login KO' );
			return false ;
		}
		
		/*
			00 00 00 03 74							en-tête + longueur (116)
			00 00 93								cmd 0x0093
			00 00 00 02								sn
			01										P0_WRITE
			00 00 00 00 00 00 00 00 00 00 00 01		flags (12 octets)
		*/
		$longeur = strlen( $DataPoints ) ; // en decimal
		log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : $longeur='.$longeur );
		log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : $write='.'00000003'.dechex($longeur).'0000930000000201000000000000000000000001' );
		fwrite($socket, hex2bin('00000003'.dechex($longeur).'0000930000000201000000000000000000000001').$DataPoints );
		$retour = fread($socket, 256);
		log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : retour ('.bin2hex($retour) );
		
		if( bin2hex($retour) == '000000030700009400000002' ){
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : retour 94 set OK' );
			return true ;
		}
		else{
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : retour KO ('.bin2hex($retour) );
			return false ;
		}
	}
	
	public static function getConsignes($did) {
		log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')' );
		
		if( empty($did) ){
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : did manquant' );
			return false ;
		}
		
		$eqLogic = eqLogic::byLogicalId( $did , 'heatzy', false);
		if( !is_object($eqLogic) ) {
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : did non trouvé' );
			return false ;
		}
		
		if( !in_array( $eqLogic->getConfiguration('product_name', '') , self::$tab_TypeLocalAutorises ) ){
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : Action incompatible avec le mode local' );
			return false ;
		}
		
		$socket = null ;
		$message = self::getDataPoints($socket , $did) ;
		log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : message getconsigne ('.bin2hex($message) );
		fclose($socket);

		if( $message != false )
			$eqLogic->setConfiguration('lastCommunication_local', date('Y-m-d H:i:s') );

		$attrs = self::ConvertRaw2Attrs( $eqLogic->getConfiguration('product_key', '') , $message) ;

		$retour['did'] = $did ;
		$retour['updated_at'] = time() ;
		$retour['attr'] = $attrs ;
		
		//log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : did manquant'.var_export( $retour ,true ) );
		
		return $retour ;
	}
	
	public static function setConsignes($did, $attrs) {
		//log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.') '.count($attrs).'-'.var_export( $attrs ,true) );
		
		if( empty($did) || empty($attrs) ){
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : did ou attributs manquants' );
			return false ;
		}
		
		if( !is_array($attrs) ){
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : attributs n\'est pas un tableau ('.var_export( $attrs ,true).')' );
			return false ;
		}
		
		if( count($attrs['attrs']) != 1 ){
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : trop de parametre ('.var_export( $attrs ,true).')' );
			return false ;
		}
		
		$eqLogic = eqLogic::byLogicalId( $did , 'heatzy', false);
		if( !is_object($eqLogic) ) {
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : did non trouvé' );
			return false ;
		}
		
		if( !in_array( $eqLogic->getConfiguration('product_name', '') , self::$tab_TypeLocalAutorises ) || !isset($attrs['attrs']['mode']) ){
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : Action incompatible avec le mode local' );
			log::add('heatzy', 'error', $eqLogic->getName().' - Le mode local ne permet pas encore de prendre toutes les actions, seulement la consigne. Associez votre module au compte Heatzy pour profiter pleinnement des toutes les fonctionnalités'  );
			return false ;
		}
		
		$RawMode = self::ConvertAttrs2Raw( $did, $attrs ) ;
		
		//$socket = null ;
		$message = self::getDataPoints($socket , $did ) ;
		
		// Remplace le mode en début de message 
		$message[0] = chr(((ord($message[0]) & ~0x07) | $RawMode) & 0xFF);
		
		$retour = self::setDataPoints($socket, $did, $message) ;
		
		fclose($socket);
		
		if( $retour != false )
			$eqLogic->setConfiguration('lastCommunication_local', date('Y-m-d H:i:s') );
		
		return $retour  ;
	}
	
	public static function ConvertAttrs2Raw($did, $attrs) {
		/*
		switch($Mode[0]){
			case 0: $Mode = '舒适'; break; // cft
			case 1: $Mode = '经济'; break; // eco
			case 2: $Mode = '解冻'; break; // fro
			case 3: $Mode = '停止'; break; // stop
			default: $Mode = '停止'; log::add('heatzy', 'error',  __METHOD__.'(ln '.__LINE__.')'.' : Mode inconnue non compris entre 0 et 3');
		}*/

		switch( $attrs['attrs']['mode'] ){
			case '舒适' : ;
			case 'cft' : $return = 0 ; break;
			case '经济' : ;
			case 'eco' : $return = 1 ; break;
			case '解冻' : ;
			case 'fro' : $return = 2 ; break;
			case '停止' : ;
			case 'stop': $return = 3 ; break;
			case 'cft1': $return = 4 ; break;
			case 'cft2': $return = 5 ; break;
			default    : $return = 3 ; log::add('heatzy', 'error',  __METHOD__.'(ln '.__LINE__.')'.' : Mode inconnue non compris entre 0 et 5');
		}
		
		return $return ;
	}
	
	public static function ConvertRaw2Attrs($product_key, $Raw) {
		//log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : '.$Raw );
		
		// Récupération des attributs dans l'ordre
		if( false ){
			$jsonDid = '[ "mode", "p1_data1", "p1_data2", "p1_data3", "p1_data4", "p1_data5", "p1_data6", "p1_data7", "p1_data8", "p1_data9", "p1_data10", "p1_data11", "p1_data12", "p2_data1", "p2_data2", "p2_data3", "p2_data4", "p2_data5", "p2_data6", "p2_data7", "p2_data8", "p2_data9", "p2_data10", "p2_data11", "p2_data12", "p3_data1", "p3_data2", "p3_data3", "p3_data4", "p3_data5", "p3_data6", "p3_data7", "p3_data8", "p3_data9", "p3_data10", "p3_data11", "p3_data12", "p4_data1", "p4_data2", "p4_data3", "p4_data4", "p4_data5", "p4_data6", "p4_data7", "p4_data8", "p4_data9", "p4_data10", "p4_data11", "p4_data12", "p5_data1", "p5_data2", "p5_data3", "p5_data4", "p5_data5", "p5_data6", "p5_data7", "p5_data8", "p5_data9", "p5_data10", "p5_data11", "p5_data12", "p6_data1", "p6_data2", "p6_data3", "p6_data4", "p6_data5", "p6_data6", "p6_data7", "p6_data8", "p6_data9", "p6_data10", "p6_data11", "p6_data12", "p7_data1", "p7_data2", "p7_data3", "p7_data4", "p7_data5", "p7_data6", "p7_data7", "p7_data8", "p7_data9", "p7_data10", "p7_data11", "p7_data12", "derog_mode", "derog_time", "lock_switch", "time_week", "time_hour", "time_min", "timer_switch", "boost_switch", "boost_time", "data1", "data2"]' ;
			$tab_json = json_decode( $jsonDid, true) ;
			//log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : '.var_export( $tab_json , true) );
		}
		else{
			$tab_DataPoint = Synchro::LireJSON( '_Devices_DataPoint' ) ;
			if( $tab_json === false){
				log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.') Lecture json KO' ) ;
				return false ;
			}
			else{
				$tab_jsonDid = $tab_DataPoint[$product_key]['attrs'] ;
				log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.') tabjsondid ('.count($tab_jsonDid).')='.var_export( $tab_jsonDid , true ) ) ;
			}
		}

		// Convertion de la chaine (raw) en tableau
		$tab_value = array_values(unpack('C*', $Raw)) ;
		log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : $tab_value ('.count($tab_jsonDid).') :  '.var_export( $tab_value , true) );

		try {
			// Combiner les clés (tab_jsonDid) avec les valeurs (tab_value) pour fair eun tableau
			$tab = array_combine($tab_jsonDid, $tab_value) ;
			//log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : '.var_export( $tab , true) );
		} catch (ValueError $e) {
			// Logger count($keys), count($values) et la source des données
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : Array_Combine KO => '.var_export($e, true) );
			throw $e;
		}
		
		if( isset($tab['mode']) )
			if( is_numeric($tab['mode']) )
				$tab['mode'] = self::ConvertRaw2AttrsMode( $tab['mode'] ) ;
		if( isset($tab['cur_signal']) )
			if( is_numeric($tab['cur_signal']) )
				$tab['cur_signal'] = self::ConvertRaw2AttrsMode( $tab['cur_signal'] ) ;
		if( isset($tab['cur_mode']) )
			if( is_numeric($tab['cur_mode']) )
				$tab['cur_mode'] = self::ConvertRaw2AttrsMode( $tab['cur_mode'] ) ;
	
		return $tab ;
	}
	
	public static function ConvertRaw2AttrsMode($Mode) {
		log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')' );
		switch( $Mode ){
			case 0 : return 'cft'  ; break;
			case 1 : return 'eco'  ; break;
			case 2 : return 'fro'  ; break;
			case 3 : return 'stop' ; break;
			case 4 : return 'cft1' ; break;
			case 5 : return 'cft2' ; break;
			default :
					log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : $Mode='.$Mode );
					return 'stop' ; 
		}
		log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')' );
	}
	
} //class LocalGizwitsPHP
  
/**
 * Pilotage local (LAN) des modules Heatzy - protocole Gizwits.
 *  - Découverte : broadcast UDP sur le port 12414 (réponses en unicast)
 *  - Contrôle   : TCP sur le port 12416 (login par passcode, puis lecture/écriture)
 */
class LocalGizwitsDiscover {

	const UDP_PORT = 12414;
	const PROBE_HEX = '0000000303000003';

	private $listenAddress;
	private $timeout;

	/**
	 * @param string $listenAddress Adresse IP locale d'écoute (défaut: 0.0.0.0)
	 * @param int $timeout Durée d'écoute des réponses en secondes (défaut: 3)
	 */
	public function __construct($listenAddress = '0.0.0.0', $timeout = 5 ) {
		$this->listenAddress = $listenAddress;
		$this->timeout = $timeout;
	}

	/**
	 * Lance la découverte UDP sur le réseau local et retourne les appareils trouvés
	 *
	 * @return array Liste des appareils découverts (indexée par ID unique pour éviter les doublons)
	 * @throws Exception
	 */
	public function discover() {
		if (!function_exists('socket_create')) {
			throw new Exception(__('L\'extension PHP sockets est requise pour la découverte.', __FILE__));
		}

		$socket = @socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
		if ($socket === false) {
			throw new Exception('Impossible de créer le socket UDP : ' . socket_strerror(socket_last_error()));
		}

		socket_set_option($socket, SOL_SOCKET, SO_REUSEADDR, 1);
		socket_set_option($socket, SOL_SOCKET, SO_BROADCAST, 1);
		socket_set_option($socket, SOL_SOCKET, SO_RCVTIMEO, ['sec' => $this->timeout, 'usec' => 0]);

		if (@socket_bind($socket, $this->listenAddress, 0) === false) {
			$err = socket_strerror(socket_last_error($socket));
			socket_close($socket);
			throw new Exception('Impossible de lier le socket sur ' . $this->listenAddress . ' : ' . $err);
		}

		$probeData = hex2bin(self::PROBE_HEX);
		log::add('heatzy', 'debug', 'Envoi du message broadcast Gizwits : ' . self::PROBE_HEX);

		if (@socket_sendto($socket, $probeData, strlen($probeData), 0, '255.255.255.255', self::UDP_PORT) === false) {
			$err = socket_strerror(socket_last_error($socket));
			socket_close($socket);
			throw new Exception('Échec de l\'envoi du broadcast UDP : ' . $err);
		}

		$devices = [];
		$startTime = time();
		
		usleep(50000); // 50ms

		while ((time() - $startTime) <= $this->timeout) {
			$buffer = '';
			$remoteIp = '';
			$remotePort = 0;

			$bytes = @socket_recvfrom($socket, $buffer, 2048, 0, $remoteIp, $remotePort);
			if ($bytes === false || $bytes === 0) {
				break; // Expiration du délai d'attente (timeout)
			}

			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : $remoteIp => '.var_export($remoteIp, true) );

			$device = $this->parseResponse($buffer, $remoteIp, $remotePort);
			if ($device !== null) {
				// Un même appareil peut répondre plusieurs fois, on dédoublonne par son ID
				$devices[$device['did']] = $device;
			}
		}

		socket_close($socket);
		return array_values($devices);
	}

	/**
	 * Analyse la trame UDP reçue
	 */
	private function parseResponse($message, $remoteIp, $remotePort) {
		$reader = new BufferReader($message);

		if ($reader->nextUInt32BE() !== 0x00000003) {
			log::add('heatzy', 'debug', 'Message ignoré (préfixe invalide) : ' . bin2hex($message));
			return null;
		}

		$dataLength = $reader->nextVarint();
		$data = $reader->restAll();

		if (strlen($data) !== $dataLength) {
			log::add('heatzy', 'debug', 'Message ignoré (longueur invalide) : ' . bin2hex($message));
			return null;
		}

		$dataReader = new BufferReader($data);
		$flag = $dataReader->nextInt8();
		if ($flag !== 0x00) {
			log::add('heatzy', 'debug', "Paquet ignoré (flag invalide {$flag}) : " . bin2hex($message));
			return null;
		}

		$messageType = $dataReader->nextInt16BE();
		if ($messageType === 0x04) { // ReplyBroadcast
			return $this->handleReplyBroadcast($dataReader->restAll(), $remoteIp, $remotePort);
		}

		log::add('heatzy', 'debug', "Paquet ignoré (type de message {$messageType})");
		return null;
	}

	/**
	 * Extrait les informations de l'appareil depuis le payload ReplyBroadcast
	 */
	private function handleReplyBroadcast($data, $remoteIp, $remotePort) {
		log::add('heatzy', 'debug', "Analyse de l'appareil découvert {$remoteIp}:{$remotePort} - " . bin2hex($data));

		$reader = new BufferReader($data);

		$did 			= $reader->nextString($reader->nextUInt16BE());
		$mac 			= bin2hex($reader->nextBuffer($reader->nextUInt16BE()));
		$wifi_soft_version = $reader->nextString($reader->nextUInt16BE());
		$product_key 	= $reader->nextString($reader->nextUInt16BE());
		$reader->nextBuffer(8); // Ignorer les 8 octets d'attributs MCU
		$apiServer 		= $reader->nextStringZero();
		$GAgent_version = $reader->nextStringZero();
		$extra 			= $reader->restAll();

		$result = [
			'ip' => $remoteIp,
			'did' => $did,
			'mac' => $mac,
			'wifi_soft_version' => $wifi_soft_version,
			'product_key' => $product_key,
			'apiServer' => $apiServer,
			'GAgent_version' => $GAgent_version,
			'extra' => $extra
		];

		log::add('heatzy', 'info', 'Appareil Gizwits découvert : ' . json_encode($result));
		return $result;
	}
}

/**
 * Lecteur binaire interne (équivalent de VarintBufferReader)
 */
class BufferReader {
	private $buffer;
	private $offset = 0;
	private $length;

	public function __construct($buffer) {
		$this->buffer = $buffer;
		$this->length = strlen($buffer);
	}

	public function nextUInt32BE() {
		if ($this->offset + 4 > $this->length) return 0;
		$val = unpack('N', substr($this->buffer, $this->offset, 4))[1];
		$this->offset += 4;
		return $val;
	}

	public function nextUInt16BE() {
		if ($this->offset + 2 > $this->length) return 0;
		$val = unpack('n', substr($this->buffer, $this->offset, 2))[1];
		$this->offset += 2;
		return $val;
	}

	public function nextInt16BE() {
		$val = $this->nextUInt16BE();
		return ($val >= 0x8000) ? $val - 0x10000 : $val;
	}

	public function nextInt8() {
		if ($this->offset + 1 > $this->length) return 0;
		$val = unpack('c', substr($this->buffer, $this->offset, 1))[1];
		$this->offset += 1;
		return $val;
	}

	public function nextVarint() {
		$value = 0;
		$shift = 0;
		while ($this->offset < $this->length) {
			$byte = ord($this->buffer[$this->offset++]);
			$value |= ($byte & 0x7F) << $shift;
			if (($byte & 0x80) === 0) {
				break;
			}
			$shift += 7;
		}
		return $value;
	}

	public function nextBuffer($len) {
		if ($len <= 0 || $this->offset >= $this->length) return '';
		$chunk = substr($this->buffer, $this->offset, $len);
		$this->offset += strlen($chunk);
		return $chunk;
	}

	public function nextString($len) {
		return $this->nextBuffer($len);
	}

	public function nextStringZero() {
		$pos = strpos($this->buffer, "\0", $this->offset);
		if ($pos === false) {
			return $this->restAll();
		}
		$str = substr($this->buffer, $this->offset, $pos - $this->offset);
		$this->offset = $pos + 1;
		return $str;
	}

	public function restAll() {
		if ($this->offset >= $this->length) return '';
		$rest = substr($this->buffer, $this->offset);
		$this->offset = $this->length;
		return $rest;
	}
}


class LocalGizwitsPassCode {
  
	/* Utilisation :
		try {
			$giz = new LocalGizwitsPassCode('192.168.1.123');
			echo 'Passcode : ' . $giz->getPasscode();
		} catch (Exception $e) {
			echo 'Erreur : ' . $e->getMessage();
		}

		Envoi :
		00 00 00 03 03 00 00 06
		Octets			Rôle
		00 00 00 03		En-tête Gizwits (version du protocole)
		03				Longueur de ce qui suit (varint) : flag + cmd + payload = 3 octets
		00				Flag
		00 06			Commande 0x0006 (demande de passcode)
		(vide)	Pas de payload

		Réponse : 00 00 00 03 0F 00 00 07 00 0A xx xx xx xx xx xx xx xx xx xx
		Octets			Rôle
		0F				Longueur : 1 + 2 + 2 + 10 = 15
		00 00 07		Flag + commande 0x0007
		00 0A			Longueur du passcode (10)
		xx…				Passcode
	*/

	const TCP_PORT = 12416;

	const CMD_PASSCODE_REQ  = 0x0006;
	const CMD_PASSCODE_RESP = 0x0007;

	private $ip;
	private $timeout;

	public function __construct(string $ip, int $timeout = 5)
	{
		if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
			throw new InvalidArgumentException("Adresse IP invalide : $ip");
		}
		$this->ip = $ip;
		$this->timeout = $timeout;
	}

	/**
		* Demande le passcode à l'appareil.
		* L'appareil doit être en mode appairage : appui sur le bouton
		* (le passcode n'est délivré que pendant ~30 s).
	*/
	public function getPasscode(): string
	{
		$sock = @stream_socket_client(
			'tcp://' . $this->ip . ':' . self::TCP_PORT,
			$errno,
			$errstr,
			$this->timeout
		);
		if ($sock === false) {
			throw new RuntimeException("Connexion impossible à {$this->ip} : $errstr ($errno)");
		}
		stream_set_timeout($sock, $this->timeout);

		try {
			fwrite($sock, $this->buildPacket(self::CMD_PASSCODE_REQ));
			[$cmd, $payload] = $this->readPacket($sock);
		} finally {
			fclose($sock);
		}

		if ($cmd !== self::CMD_PASSCODE_RESP) {
			throw new RuntimeException(sprintf('Réponse inattendue (cmd 0x%04X)', $cmd));
		}
		if (strlen($payload) < 2) {
			throw new RuntimeException('Payload passcode trop court');
		}

		$len = unpack('n', substr($payload, 0, 2))[1];
		$passcode = substr($payload, 2, $len);
		if (strlen($passcode) !== $len || $len === 0) {
			throw new RuntimeException('Passcode invalide ou vide (appareil en mode appairage ?)');
		}
		return $passcode;
	}

	/* ---------- Protocole ---------- */

	private function buildPacket(int $cmd, string $payload = ''): string
	{
		$body = "\x00" . pack('n', $cmd) . $payload; // flag + cmd + payload
		return "\x00\x00\x00\x03" . $this->encodeVarInt(strlen($body)) . $body;
	}

	private function readPacket($sock): array
	{
		$header = $this->readBytes($sock, 4);
		if ($header !== "\x00\x00\x00\x03") {
			throw new RuntimeException('En-tête Gizwits invalide');
		}

		// Longueur sur 1 à 4 octets (varint)
		$length = 0;
		for ($i = 0; $i < 4; $i++) {
			$b = ord($this->readBytes($sock, 1));
			$length |= ($b & 0x7F) << (7 * $i);
			if (!($b & 0x80)) {
				break;
			}
		}
		if ($length < 3) {
			throw new RuntimeException('Longueur de paquet invalide');
		}

		$body = $this->readBytes($sock, $length);
		$cmd = unpack('n', substr($body, 1, 2))[1]; // on saute le flag
		$payload = substr($body, 3);
		return [$cmd, $payload];
	}

	private function readBytes($sock, int $n): string
	{
		$data = '';
		while (strlen($data) < $n) {
			$chunk = fread($sock, $n - strlen($data));
			if ($chunk === false || $chunk === '') {
				$meta = stream_get_meta_data($sock);
				throw new RuntimeException(
					$meta['timed_out'] ? 'Timeout en attente de réponse' : 'Connexion fermée par l\'appareil'
				);
			}
			$data .= $chunk;
		}
		return $data;
	}

	private function encodeVarInt(int $value): string
	{
		$out = '';
		do {
			$byte = $value & 0x7F;
			$value >>= 7;
			if ($value > 0) {
				$byte |= 0x80;
			}
			$out .= chr($byte);
		} while ($value > 0);
		return $out;
	}
} //class LocalGizwitsPassCode