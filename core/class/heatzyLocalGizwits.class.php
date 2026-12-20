<?php
  /**
 *
 * @brief Class LocalGizwits de communication avec le serveur Gizwits 
 *
 */
  
  
class LocalGizwits {
	
	const TCP_PORT = 12416;
  
  	public static function Cherche() {
		log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.'...');

		try {
			$discovery = new LocalGizwitsDiscover('0.0.0.0', 8 );
			$foundDevices = $discovery->discover();

			$return['new'] = 0 ;
			$return['update'] = 0 ;

			//log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : '.var_export( $foundDevices , true) );
			foreach ($foundDevices as $device) {
				log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : '.$device['did'].'-'.$device['ip'].'-'.$device['mac'].'-'.$device['GAgent_version'] );

				try {
					$giz = new LocalGizwitsPassCode( $device['ip'] );
					$passcode = $giz->getPasscode() ;
					log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.'passcode : '.$passcode );
				} catch (Exception $e) {
					$passcode = null ;
					log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.'Erreur : '.$e->getMessage() );
				}
				
				$device['passcode'] = $passcode ;
				$device['date_ip']  = date( "Y-m-d H:i:s" ) ;
				$device['is_online_local']  = true ;
				$device['local_alias']  = 'Local '.$device['mac'] ;
				//$device['is_disabled']  = false ;

				
				if( $passcode != null  ){
					$retour = heatzy::Create_eqLogic( $device ) ;
					$return['new']    +=  $retour['new'] ;
					$return['update'] +=  $retour['update'] ;
				}
				
			} // foreach ($foundDevices
		} catch (Exception $e) {
			log::add('heatzy', 'error', 'Erreur lors du scan : ' . $e->getMessage());
		}
		
		return $return ;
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
		$loginPacket = hex2bin('00000003') . chr($pktLen) . hex2bin('000008') . pack('n', $passLen) . $passcode;
		//self::Affiche_trame( $loginPacket ) ;    

		fwrite($socket, $loginPacket);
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
		if (strlen($loginAck) != 9 || substr( $loginAck , 0 , 8 )  != hex2bin('0000000304000009') || ord($loginAck[8]) !== 0x00) {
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
		
		if (is_object($eqLogic)) {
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
		fwrite($socket, hex2bin('000000030400009002') );
		usleep(50000); // 50ms
		/*
			Le module répond avec la commande 00 91 (de mémoire) :
			00 00 00 03 | len | 00 | 00 91 | 03 | <données des datapoints>
			
			00 91 : réponse à la requête 00 90.
			03 : action « réponse de lecture » (read response).
			Ensuite viennent les valeurs des datapoints, dont le format dépend du produit (Pilote, Glow, Pilote Pro, Flam, etc.),
			car chaque modèle a sa propre définition de datapoints (mode, consigne confort et éco, température, verrouillage, timer, etc.).
		*/
		$retour = fread($socket, 256);
		log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : Retour brut - LongMess '.strlen($retour).'- Message:'.bin2hex($retour) );
		
		if( substr( bin2hex($retour) , 0 , 2*8 ) == '0000000364000091' ){
			$message_attrs = substr( $retour , 9 , 96 ) ;
			$mode = ord($message_attrs[0]) ;
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : $mode='.$mode.' - LongMess '.strlen($message_attrs).'- Message:'.bin2hex($message_attrs) );
			return $message_attrs ;
		}
		else{
			log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : Début de réponse KO '.substr( bin2hex($retour) , 0 , 8 ) );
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
		fwrite($socket, hex2bin('00000003740000930000000201000000000000000000000001').$DataPoints );
		$retour = fread($socket, 512);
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
		$socket = null ;
		$message = self::getDataPoints($socket , $did) ;
		log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : message getconsigne ('.bin2hex($message) );
		fclose($socket);
		return $message ;
	}
	
	public static function setConsignes($did, $mode) {
		log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')' );
		$socket = null ;
		
		$message = self::getDataPoints($socket , $did ) ;
		
		// Remplace le mode en début de message 
		$message[0] = chr(((ord($message[0]) & ~0x07) | $mode) & 0xFF);
		
		$retour = self::setDataPoints($socket, $did, $message) ;
		fclose($socket);
		return true ;
	}
} //class LocalGizwits
  
/**
 * Pilotage local (LAN) des modules Heatzy - protocole Gizwits.
 *  - Découverte : broadcast UDP sur le port 2415 (réponses en unicast)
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

		while ((time() - $startTime) <= $this->timeout) {
			$buffer = '';
			$remoteIp = '';
			$remotePort = 0;

			$bytes = @socket_recvfrom($socket, $buffer, 2048, 0, $remoteIp, $remotePort);
			if ($bytes === false || $bytes === 0) {
				break; // Expiration du délai d'attente (timeout)
			}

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