<?php
  
class Synchro {
     /* @brief Fonction générique qui permet de lire un JSON
     *        
     * @return : false ou résultat sous forme de tableau
     */
//class Synchro
    public static function LireJSON( $json_name , $format = 'tab' ) {
        $json = file_get_contents(__DIR__.'/'.$json_name.'.json') ;
        if( $json ) {
            $tab = json_decode( $json , true );
            if( !$tab ){
                log::add('heatzy', 'error',  __METHOD__.'(ln '.__LINE__.') JSON invalide - Problème decode '.$json_name.'.json' ) ;
                return false ;
            }
        }
        else{
            log::add('heatzy', 'error',  __METHOD__.'(ln '.__LINE__.') Problème lecture '.$json_name.'.json' ) ;
            return false ;
        }        
        
        switch( $format ){
            case 'tab':
                return $tab ;
                break;
            case 'json':
                return $json ;
                break;
            default :
                log::add('heatzy', 'error',  __METHOD__.'(ln '.__LINE__.')'.' : Type de format de sortie inconnu ('.$format.')');
                break;
        } // switch

        return false ;
    }

    /**
     * @brief Fonction qui permet de synchroniser les modules heatzy avec le compte
     *        
     * @return false en cas d'erreur le nombre de modules synchroniser       
     */
//class Synchro
    public static function SynchronizeHeatzy( $force = false ) {
            
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.' : $force='.$force);

        $return['new']    = 0 ;
        $return['update'] = 0 ;
        $return['delete'] = 0 ;
      
        if( !cache::exist('Heatzy_Synchronize') ) cache::set( 'Heatzy_Synchronize' , 1) ;
        cache::set( 'Heatzy_Synchronize' , strtotime(date("Y-m-d H:i:s")) ) ;
      
