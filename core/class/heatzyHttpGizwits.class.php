<?php
  /**
 *
 * @brief Class HttpGizwits de communication avec le serveur Gizwits 
 *
 */
class HttpGizwits {
    /*     * *************************Attributs****************************** */
    public static $HeatzyAppId = "c70a66ff039d41b4a220e198b0fcc8b3";
    public static $UrlGizwits = "https://euapi.gizwits.com";
    
    //public static $ConnectTimeout = 30 ;
    public static $Default_Timeout = 60 ;
    public static $RecurrenceAPI = 5 ;
    
    public static $_MaxError = 200 ;
    
    public static $DebugParams = false ;
    public static $DebugExport = false ;

    /*     * ***********************Methode static*************************** */
    /**
     * @brief Fonction de connexion au serveur Gizwits
     *        cette fonction permet de récuperer le token user
     * 
     * @param $User   Adresse email de l'utilisateur
     * @param $Passwd Mot de passe d'acces au cloud
     * @param $Lang   La langue en par defaut
     * 
     * @return Un tableau associatif ou false en cas d'erreur       
     */
//class HttpGizwits
    public static function Login($User, $Passwd, $Lang='en') {
     
        if(empty($User) || empty($Passwd)){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': argument invalide');
            return false;
        }

        /// Preparation de la requete : json
        $data = json_encode( array('username' => $User, 'password' => $Passwd, 'lang' => $Lang) ) ;

        /// Parametres cUrl
        $params = array(
            CURLOPT_POST => 1,
            CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json',
                    'Accept: application/json',
                    'X-Gizwits-Application-Id: '.self::$HeatzyAppId
            ),
            CURLOPT_URL => self::$UrlGizwits."/app/login",
            CURLOPT_FRESH_CONNECT => 1,
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_FORBID_REUSE => 1,
            CURLOPT_TIMEOUT => config::byKey('Timeout_value','heatzy',self::$Default_Timeout ),
            CURLOPT_POSTFIELDS => $data
        );

        /// Initialisation de la ressources curl
        $gizwits = curl_init();
        if ($gizwits === false)
            return false;
             
        /// Configuration des options
        curl_setopt_array($gizwits, $params);
        
        /// Excute la requete
        $result = curl_exec($gizwits);

        /// Test le code retour http
        $httpcode = curl_getinfo($gizwits, CURLINFO_HTTP_CODE);

        /// Ferme la connexion
        curl_close($gizwits);

        if( $httpcode != 200 && $httpcode != 400 ){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': erreur http '.$httpcode );
            return false;
        }
        
        ///Décodage de la réponse
        $aRep = json_decode($result, true);
        if(isset($aRep['error_message'])) {
            log::add('heatzy', 'error',  __METHOD__.'(ln '.__LINE__.')'.': '.$aRep['error_code'].' '.$aRep['error_message'] . __(', detail :  ', __FILE__) .$aRep['detail_message']);
            throw new Exception(__('Gizwits erreur : ', __FILE__) . $aRep['error_code'].' '.$aRep['error_message'] . __(', detail :  ', __FILE__) .$aRep['detail_message']);
        }
        
        if( self::$DebugParams ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': params='.var_export($params, true));
        if( self::$DebugExport ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': aRep='.  var_export($aRep  , true));
        
        return $aRep;
    }
  
   /**
     * @brief Fonction qui permet de récuperer la définitio, des datapoint
     * 
     * @param $ProductKey   Type de produit
     * 
     * @return Un tableau associatif ou false en cas d'erreur
     */
//class HttpGizwits
    public static function GetProduitInfo($ProductKey ) {
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.') '.$ProductKey);

        if(empty($ProductKey)){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': argument invalide');
            return false;
        }
        
        /// Parametres cUrl
        $params = array(
            CURLOPT_HTTPHEADER => array(
                    'Accept: application/json',
                    'X-Gizwits-Application-Id: '.self::$HeatzyAppId
            ),
            CURLOPT_URL => self::$UrlGizwits.'/app/datapoint?product_key='.$ProductKey,
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_TIMEOUT => config::byKey('Timeout_value','heatzy',self::$Default_Timeout )
        );

        /// Initialisation de la ressources curl
        $gizwits = curl_init();
        if ($gizwits === false){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': curl_init KO');
            return false;
        }
             
        /// Configuration des options
        curl_setopt_array($gizwits, $params);

        /// Excute la requete
        $result = curl_exec($gizwits);

        /// Test le code retour http
        $httpcode = curl_getinfo($gizwits, CURLINFO_HTTP_CODE);

        /// Ferme la connexion
        curl_close($gizwits);

        if( $httpcode != 200 && $httpcode != 400 ){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.') '.$ProductKey.' : erreur http '.$httpcode);
            return false;
        }

        ///Décodage de la réponse
        $aRep = json_decode($result, true);
        if(isset($aRep['error_message'])) {
            throw new Exception(__('Gizwits erreur : ', __FILE__) . $aRep['error_code'].' '.$aRep['error_message'] . __(', detail :  ', __FILE__) .$aRep['detail_message']);
        }
        
        if( self::$DebugParams ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': params='.var_export($params, true));
        if( self::$DebugExport ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': aRep='.  var_export($aRep  , true));
        
        return $aRep;
    }
    
   /**
     * @brief Fonction qui permet de récuperer la définitio, des datapoint
     * 
     * @param $ProductKey   Type de produit
     * 
     * @return Un tableau associatif ou false en cas d'erreur
     */