        //************************************************************************************************************
        // Recherche sur le compte cloud (heatzy)
        //************************************************************************************************************
        log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' ******** Recherche sur le compte cloud (heatzy) ********');
        $aSearchDid_Cloud = [] ; //Va stocker les DID trouvé (pour vérifier ceux qui ont disparus)
        //$Activate_Cloud = false ;
        $Activate_cloud = config::byKey('Activate_cloud','heatzy',false) ;
        if( $Activate_cloud ){

            /// Login + creation du cron
            if( heatzy::Login() === false ){
                log::add('heatzy', 'warning',  __METHOD__.'(ln '.__LINE__.')'.' : heatzy::Login - impossible de se connecter à : '.HttpGizwits::$UrlGizwits);
            }
            else{
                /// Bindings
                $aDevices = HttpGizwits::Bindings();
              
                if($aDevices === false) {
                    log::add('heatzy', 'warning',  __METHOD__.'(ln '.__LINE__.')'.' : HttpGizwits::Bindings - impossible de se connecter à : '.HttpGizwits::$UrlGizwits);
                }
                else{
                    log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' '.count($aDevices['devices']).'  module(s) trouvé');
                    //log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' $aDevice :'.var_export($aDevices, true));
                  
                    foreach ($aDevices['devices'] as $DeviceNum => $aDevice) {
                        $aSearchDid_Cloud[] = $aDevice['did'] ;
                       
                        $retour = heatzy::Create_eqLogic( $aDevice , 'cloud' ) ;
                     
                        $return['new']    +=  $retour['new'] ;
                        $return['update'] +=  $retour['update'] ;
                        
                        $eqLogic = $retour['eqLogic'] ;
                        $eqLogic->setConfiguration('lastCommunication_cloud', date('Y-m-d H:i:s') );
                        
                        // mise à jour du did
                        if ($eqLogic->getIsEnable() == 1 && $eqLogic->getStatus('timeout') == 0 ) {
                            // Ne pas faire si timeout (car l'update va remettre reinit le timeout)
                            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.') '.$eqLogic->getName().' - updateHeatzyDid');
                            $eqLogic->updateHeatzyDid( null , $force );
                        }
                      
                    } // foreach
                    
                    //log::add('heatzy', 'info', 'Synchronistation de '. count($aDevices ['devices']).' module(s) Heatzy');
                    if( $return['new'] > 0)
                        log::add('heatzy', 'info', $return['new'].' module(s) Heatzy ajouté(s) - '.count($aDevices ['devices']).'  module(s) Heatzy rattaché(s) au compte');
                    log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' '.$return['new'].' module(s) Heatzy ajouté(s) - '.count($aDevices ['devices']).'  module(s) Heatzy rattaché(s) au compte');
                    //message::add("Heatzy", 'Synchronistation de '. count($aDevices ['devices']).' module(s) Heatzy');
                } //if($aDevices === false) {
            } //if( heatzy::Login() === false ){
        }
        else
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.') '.'Recheche cloud désactivée');
        
        
        //************************************************************************************************************
        // Recherche sur le réseau local
        //************************************************************************************************************
        log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' ******** Recherche sur le réseau local ********');
        //$Activate_Local = true ;
        $Activate_local = config::byKey('Active_local','heatzy',false) ;
        $aSearchDid_Local = [] ; //Va stocker les DID trouvé (pour vérifier ceux qui ont disparus)
        if( $Activate_local ){
            
            $aDevices = heatzy::sendToNodeDaemon(array('cmd' => 'discover'), true , 10); // attend le résultat
            
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' '.count($aDevices['devices']).'  module(s) trouvé');
            
            /* PHP
                        'ip' => $remoteIp,
                'did' => $did,
                'mac' => $mac,
                'wifi_soft_version' => $wifi_soft_version,
                'product_key' => $product_key,
                'apiServer' => $apiServer,
                'GAgent_version' => $GAgent_version,
                'extra' => $extra
            */
            
            /* NodeJS
                array (
                'ip' => '192.168.3.152',
                'id' => 'eMrZEcpBjtCexaBbia8QVs',
                'data1' => '8caab5c02707',
                'data2' => '04020848',
                'data3' => 'b9a67b6ce24b437d9794103fd317e627',
                'apiServer' => 'euapi.gizwits.com:80',
                'version' => '4.1.2',
                'data4' => '03030048',
                'product' => NULL,
                ),
            
            */
            
            //log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : '.var_export( $aDevices , true) );
            foreach ($aDevices['devices'] as $aDevice) {
                //log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': $aDevice='.var_export( $aDevice , true ) );
                //log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' : '.$aDevice['did'].'-'.$aDevice['ip'].'-'.$aDevice['mac'].'-'.$aDevice['GAgent_version'] );
                
                $aDevice['did'] = $aDevice['id'] ;
                $aDevice['mac'] = $aDevice['data1'] ;
                $aDevice['wifi_soft_version'] = $aDevice['data2'] ;
                $aDevice['product_key'] = $aDevice['data3'] ;
                
                $aSearchDid_Local[] = $aDevice['did'] ;
                
                $aDevice['passcode'] = 'XXXXXXXX' ;
                $aDevice['date_ip']  = date( "Y-m-d H:i:s" ) ;
                $aDevice['is_online_local']  = true ;
                $aDevice['local_alias']  = 'Local '.$aDevice['mac'] ;
                //$aDevice['is_disabled']  = false ;
                
                $retour = heatzy::Create_eqLogic( $aDevice , 'local' ) ;
                if( $retour != false ){
                    $return['new']    +=  $retour['new'] ;
                    $return['update'] +=  $retour['update'] ;
                    $eqLogic = $retour['eqLogic'] ;
                    $eqLogic->setConfiguration('lastCommunication_local', date('Y-m-d H:i:s') );
                    
                    // mise à jour du did
                    if ($eqLogic->getIsEnable() == 1 && $eqLogic->getStatus('timeout') == 0 && !in_array($eqLogic->getLogicalId() , $aSearchDid_Cloud ) ) {
                        // Ne pas faire si timeout (car l'update va remettre reinit le timeout)
                        log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.') '.$eqLogic->getName().' - updateHeatzyDid');
                        $eqLogic->updateHeatzyDid( null , $force );
                    }
                }
                else
                    log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.') '.'Create_eqLogic KO');
            } // foreach ($aDevices
        }
        else
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.') '.'Recheche locale désactivée');
        
        //************************************************************************************************************
        // Recherche des équipements qui ne sont plus rattachés au compte ou non trouvé en local
        //************************************************************************************************************
        log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' ******** Recherche des équipements qui ne sont plus rattachés au compte ou non trouvé en local ********');
        if( true ){
            foreach (eqLogic::byType('heatzy') as $heatzy) {
                
                if( $heatzy->getIsEnable() == 0 )
                    continue ;
                    
                // Le module a disparu du compte+local
                if( !in_array($heatzy->getLogicalId() , $aSearchDid_Cloud ) && !in_array($heatzy->getLogicalId() , $aSearchDid_Local ) ){
                        $heatzy->setIsEnable(0);
                        $heatzy->setIsVisible(0) ;
                        $heatzy->setConfiguration('Active_cloud' , false );
                        $heatzy->setConfiguration('Active_local' , false );
                        $heatzy->checkAndUpdateCmd('IsOnLine', 0 );
                        $heatzy->save();

                        $heatzy->setStatus('timeout','1');
                        log::add('heatzy', 'error', 'Le module -'.$heatzy->getName().' a disparu du compte et du réseau local. Il est maintenant désactivé et non visible (mais pas supprimé)' );
                        $return['delete']++ ;
                }
                
                //  Le module a disparu du compte mais visible en local
                if( $Activate_cloud && !in_array($heatzy->getLogicalId() , $aSearchDid_Cloud ) && in_array($heatzy->getLogicalId() , $aSearchDid_Local ) ){
                        $heatzy->setConfiguration('Active_cloud' , false );
                        $heatzy->save();

                        //log::add('heatzy', 'error', 'Le module -'.$heatzy->getName().' a disparu du compte heatzy. Mais il reste actif sur le réseau local. Il sera piloté en mode dégradé' );   
                }
                
                //  Le module est visible sur le compte mais disparu en local
                if( $Activate_local && in_array($heatzy->getLogicalId() , $aSearchDid_Cloud ) && !in_array($heatzy->getLogicalId() , $aSearchDid_Local ) ){

                        $heatzy->setConfiguration('Active_local' , false );
                        $heatzy->save();

                        //log::add('heatzy', 'error', 'Le module -'.$heatzy->getName().' a disparu du réseau local. Le mode pilotage est désactivé mais este pleinement opérationnel via le cloud' );   
                }
            }
            //log::add('heatzy', 'debug', 'array_diff='.var_export( array_diff(eqLogic::byType('heatzy'), $aDevices ['devices']), true) );
            
            if($return['delete'] == 0 )
                log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.') '.'Tous les modules sont visibles (cloud et/ou local');
        }
        else
            log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.') '.'Recheche des modules disparues désactivée');
      
        cache::set( 'Heatzy_Synchronize' , 0) ;
      
        return $return ;
    }
    
    /**
     * @brief Fonction qui permet d'ajouter les commandes par
     *   - Reconnaissance en fonction du contenu du JSON
     *   - Apprentissage en essayant (ex cft-1 ou derog-3)
     * @return true/false
     */