//class HttpGizwits
    public static function ListerDataPoint( $ProductKey ) {
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.') '.$ProductKey);
        $retour = self::GetProduitInfo( $ProductKey ) ;
        
        if( $retour === false){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.') '.$ProductKey.' : GetProduitInfo KO');
            return false ;
        }
      
        //log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': '.$retour['name'] ) ;
        //log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': '.substr( json_encode($retour) , 0 , 250) ) ;
        
        if( $retour['entities'][0]['attrs'] ){
            $return = '{"name":"'.$retour['name'].'","active":false ,"attrs":[' ;
            foreach( $retour['entities'][0]['attrs'] as $attr ){
                //log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': '.$attr['display_name'] );
              
                if( $return != '{"name":"'.$retour['name'].'","active":false ,"attrs":[' )
                    $return .= ',' ;
                $return .= ' "'.$attr['display_name'].'"' ;
            } // foreach
            $return .= ']}' ;
        } // if( $retour['entities']['attrs']
        else
          log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': $retour[entities][attrs] NON TROUVE' );
      
        //log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': '.$return );
      
        return $return ;
    }
    
   /**
     * @brief Fonction qui permet de récuperer la définitio, des datapoint
     * 
     * @param $ProductKey   Type de produit
     * 
     * @return Un tableau associatif ou false en cas d'erreur
     */
//class HttpGizwits
    public static function ListerWriteFileDataPoint( $full = false ) {
        
        $tab_Devices = Synchro::LireJSON( '_Devices' ) ;
        if( $tab_Devices === false){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.') Lecture json KO' ) ;
            return false ;
        }
     
        $return = "{\n" ;
        foreach ($tab_Devices as $key => $cmd) {
            
            if($full)
                $json = json_encode(HttpGizwits::GetProduitInfo($key)) ;
            else
                $json = HttpGizwits::ListerDataPoint($key) ;
            
            if( $return == "{\n" ) $debut = ' ' ; else $debut = ','  ;
            
            if( $json != false ){
                
                $return .= $debut.'"'.$key.'" : '.$json."\n" ;
                //log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : '.$return );
            }
            else
                $return .= $debut.'"'.$key.'" : null'."\n" ;
                
            usleep(900000); // 50ms
        }
        $return .= '}' ;
         
        //log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : '.$return );
        
        if($full)
            file_put_contents(__DIR__.'/_Devices_DataPointFull.json', $return);
        else
            file_put_contents(__DIR__.'/_Devices_DataPoint.json', $return);
        
        return $return ;
    }
  
    /**
     * @brief Fonction qui permet de récuperer la liste des devices did
     * 
     * @param $UserToken   Token utilisateur d'acces au cloud
     * 
     * @return Un tableau associatif ou false en cas d'erreur
     */
//class HttpGizwits
    public static function Bindings() {

        $UserToken = config::byKey('UserToken','heatzy','');        
        if(empty($UserToken)){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Token invalide');
            return false;
        }
        
        /// Parametres cUrl
        $params = array(
            CURLOPT_HTTPHEADER => array(
                    'Accept: application/json',
                    'X-Gizwits-Application-Id: '.self::$HeatzyAppId,
                    'X-Gizwits-User-token: '.$UserToken
            ),
            CURLOPT_URL => self::$UrlGizwits.'/app/bindings?limit=20&amp;skip=0',
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_TIMEOUT => config::byKey('Timeout_value','heatzy',self::$Default_Timeout )
        );
    
        /// Initialisation de la ressources curl
        $gizwits = curl_init();
        if ($gizwits === false)
            return false;
             
        /// Configuration des options
        curl_setopt_array($gizwits, $params);

        /// Excute la requete
        $result = curl_exec($gizwits);

        /// Test le code retour http
        $httpcode = curl_getinfo($gizwits, CURLINFO_HTTP_CODE);

        /// Ferme la connexion
        curl_close($gizwits);

        if( $httpcode != 200 && $httpcode != 400 ){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': erreur http '.$httpcode );
            return false;
        }

        ///Décodage de la réponse
        $aRep = json_decode($result, true);
        if(isset($aRep['error_message'])) {
            throw new Exception(__('Gizwits erreur : ', __FILE__) . $aRep['error_code'].' '.$aRep['error_message'] . __(', detail :  ', __FILE__) .$aRep['detail_message']);
        }
        
        if( self::$DebugParams ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': params='.var_export($params, true));
        if( self::$DebugExport ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': aRep='.  var_export($aRep  , true));
        
        return $aRep;
    }
    
    /**
     * @brief Fonction qui permet de récuperer la liste taches
     *        associé a un device did
     *
     * @param $UserToken   Token utilisateur d'acces au cloud
     * @param $Did           Identifiant du module dans le cloud
     *
     * @return Un tableau associatif ou false en cas d'erreur
     */
//class HttpGizwits
    public static function GetSchedulerList($Did, $Skip = 0, $Limit = 50, $Recurrence = 0) {

        /*
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': $UserToken='.$UserToken);
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': $Did='.$Did);
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': $Skip='.$Skip);
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': $Limit='.$Limit);
        */
        
        $UserToken = config::byKey('UserToken','heatzy','');
    
        if(empty($UserToken) || empty($Did)){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': argument invalide');
            return false;
        }

        /// Parametres cUrl
        $params = array(
            CURLOPT_HTTPHEADER => array(
                    'Accept: application/json',
                    'X-Gizwits-Application-Id: '.self::$HeatzyAppId,
                    'X-Gizwits-User-token: '.$UserToken
            ),
            CURLOPT_URL => self::$UrlGizwits.'/app/devices/'.rawurlencode($Did).'/scheduler?limit='.(int)$Limit.'&skip='.(int)$Skip,
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_TIMEOUT => config::byKey('Timeout_value','heatzy',self::$Default_Timeout )
        );

        /// Initialisation de la ressources curl
        $gizwits = curl_init();
        if ($gizwits === false)
            return false;

        /// Configuration des options
        curl_setopt_array($gizwits, $params);

        /// Excute la requete
        $result = curl_exec($gizwits);

        /// Test le code retour http
        $httpcode = curl_getinfo($gizwits, CURLINFO_HTTP_CODE);

        /// Ferme la connexion
        curl_close($gizwits);

        if( $httpcode != 200 && $httpcode != 400 ){
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- erreur http '.$httpcode.' - timeout '.config::byKey('Timeout_value','heatzy',self::$Default_Timeout ).'s (Recurrence '.$Recurrence.')');
            
            if( $Recurrence < self::$RecurrenceAPI ){
                log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- On retente (Recurrence '.$Recurrence.')');
                sleep( 1 + 2 ** $Recurrence ); // tempo (augmente avec le cumul des essais - A la puissance de la recurrence)
                
                //$aRep = self::GetSchedulerList($Did, $Skip, $Limit, $Recurrence + 1) ;
                $aRep = self::GetSchedulerList($Did, $Skip, $Limit, $Recurrence+ 1) ;
                if( $aRep === false ){
                    log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- Nouvelle tentative KO (Recurrence '.$Recurrence.')');
                    return false;
                }
                log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- Nouvelle tentative OK (Recurrence '.$Recurrence.')');
            }
            else
                return false;
        }
        else{ // Le serveur a répondu
            ///Décodage de la réponse
            $aRep = json_decode($result, true);
        }
      
        log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- http OK (Recurrence '.$Recurrence.')');

        if(isset($aRep['error_message'])) {
            throw new Exception(__('DID : ', __FILE__) . $Did.' '.__('Gizwits erreur : ', __FILE__) . $aRep['error_code'].' '.$aRep['error_message'] . __(', detail :  ', __FILE__) .$aRep['detail_message']);
        }
        
        if( self::$DebugParams ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': params='.var_export($params, true));
        if( self::$DebugExport ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': aRep='.  var_export($aRep  , true));
        
        return $aRep;
    }
    /**
     * @brief Fonction qui permet de récuperer la liste taches
     *        associé a un device did
     *
     * @param $UserToken   Token utilisateur d'acces au cloud
     * @param $Did           Identifiant du module dans le cloud
     *
     * @return Un tableau associatif ou false en cas d'erreur
     */
//class HttpGizwits
    public static function GetSchedulerListFull($Dids, $Param = array() ) {
        
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')');
        
        if( empty($Dids) ){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': argument invalide - $Did='.$Dids);
            return false;
        }

        if( is_string( $Dids ) ){
            $Dids = array( $Dids ) ;
        }
    
        $Tab_Tasks = array() ;

        foreach( $Dids as $Did ){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': $Did='.$Did);
            /// Lecture des taches de ce module
            $Skip = 0;            /// Nombre d'element sauté
            $Limit = 100;         /// Limite du nombre de tache

            do {
                /// Lecture des taches par pas de $Limit
                $aTasks = HttpGizwits::GetSchedulerList($Did, $Skip, $Limit);
                if( $aTasks === false )
                    return false ;

                /// Boucle des taches
                foreach ($aTasks as $TaskNum => $aTask) {
                    $Tab_Tasks[] = $aTask ;
                }
                $Skip += count($aTasks);

            } while(!empty($aTasks) && count($aTasks) >= $Limit);
        } // foreach
        
        if( $Skip === 0 )
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.') : Aucune tâche trouvée' );
        
        return $Tab_Tasks ;
    }

    /**
     * @brief Fonction qui permet de créer une tache
     *
     * @param $UserToken   Token utilisateur d'acces au cloud
     * @param $Did           Identifiant du module dans le cloud
     * @param $Id           L'identifiant de la tache
     * @param $Param       Les parametres de la tache
     * 
     * @return l'id de la tâche ou false en cas d'erreur
     */