//class Synchro
    public static function SynchronizeByLearning(  ) {

        $tab_Acknow = self::LireJSON( '_Acknow' ) ;
        if( $tab_Acknow === false) return false ;
        
        $eqLogics = eqLogic::byType('heatzy'); // récup tous les équipements heatzy
        $return['cmd'] = 0 ;
        foreach ($eqLogics as $eqLogic) {
            $aRep = HttpGizwits::GetConsigne( $eqLogic->getLogicalId() ) ;

            if($aRep === false){
                log::add('heatzy', 'warning',  __METHOD__.'(ln '.__LINE__.')'.' : impossible de se connecter à:'.HttpGizwits::$UrlGizwits);
                return false;
            }
            else if(isset($aRep['error_message']) && isset($aRep['error_code'])) {
                log::add('heatzy', 'error',  __METHOD__.'(ln '.__LINE__.')'.' : '.$eqLogic->getLogicalId().' - '.$aRep['error_code'].' - '.$aRep['error_message'].' - '.$aRep['detail_message']);
                return false;
            }
            
            foreach($aRep['attr'] as $key => $attr) {
                if( isset( $tab_Acknow[ $key ] ) ){
                    //log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.') '.$eqLogic->getName().' TROUVE $attr='.$key.'=>'.$attr.'-'.$tab_Acknow[ $key ] ) ;
                    foreach ($tab_Acknow[$key] as $cmd_a_creer) {
                        if( $eqLogic->CreateCmd( $cmd_a_creer ) == true )
                            $return['cmd']++ ;
                    } //foreach ($tab_Acknow[$key]
                } //if( isset( $tab_Acknow
            } //foreach($aRep['attr']
        } //foreach ($eqLogics
        //message::add("Heatzy", 'Etape 2/3 : Commandes créées par lecture et reconneconnaissance de json de retour' );
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.' Etape 1/2 : Commandes créées par lecture et reconneconnaissance de json de retour' );

      
        $tab_Learn = self::LireJSON( '_Learn' ) ;
        if( $tab_Learn === false) return false ;
        $eqLogics = eqLogic::byType('heatzy'); // récup tous les équipements heatzy
        foreach ($eqLogics as $eqLogic) {
            //log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.') $key='.var_export( $eqLogic->getCmd( 'action' )->getLogicalId() , true) ) ;

            foreach ($tab_Learn as $key => $attr) {
                if( self::CmdsAllPresent( $attr['prerequis'] , $eqLogic ) and !self::CmdsAllPresent( $attr['create'] , $eqLogic )  ){
                    // Si les cmd prérequis sont présentes et que toutes les commandes cibles ne sont pas présentes
                    log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.') '.$eqLogic->getName().' ON VA CHERCHER ' ) ;

                    $VerifOrdre = self::CheckOrders( $eqLogic , $attr['consigne'] , $attr['after'] , $attr['verif'] ) ;
                    if( $VerifOrdre == true  ){
                        foreach ($attr['create'] as $cmd_a_creer){
                            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.') '.$eqLogic->getName().' Création commande '.$cmd_a_creer ) ;
                            if($eqLogic->CreateCmd( $cmd_a_creer ) == true )
                                $return['cmd']++ ;
                        }
                    }
                }
                else
                   log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.') '.$eqLogic->getName().' Prérequis et cible KO '.$key ) ;
                   
            } //foreach $tab_Learn
          
        } //foreach $eqLogics
        message::add("Heatzy", 'Etape 2/2 : Commandes créées par essai et erreur' );
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.' Etape 3/3 : Commandes créées par essai et erreur' );

        //sleep( 1 ) ;
        message::add("Heatzy", 'Apprentissage terminé' );
        return $return ;
    }
  
    /**
     * @brief Fonction qui permet de vérifier que les commandes passés en parametre sont présentent ou pas sur l'equipement
     *        
     * @return true/false
     */