//class HttpGizwits
    public static function CreateScheduler($Did, $Param) {

        /*
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': $UserToken='.$UserToken);
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': $Did='.$Did);
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': $Param='.var_export($Param, true));
        */
        
        $UserToken = config::byKey('UserToken','heatzy','');
      
        if(empty($UserToken) || empty($Did) || empty($Param)){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': argument invalide');
            return false;
        }
    
        /// Preparation de la requete : json
        $data = json_encode( $Param ) ;
        
        /// Parametres cUrl
        $params = array(
            CURLOPT_POST => 1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json',
                    'Accept: application/json',
                    'X-Gizwits-Application-Id: '.self::$HeatzyAppId,
                    'X-Gizwits-User-token: '.$UserToken
            ),
            CURLOPT_URL => self::$UrlGizwits.'/app/devices/'.$Did.'/scheduler' ,
            CURLOPT_FRESH_CONNECT => 1,
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_FORBID_REUSE => 1,
            CURLOPT_TIMEOUT => config::byKey('Timeout_value','heatzy',self::$Default_Timeout ),
            CURLOPT_POSTFIELDS => $data
        );
        
        /// Initialisation de la ressources curl
        $gizwits = curl_init();
        if ($gizwits === false)
            return false;

        /// Configuration des options
        curl_setopt_array($gizwits, $params);

        /// Excute la requete
        $result = curl_exec($gizwits);

        /// Test le code retour http
        $httpcode = curl_getinfo($gizwits, CURLINFO_HTTP_CODE);

        /// Ferme la connexion
        curl_close($gizwits);

        if( $httpcode != 201 && $httpcode != 400 ){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': erreur http '.$httpcode);
            return false;
        }
        
        ///Décodage de la réponse
        $aRep = json_decode($result, true);
    
        //if(isset($aRep['error_message'])) {
        //    throw new Exception(__('Gizwits erreur : ', __FILE__) . $aRep['error_code'].' '.$aRep['error_message'] . __(', detail :  ', __FILE__) .$aRep['detail_message']);
        //}
        
        if( self::$DebugParams ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': params='.var_export($params, true));
        if( self::$DebugExport ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': aRep='.  var_export($aRep  , true));
        
        return $aRep;
    }
  
    /**
     * @brief Fonction qui permet de modifier une tache
     *
     * @param $UserToken   Token utilisateur d'acces au cloud
     * @param $Did           Identifiant du module dans le cloud
     * @param $Id           L'identifiant de la tache
     * @param $Param       Les parametres de la tache
     * 
     * @return Un tableau associatif ou false en cas d'erreur
     */
//class HttpGizwits
    public static function UpdateScheduler($Did, $Id, $Param, $Recurrence = 0) {

        /*
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': $UserToken='.$UserToken);
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': $Did='.$Did);
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': $Id='.$Id);
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': $Param='.var_export($Param, true));
        */

        $UserToken = config::byKey('UserToken','heatzy','');
        
        if(empty($UserToken) || empty($Did) || empty($Id) || empty($Param)){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': argument invalide');
            return false;
        }
    
        /// Preparation de la requete : json
        $data = json_encode( $Param ) ;

        /// Parametres cUrl
        $params = array(
            CURLOPT_POST => 1,
            CURLOPT_CUSTOMREQUEST => 'PUT',
            CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json',
                    'Accept: application/json',
                    'X-Gizwits-Application-Id: '.self::$HeatzyAppId,
                    'X-Gizwits-User-token: '.$UserToken
            ),
            CURLOPT_URL => self::$UrlGizwits.'/app/devices/'.$Did.'/scheduler/'.$Id,
            CURLOPT_FRESH_CONNECT => 1,
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_FORBID_REUSE => 1,
            CURLOPT_TIMEOUT => config::byKey('Timeout_value','heatzy',self::$Default_Timeout ),
            CURLOPT_POSTFIELDS => $data
        );
        
        /// Initialisation de la ressources curl
        $gizwits = curl_init();
        if ($gizwits === false)
            return false;

        /// Configuration des options
        curl_setopt_array($gizwits, $params);

        /// Excute la requete
        $result = curl_exec($gizwits);

        /// Test le code retour http
        $httpcode = curl_getinfo($gizwits, CURLINFO_HTTP_CODE);

        /// Ferme la connexion
        curl_close($gizwits);

        if( $httpcode != 200 && $httpcode != 400 ){
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- erreur http '.$httpcode.' - timeout '.config::byKey('Timeout_value','heatzy',self::$Default_Timeout ).'s (Recurrence '.$Recurrence.')');
            
            if( $Recurrence < self::$RecurrenceAPI ){
                log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- On retente (Recurrence '.$Recurrence.')');
                sleep( 1 + 2 ** $Recurrence ); // tempo (augmente avec le cumul des essais - A la puissance de la recurrence)
                
                //$aRep = self::UpdateScheduler($Did, $Id, $Param, $Recurrence + 1) ;
                $aRep = self::UpdateScheduler($Did, $Id, $Param, $Recurrence + 1) ;
                if( $aRep === false ){
                    log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- Nouvelle tentative KO (Recurrence '.$Recurrence.')');
                    return false;
                }
                log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- Nouvelle tentative OK (Recurrence '.$Recurrence.')');
            }
            else
                return false;
        }
        else{ // Le serveur a répondu
            ///Décodage de la réponse
            $aRep = json_decode($result, true);
        }
      
        log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- http OK (Recurrence '.$Recurrence.')');
    
        if(isset($aRep['error_message'])) {
            throw new Exception(__('Gizwits erreur : ', __FILE__) . $aRep['error_code'].' '.$aRep['error_message'] . __(', detail :  ', __FILE__) .$aRep['detail_message']);
        }
        
        if( self::$DebugParams ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': params='.var_export($params, true));
        if( self::$DebugExport ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': aRep='.  var_export($aRep  , true));
        
        return $aRep;
    }
  
    /**
     * @brief Fonction qui permet de supprimer une tache
     *
     * @param $UserToken   Token utilisateur d'acces au cloud
     * @param $Did           Identifiant du module dans le cloud
     * @param $Id           L'identifiant de la tache
     * 
     * @return true ou false en cas d'erreur
     */
//class HttpGizwits
    public static function DeleteScheduler($Did, $Id, $Recurrence = 0 ) {
    
        /*
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': $UserToken='.$UserToken);
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': $Did='.$Did);
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': $Id='.$Id);
        */
        
        $UserToken = config::byKey('UserToken','heatzy','');
    
        if(empty($UserToken) || empty($Did) || empty($Id) ){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': argument invalide');
            return false;
        }
        
        /// Parametres cUrl
        $params = array(
            CURLOPT_POST => 1,
            CURLOPT_CUSTOMREQUEST => 'DELETE',
            CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json',
                    'Accept: application/json',
                    'X-Gizwits-Application-Id: '.self::$HeatzyAppId,
                    'X-Gizwits-User-token: '.$UserToken
            ),
            CURLOPT_URL => self::$UrlGizwits.'/app/devices/'.$Did.'/scheduler/'.$Id,
            CURLOPT_FRESH_CONNECT => 1,
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_FORBID_REUSE => 1,
            CURLOPT_TIMEOUT => config::byKey('Timeout_value','heatzy',self::$Default_Timeout ),
        );
        
        /// Initialisation de la ressources curl
        $gizwits = curl_init();
        if ($gizwits === false)
            return false;

        /// Configuration des options
        curl_setopt_array($gizwits, $params);

        /// Excute la requete
        $result = curl_exec($gizwits);

        /// Test le code retour http
        $httpcode = curl_getinfo($gizwits, CURLINFO_HTTP_CODE);

        /// Ferme la connexion
        curl_close($gizwits);

        if( $httpcode != 200 && $httpcode != 400 ){
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- erreur http '.$httpcode.' - timeout '.config::byKey('Timeout_value','heatzy',self::$Default_Timeout ).'s (Recurrence '.$Recurrence.')');
            
            if( $Recurrence < self::$RecurrenceAPI ){
                log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- On retente (Recurrence '.$Recurrence.')');
                sleep( 1 + 2 ** $Recurrence ); // tempo (augmente avec le cumul des essais - A la puissance de la recurrence)
                
                //$aRep = self::DeleteScheduler($UserToken, $Did, $Id, $Recurrence + 1) ;
                $aRep = self::DeleteScheduler($UserToken, $Did, $Id, $Recurrence + 1) ;
                if( $aRep === false ){
                    log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- Nouvelle tentative KO (Recurrence '.$Recurrence.')');
                    return false;
                }
                log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- Nouvelle tentative OK (Recurrence '.$Recurrence.')');
            }
            else
                return false;
        }
        else{ // Le serveur a répondu
            ///Décodage de la réponse
            $aRep = json_decode($result, true);
        }
        log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- http OK (Recurrence '.$Recurrence.')');
        
    
        if(isset($aRep['error_message'])) {
            throw new Exception(__('Gizwits erreur : ', __FILE__) . $aRep['error_code'].' '.$aRep['error_message'] . __(', detail :  ', __FILE__) .$aRep['detail_message']);
        }
        
        if( self::$DebugParams ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': params='.var_export($params, true));
        if( self::$DebugExport ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': aRep='.  var_export($aRep  , true));
        
        return true ;
    }
  
    /**
     * @brief Fonction qui permet de modifier les informations d'accroche
     * 
     * @param $UserToken   Token utilisateur d'acces au cloud
     * @param $Did         Identifiant du module dans le cloud
     * @param $DevAlias       Nouvel alias
     * 
     * @return ou false en cas d'erreur
     */
//class HttpGizwits
    public static function SetBindingInformation($Did, $DevAlias) {
        
        $UserToken = config::byKey('UserToken','heatzy','');
    
        if(empty($UserToken) || empty($Did) || empty($DevAlias)){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': argument invalide');
            return false;
        }

        /// Preparation de la requete : json
        $data = json_encode( array('dev_alias' => $DevAlias ) ) ;
        
        /// Parametres cUrl
        $params = array(
            CURLOPT_POST => 1,
            CURLOPT_CUSTOMREQUEST => 'PUT',
            CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json',
                    'Accept: application/json',
                    'X-Gizwits-Application-Id: '.self::$HeatzyAppId,
                    'X-Gizwits-User-token: '.$UserToken
            ),
            CURLOPT_URL => self::$UrlGizwits.'/app/bindings/'.$Did,
            CURLOPT_FRESH_CONNECT => 1,
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_FORBID_REUSE => 1,
            CURLOPT_TIMEOUT => config::byKey('Timeout_value','heatzy',self::$Default_Timeout ),
            CURLOPT_POSTFIELDS => $data
        );
        
        /// Initialisation de la ressources curl
        $gizwits = curl_init();
        if ($gizwits === false)
            return false;

        /// Configuration des options
        curl_setopt_array($gizwits, $params);

        /// Excute la requete
        $result = curl_exec($gizwits);

        /// Test le code retour http
        $httpcode = curl_getinfo($gizwits, CURLINFO_HTTP_CODE);

        /// Ferme la connexion
        curl_close($gizwits);

        if( $httpcode != 200 && $httpcode != 400 ){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': erreur http '.$httpcode);
            return false;
        }

        ///Décodage de la réponse
        $aRep = json_decode($result, true);
        if(isset($aRep['error_message'])) {
            throw new Exception(__('Gizwits erreur : ', __FILE__) . $aRep['error_code'].' '.$aRep['error_message'] . __(', detail :  ', __FILE__) .$aRep['detail_message']);
        }
        
        if( self::$DebugParams ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': params='.var_export($params, true));
        if( self::$DebugExport ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': aRep='.  var_export($aRep  , true));
        
        return $aRep;
    }
    
    /**
     * @brief Fonction qui permet de positionner le status du device did
     * 
     * @param $UserToken   Token utilisateur d'acces au cloud
     * @param $Did         Identifiant du module dans le cloud
     * @param $Consigne           La consigne
     * 
     * @return Un tableau vide ou false en cas d'erreur
     */