//class Synchro
    public static function CmdsAllPresent( $prerequis , $eqLogic ) {
        $CmdsAllPresent = true ;
        foreach ($prerequis as $prerequis)
            if ( !is_object( $eqLogic->getCmd(null ,$prerequis ) ) ) {
                $CmdsAllPresent = false ;
                break ;
            }
        return $CmdsAllPresent ;
    }
  
    /**
     * @brief Fonction qui permet de réinitialiser l'ordre des commandes ou le nom (libellé) des commandes
     *        
     * @return true
     */
//class Synchro
    public static function MajAllCmds( $TypeMaj ) {
      	log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': $TypeMaj='.$TypeMaj );
        $eqLogics = eqLogic::byType('heatzy'); // récup tous les équipements heatzy
        foreach ($eqLogics as $eqLogic) {
            foreach ($eqLogic->getCmd() as $cmd) {
                if( $TypeMaj == 'order' ) $eqLogic->CreateCmd( $cmd->getLogicalId() , true  , false ) ;
                if( $TypeMaj == 'name'  ) $eqLogic->CreateCmd( $cmd->getLogicalId() , false , true  ) ;
            } //foreach getCmd()          
        } //foreach $eqLogics
        return true ;
    }
    
    /**
     * @brief Fonction qui permet de d'envoyer des ordres pour vérifier s'ils sont acceptés
     *        
     * @return false en cas d'echec
     */