//class HttpGizwits
    public static function SetConsigne($Did, $Consigne, $Recurrence = 0) {
        
        $UserToken = config::byKey('UserToken','heatzy','');
      
        if(empty($UserToken) || empty($Did) || empty($Consigne)){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': argument invalide');
            return false;
        }

        /// Preparation de la requete : json
        $data = json_encode( $Consigne ) ;

        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'-'.var_export($data, true).' (Recurrence '.$Recurrence.')');
        
        /// Parametres cUrl
        $params = array(
            CURLOPT_POST => 1,
            CURLOPT_HTTPHEADER => array(
                    'Accept: application/json',
                    'X-Gizwits-Application-Id: '.self::$HeatzyAppId,
                    'X-Gizwits-User-token: '.$UserToken
            ),
            CURLOPT_URL => self::$UrlGizwits.'/app/control/'.$Did,
            CURLOPT_FRESH_CONNECT => 1,
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_FORBID_REUSE => 1,
            //CURLOPT_CONNECTTIMEOUT => self::$ConnectTimeout,
            CURLOPT_TIMEOUT => config::byKey('Timeout_value','heatzy', self::$Default_Timeout ),
            CURLOPT_POSTFIELDS => $data
        );

        /// Initialisation de la ressources curl
        $gizwits = curl_init();
        if ($gizwits === false)
          return false;

        /// Configuration des options
        curl_setopt_array($gizwits, $params);
    
        /// Excute la requete
        $result = curl_exec($gizwits);
    
        /// Test le code retour http
        $httpcode = curl_getinfo($gizwits, CURLINFO_HTTP_CODE);

        /// Ferme la connexion
        curl_close($gizwits);

        if( $httpcode != 200 && $httpcode != 400 ){ // Si erreur technique
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- erreur http '.$httpcode.' - timeout '.config::byKey('Timeout_value','heatzy',self::$Default_Timeout ).'s (Recurrence '.$Recurrence.')');
            
            if( $Recurrence < self::$RecurrenceAPI ){
                log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- On retente (Recurrence '.$Recurrence.')');
                sleep( 1 + 2 ** $Recurrence ); // tempo (augmente avec le cumul des essais - A la puissance de la recurrence)
                
                //$aRep = self::SetConsigne($UserToken, $Did, $Consigne , $Recurrence + 1) ;
                $aRep = self::SetConsigne( $Did, $Consigne , $Recurrence + 1) ;
                if( $aRep === false ){
                    log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- Nouvelle tentative KO (Recurrence '.$Recurrence.')');
                    return false;
                }
                log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- Nouvelle tentative OK (Recurrence '.$Recurrence.')');
            }
            else
                return false; // Retour KO si trop de tentative récursive
        }
        else{ // Le serveur a répondu
            $aRep = json_decode($result, true);
            if( $aRep['error_code'] == '9004' || $aRep['error_code'] == '9006' ) {
                log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': error_code '.$aRep['error_code'].' (Recurrence '.$Recurrence.')');
                
                if( $Recurrence < self::$RecurrenceAPI ){
                    // erreur token invalide, alors on va en chercher un nouveau
                    log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- On retente (Recurrence '.$Recurrence.')');
                    
                    if( heatzy::Login() ){
                        $UserToken = config::byKey('UserToken','heatzy','none'); // Je récupère le nouveau token
                        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Login() OK - Nouveau Token ('.$UserToken.') (Recurrence '.$Recurrence.')');
                        
                        //$aRep = self::SetConsigne($UserToken, $Did, $Consigne, $Recurrence + 1) ;
                        $aRep = self::SetConsigne( $Did, $Consigne, $Recurrence + 1) ;
                        if( $aRep === false ){
                            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- Nouvelle tentative KO (Recurrence '.$Recurrence.')');
                            return false;
                        }
                        log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- Nouvelle tentative OK (Recurrence '.$Recurrence.')');
                    }
                    else{
                        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Login() KO'.$Recurrence.')');
                        return false;
                    }
                }
                else
                    return false; // Retour KO si trop de tentative récursive
            }
            else{
                /// Réponse OK - Décodage de la réponse
                $aRep = json_decode($result, true);
            }
        }
        
        $eqLogic = eqLogic::byLogicalId( $Did , 'heatzy', false);
        if( is_object($eqLogic) ) {
            $eqLogic->setConfiguration('lastCommunication_cloud', date('Y-m-d H:i:s') );
        }
        
        log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- http OK (Recurrence '.$Recurrence.')');
        
        if( self::$DebugParams ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': params='.var_export($params, true));
        if( self::$DebugExport ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': aRep='.  var_export($aRep  , true));
        
        return $aRep;
    }
    
    /**
     * @brief Fonction qui permet de récuperer le dernier status du device did
     * 
     * @param $Did         Identifiant du module dans le cloud
     * 
     * @return Un tableau associatif ou false en cas d'erreur
     */
//class HttpGizwits
    public static function GetConsigne($Did, $Recurrence = 0 ) {
              
        $UserToken = config::byKey('UserToken','heatzy','');
      
        if(empty($Did) || empty($UserToken)){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': argument invalide');
            return false;
        }
              
        /// Parametres cUrl
        $params = array(
            CURLOPT_HTTPHEADER => array(
                'Accept: application/json',
                'X-Gizwits-Application-Id: '.self::$HeatzyAppId,
                'X-Gizwits-User-token: '.$UserToken
            ),
            CURLOPT_URL => self::$UrlGizwits.'/app/devdata/'.$Did.'/latest',
            CURLOPT_RETURNTRANSFER => 1,
            //CURLOPT_CONNECTTIMEOUT => self::$ConnectTimeout,
            CURLOPT_TIMEOUT => config::byKey('Timeout_value','heatzy', self::$Default_Timeout )
        );
        /// Initialisation de la ressources curl
        $gizwits = curl_init();
        if ($gizwits === false)
            return false;
        /// Configuration des options
        curl_setopt_array($gizwits, $params);
        
        /// Excute la requete
        $result = curl_exec($gizwits);
      
        /// Test le code retour http
        $httpcode = curl_getinfo($gizwits, CURLINFO_HTTP_CODE);

        /// Ferme la connexion
        curl_close($gizwits);

        if( $httpcode != 200 && $httpcode != 400 ){
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- erreur http '.$httpcode.' - timeout '.config::byKey('Timeout_value','heatzy',self::$Default_Timeout ).'s (Recurrence '.$Recurrence.')');
            
            if( $Recurrence < self::$RecurrenceAPI ){
                log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- On retente (Recurrence '.$Recurrence.')');
                sleep( 1 + 2 ** $Recurrence ); // tempo (augmente avec le cumul des essais - A la puissance de la recurrence)
                
                //$aRep = self::GetConsigne($UserToken, $Did , $Recurrence + 1) ;
                $aRep = self::GetConsigne( $Did , $Recurrence + 1) ;
                if( $aRep === false ){
                    log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- Nouvelle tentative KO (Recurrence '.$Recurrence.')');
                    return false;
                }
                log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- Nouvelle tentative OK (Recurrence '.$Recurrence.')');
            }
            else
                return false;
        }
        else{ // Le serveur a répondu
            $aRep = json_decode($result, true);
            if( $aRep['error_code'] == '9004' || $aRep['error_code'] == '9006' ) {
                log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': error_code '.$aRep['error_code'].' (Recurrence '.$Recurrence.')');
                
                if( $Recurrence < self::$RecurrenceAPI ){
                    // erreur token invalide, alors on va en chercher un nouveau
                    log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- On retente (Recurrence '.$Recurrence.')');
                    
                    if( heatzy::Login() ){
                        $UserToken = config::byKey('UserToken','heatzy','none'); // Je récupère le nouveau token
                        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Login() OK - Nouveau Token ('.$UserToken.') (Recurrence '.$Recurrence.')');
                        
                        //$aRep = self::GetConsigne($UserToken, $Did , $Recurrence + 1) ;
                        $aRep = self::GetConsigne( $Did , $Recurrence + 1) ;
                        if( $aRep === false ){
                            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- Nouvelle tentative KO (Recurrence '.$Recurrence.')');
                            return false;
                        }
                        log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- Nouvelle tentative OK (Recurrence '.$Recurrence.')');
                    }
                    else{
                        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Login() KO'.$Recurrence.')');
                        return false;
                    }
                }
                else
                    return false; // Retour KO si trop de tentative récursive
            }
            else{
                /// Réponse OK - Décodage de la réponse
                $aRep = json_decode($result, true);
            }
        }
        
        $eqLogic = eqLogic::byLogicalId( $Did , 'heatzy', false);
        if( is_object($eqLogic) ) {
            $eqLogic->setConfiguration('lastCommunication_cloud', date('Y-m-d H:i:s') );
        }
      
        log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- http OK (Recurrence '.$Recurrence.')');
        
        if( self::$DebugParams ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': params='.var_export($params, true));
        if( self::$DebugExport ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': aRep='.  var_export($aRep  , true));
        
        return $aRep;
    }
    
    /**
     * @brief Fonction qui permet de récuperer les groupes de modules
     * 
     * @return Un tableau associatif ou false en cas d'erreur
     */
//class HttpGizwits
    public static function GetGroups() {
              
        $UserToken = config::byKey('UserToken','heatzy','');
              
        /// Parametres cUrl
        $params = array(
            CURLOPT_HTTPHEADER => array(
                'Accept: application/json',
                'X-Gizwits-Application-Id: '.self::$HeatzyAppId,
                'X-Gizwits-User-token: '.$UserToken
            ),
            CURLOPT_URL => self::$UrlGizwits.'/app/group',
            CURLOPT_RETURNTRANSFER => 1,
            //CURLOPT_CONNECTTIMEOUT => self::$ConnectTimeout,
            CURLOPT_TIMEOUT => config::byKey('Timeout_value','heatzy', self::$Default_Timeout )
        );
        /// Initialisation de la ressources curl
        $gizwits = curl_init();
        if ($gizwits === false)
            return false;
        /// Configuration des options
        curl_setopt_array($gizwits, $params);
        
        /// Excute la requete
        $result = curl_exec($gizwits);
      
        /// Test le code retour http
        $httpcode = curl_getinfo($gizwits, CURLINFO_HTTP_CODE);

        /// Ferme la connexion
        curl_close($gizwits);

        if( $httpcode != 200 && $httpcode != 400 ){
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- erreur http '.$httpcode.' - timeout '.config::byKey('Timeout_value','heatzy',self::$Default_Timeout ).'s (Recurrence '.$Recurrence.')');
            return false ;
        }
        
        $aRep = json_decode($result, true);
        
        if( self::$DebugParams ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': params='.var_export($params, true));
        if( self::$DebugExport ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': aRep='.  var_export($aRep  , true));
        
        return $aRep;
    }
    
    
    /**
     * @brief Fonction qui permet de récuperer les did d'un groupe
     * 
     * @return Un tableau associatif ou false en cas d'erreur
     */