//class Synchro
    public static function CheckOrders( $eqLogic , $consigne , $after , $verif ) {

        // On tente de mettre la valeur - Appel API pour SET $valeur
        //log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': '.$eqLogic->getName().' Consigne='.var_export($consigne, true) );
        $ResultSet = HttpGizwits::SetConsigne( $eqLogic->getLogicalId(), array( 'attrs' => $consigne  ) );

        if( $ResultSet['error_code'] == '9025' ){
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': '.$eqLogic->getName().' - '.key($consigne).'=>'.$consigne[ key($consigne) ].' SET error 9025 attribut invalide');
            return false;
        }

        if( $ResultSet['error_code'] == ''){
            if( !$verif ){
                log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': '.$eqLogic->getName().' - '.key($consigne).'=>'.$consigne[ key($consigne) ].' OK Pas besoin de verif (=>'.$ResultSet['attr'][ key($consigne)].')' );
                //return true ;
            }
            else{
                sleep(2); // Attente 2sec
                // Appel API pour analyser le changement ou non de consigne
                $ResultGet = HttpGizwits::GetConsigne( $eqLogic->getLogicalId() ) ;
                if( $ResultGet['error_code'] == ''){
                    if( $ResultGet['attr'][key($consigne)] == $consigne[key($consigne)] ){
                        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': '.$eqLogic->getName().' - '.key($consigne).'=>'.$consigne[ key($consigne) ].' - SET valorisé avec succes '.$ResultGet['attr'][key($consigne)]);
                        //return true ;
                    }
                    else{
                        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': '.$eqLogic->getName().' - '.key($consigne).'=>'.$consigne[ key($consigne) ].' - SET valeur autre (KO-'.$ResultGet['attr'][key($consigne)].')');
                        return false;
                    }
                }
                else{
                    log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': '.$eqLogic->getName().' error_code1 GET='.$ResultSet['error_code'].' - '.$ResultSet['detail_message']);
                    return false;
                }
            }
        }
        else{
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': '.$eqLogic->getName().' error_code2 SET='.$ResultSet['error_code'].' - '.$ResultSet['detail_message']);
            return false;
        } //  if( $ResultSet['error_code'] == ''){


        // On remet l'ordre initial
        if( !empty($after) ){
            sleep(2);
            $ResultSet = HttpGizwits::SetConsigne( $eqLogic->getLogicalId(), array( 'attrs' => $after  ) );
            if( $ResultSet['error_code'] != '' )
                log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': '.$eqLogic->getName().' error_code3 SET='.$ResultSet['error_code'].' - '.$ResultSet['detail_message']);
            else
                log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': '.$eqLogic->getName().' - '.key($after).'=>'.$after[ key($after) ].' - SET after valorisé avec succes');
        }

        return true ;
    }
  
    /**
     * @brief Fonction qui permet d'envoyer les infos anonymisées pour les stats
     */
//class Synchro
    public static function StatsHeatzy( $force = false ) {
        
        if( $force == false ){
            $Freq_stats = config::byKey('Freq_stats','heatzy','1') ;
            if( (date("H") % $Freq_stats ) == 0 ){
                $delai_sleep = rand(0, 3300 ) ;
                log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Synchro::StatsHeatzy()... (Attente='.$delai_sleep.'s)' );
                sleep( $delai_sleep ) ;
            }
            else{
                log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Synchro::StatsHeatzy() KO - $Freq_stats='.$Freq_stats );
                return false ;
            }
        }
        else
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Mode forcé' );
        
        $eqLogics = eqLogic::byType('heatzy'); // récup tous les équipements heatzy
        foreach ($eqLogics as $eqLogic) {
            $aRep = HttpGizwits::GetConsigne( $eqLogic->getLogicalId() ) ;
            if( $aRep != false ){
                // Anonymisation et ajout d'info
                $stats['did'] = $eqLogic->getId() ; //unset($stats['did']) ;//$stats['did'] = 'xxxxxxxxxxxx' ;
                //unset($stats['updated_at']) ;
                $stats['product_key'] = $eqLogic->getConfiguration('product_key', '') ;
                $stats['product_name'] = $eqLogic->getConfiguration('product_name', '') ;
                
                foreach (jeedom::health() as $datas) {
                    //echo 'name: '.$datas['name']. ', comment: ' .$datas['comment'].', state: '.$datas['state'].', result: '.$datas['result']."<br>\n";
                    if($datas['name'] == 'Version Jeedom'                             ) $stats['jeedom']   = $datas['result'] ;
                    if($datas['name'] == 'Version OS' && strlen($datas['result']) < 20) $stats['os']       = $datas['result'] ;
                    if($datas['name'] == 'Version PHP'                                ) $stats['php']      = $datas['result'] ;
                    if($datas['name'] == 'Matériel'                                   ) $stats['materiel'] = $datas['result'] ;
                }
                
                // On cherche leplugin heatzy pour vérifier la version installée
                foreach (update::all() as $update) {
                    if ($update->getLogicalId() == 'heatzy'){
                        $stats['PluginSource']     = $update->getSource() ;
                        $stats['PluginVersion']    = $update->getLocalVersion() ;
                        $stats['PluginBranche']    = $update->getConfiguration( 'version' , '') ;
                        $stats['PluginUpdateDate'] = $update->getUpdateDate() ;
                        break ;
                    }
                } //foreach
                
                if( isset($aRep['attr']) )
                    $stats['attr'] = $aRep['attr'] ;
                
                if( isset($aRep['error_code']) )
                    $stats['error_code'] = $aRep['error_code'] ;

                //log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': SetStatsHeatzy...'.$eqLogic->getLogicalId().'-'.json_encode($stats));

                HttpGizwits::SetStatsHeatzy( json_encode( $stats ) ) ;
            }
            sleep(3) ;
        } // foreach $eqLogics
        return true ;
    }
    
    /**
     * @brief Fonction qui permet de vérifier s'il y a un message personnalisé
     */
//class Synchro
    public static function StatsMessage() {
        
        sleep( rand(0, 3300 ) ) ;
                
        $stats['message'] = true ;
        $aRep = HttpGizwits::SetStatsHeatzy( $stats , 'message' ) ;
        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': GetMessageStats='.var_export( $aRep , true ) );
        
        if( $aRep != false){
            $tab = json_decode( $aRep , true );
            
            if( $tab != null ){            
                // Si consigne Freq_stats, on applique
                if( isset( $tab['Freq_stats']) && is_numeric( $tab['Freq_stats'] )){
                    if( $tab['Freq_stats'] >= 0 && $tab['Freq_stats'] <= 1 ){
                        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Freq_stats='.$tab['Freq_stats'].' => suppression de la config' );
                        config::remove('Freq_stats' , 'heatzy') ;
                    }
                    if( $tab['Freq_stats'] >= 2 && $tab['Freq_stats'] <= 23 ){
                        log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Freq_stats='.$tab['Freq_stats'] );
                        config::save('Freq_stats', $tab['Freq_stats'] , 'heatzy') ;
                    }
                }
                
                // Récupération du message
                if( $tab['statut'] == 'OK' ){
                    log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': Message reçu='.$tab['message'] );
                    return $tab['message'] ;
                }
            }
        }
        
        return false ;
    }
  
  
} // Fin class Synchro