//class HttpGizwits
    public static function GetDidByGroup( $group ) {
              
        $UserToken = config::byKey('UserToken','heatzy','');
      
        if(empty($group) || empty($UserToken)){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': argument invalide');
            return false;
        }
              
        /// Parametres cUrl
        $params = array(
            CURLOPT_HTTPHEADER => array(
                'Accept: application/json',
                'X-Gizwits-Application-Id: '.self::$HeatzyAppId,
                'X-Gizwits-User-token: '.$UserToken
            ),
            CURLOPT_URL => self::$UrlGizwits.'/app/group/'.$group.'/devices',
            CURLOPT_RETURNTRANSFER => 1,
            //CURLOPT_CONNECTTIMEOUT => self::$ConnectTimeout,
            CURLOPT_TIMEOUT => config::byKey('Timeout_value','heatzy', self::$Default_Timeout )
        );
        /// Initialisation de la ressources curl
        $gizwits = curl_init();
        if ($gizwits === false)
            return false;
        /// Configuration des options
        curl_setopt_array($gizwits, $params);
        
        /// Excute la requete
        $result = curl_exec($gizwits);
      
        /// Test le code retour http
        $httpcode = curl_getinfo($gizwits, CURLINFO_HTTP_CODE);

        /// Ferme la connexion
        curl_close($gizwits);

        if( $httpcode != 200 && $httpcode != 400 ){
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.':'.$Did.'- erreur http '.$httpcode.' - timeout '.config::byKey('Timeout_value','heatzy',self::$Default_Timeout ).'s (Recurrence '.$Recurrence.')');
            return false ;
        }
        
        $aRep = json_decode($result, true);
        
        if( self::$DebugParams ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': params='.var_export($params, true));
        if( self::$DebugExport ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': aRep='.  var_export($aRep  , true));
        
        return $aRep;
    }
    
    /*****/
    /**
     * @brief Fonction qui permet de récuperer le detail du devbice
     *
     * @param $Did         Identifiant du module dans le cloud
     *
     * @return Un tableau associatif ou false en cas d'erreur
     */
//class HttpGizwits
    public static function GetDeviceDetails($UserToken, $Did) {
    
        if(empty($Did)){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': argument invalide');
            return false;
        }
    
        /// Parametres cUrl
        $params = array(
            CURLOPT_HTTPHEADER => array(
                'Accept: application/json',
                'X-Gizwits-Application-Id: '.self::$HeatzyAppId,
                'X-Gizwits-User-token: '.$UserToken
            ),
            CURLOPT_URL => self::$UrlGizwits.'/app/devices/'.$Did,
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_TIMEOUT => config::byKey('Timeout_value','heatzy',self::$Default_Timeout )
        );
        
        /// Initialisation de la ressources curl
        $gizwits = curl_init();
        if ($gizwits === false)
            return false;
        
        /// Configuration des options
        curl_setopt_array($gizwits, $params);

        /// Excute la requete
        $result = curl_exec($gizwits);

        /// Test le code retour http
        $httpcode = curl_getinfo($gizwits, CURLINFO_HTTP_CODE);

        /// Ferme la connexion
        curl_close($gizwits);

        if( $httpcode != 200 && $httpcode != 400 ){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': erreur http '.$httpcode);
            return false;
        }
        
        /// Décodage de la réponse
        $aRep = json_decode($result, true);
        
        if( self::$DebugParams ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': params='.var_export($params, true));
        if( self::$DebugExport ) log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': aRep='.  var_export($aRep  , true));
        
        return $aRep;
    }
  
  
  //class HttpGizwits
    public static function SetStatsHeatzy( $data , $type = 'insert' ) {

        //log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.': $data='.$data );
        /// Parametres cUrl
        $params = array(
            CURLOPT_POST => 1,
            CURLOPT_HTTPHEADER => array(
                    'Accept: application/json'
            ),
            CURLOPT_URL => 'http://bodbod.whf.bz/'.$type.'.php',
          	//CURLOPT_URL => 'http://192.168.3.118/'.$type.'.php',
            CURLOPT_FRESH_CONNECT => 1,
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_FORBID_REUSE => 1,
            //CURLOPT_CONNECTTIMEOUT => self::$ConnectTimeout,
            CURLOPT_TIMEOUT => 100,
            CURLOPT_POSTFIELDS => $data,
        );

        /// Initialisation de la ressources curl
        $gizwits = curl_init();
        if ($gizwits === false)
          return false;

        /// Configuration des options
        curl_setopt_array($gizwits, $params);
    
        /// Excute la requete
        $result = curl_exec($gizwits);
    
        /// Test le code retour http
        $httpcode = curl_getinfo($gizwits, CURLINFO_HTTP_CODE);

        /// Ferme la connexion
        curl_close($gizwits);

        if( $httpcode != 200 ){ // Si erreur technique
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.': erreur http '.$httpcode.' - timeout '.self::$Default_Timeout.' $result='.$result );
        }
        else{ // Le serveur a répondu
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.': $httpcode='.$httpcode );
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.': $result='.$result );
        }
        
        return $result ;
    }
  
}