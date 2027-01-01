<?php

try {
    require_once dirname(__FILE__) . "/../../../../core/php/core.inc.php";

    if (!jeedom::apiAccess(init('apikey'), 'heatzy')) { //remplacez template par l'id de votre plugin
        echo __('Vous n\'êtes pas autorisé à effectuer cette action', __FILE__);
        die();
    }
    if (init('test') != '') {
        echo 'OK';
        die();
    }
  
    $mess_recu = trim( stripslashes( file_get_contents("php://input") ) , '"') ; // enleve les \" et les " de début/fin
    log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': $mess_recu='.$mess_recu );
    
    $result = json_decode($mess_recu, true); // JSON->Tableau
    
    if (!is_array($result)) {
        if( $result != null )
            log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.': die...'.var_export($result, true) );
        die();
    }
    
    if( isset($result['cmd']) ){
        
        switch( $result['cmd'] ){
            case 'daemon_started':
                log::add('heatzy', 'debug',  __METHOD__.'(ln '.__LINE__.')'.'daemon_started' );
                break;
            case 'discover': // Retour de la découverte des modules sur le LAN
                //{"cmd":"discover","devices":[{"ip":"192.168.3.111","id":"U8dGaqvWeI9J43cdoHX6BY","data1":"34b7da033738","data2":"04D30SC5","data3":"a77a929fcf0d4631bc4f669080376891","apiServer":"euapi.gizwits.com:80","version":"4.1.4","data4":"03030000","product":{"key":"a77a929fcf0d4631bc4f669080376891","name":"Pilote_Pro","status":"supported"}},{"ip":"192.168.3.213","id":"Eq7LnhD4ajkzYpNMFYczVz","data1":"2cf43253fa37","data2":"04020848","data3":"b9a67b6ce24b437d9794103fd317e627","apiServer":"euapi.gizwits.com:80","version":"4.1.2","data4":"03030048","product":null},{"ip":"192.168.3.105","id":"oZUSeLU5G3RBJcgbKdisAS","data1":"2cf432536611","data2":"04020848","data3":"b9a67b6ce24b437d9794103fd317e627","apiServer":"euapi.gizwits.com:80","version":"4.1.2","data4":"03030048","product":null},{"ip":"192.168.3.146","id":"WiuCMkkrQuSJsP3dhG3hUE","data1":"2cf43253f916","data2":"04020848","data3":"b9a67b6ce24b437d9794103fd317e627","apiServer":"euapi.gizwits.com:80","version":"4.1.2","data4":"03030048","product":null},{"ip":"192.168.3.145","id":"bRj56voi59SxyoYWEpvW9T","data1":"8caab5c02544","data2":"04020848","data3":"b9a67b6ce24b437d9794103fd317e627","apiServer":"euapi.gizwits.com:80","version":"4.1.2","data4":"03030048","product":null},{"ip":"192.168.3.152","id":"eMrZEcpBjtCexaBbia8QVs","data1":"8caab5c02707","data2":"04020848","data3":"b9a67b6ce24b437d9794103fd317e627","apiServer":"euapi.gizwits.com:80","version":"4.1.2","data4":"03030048","product":null},{"ip":"192.168.3.239","id":"gk4AVsHB9TuDanGGR8LzVG","data1":"8caab5c00192","data2":"04020848","data3":"b9a67b6ce24b437d9794103fd317e627","apiServer":"euapi.gizwits.com:80","version":"4.1.2","data4":"03030048","product":null},{"ip":"192.168.3.211","id":"noax33KdpDsRGMJHNnvnhV","data1":"2cf432536348","data2":"04020848","data3":"b9a67b6ce24b437d9794103fd317e627","apiServer":"euapi.gizwits.com:80","version":"4.1.2","data4":"03030048","product":null}]}
                foreach ($retour['devices'] as $key => $device ) {
                    
                    $create['ip']                = $device['ip'] ;
                    $create['did']               = $device['id'] ;
                    $create['product_key']       = $device['data3'] ;
                    $create['mac']               = $device['data1'] ;
                    $create['wifi_soft_version'] = $device['data2'] ;
                    $create['date_ip']           = date( "Y-m-d H:i:s" ) ;
                    $create['is_online_local']   = true ;
                    $create['local_alias']       = $device['mac'] ;
                }
                //$eqLogic = eqLogic::byLogicalId( $result['did'] , 'heatzy', false);
                //log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' Tableau de devices = '.var_export($result, true) );
                //$eqLogic->Create_eqLogic( $retour , 'local' )
                break;
            case 's2c_noti': // Notification de changement de datapoint
                //log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' s2c_noti = '.var_export($result, true) );
                //$eqLogic->updateHeatzyDid( $result2 , false) ;
                break;
            default:
                log::add('heatzy', 'debug', __METHOD__.'(ln '.__LINE__.')'.' Retour du demon local : cmd inconnue = '.var_export($result, true) );
                break;
        }
        
    }
    
} catch (Exception $e) {
    log::add('heatzy', 'error', 'catch '.displayException($e)); //remplacez template par l'id de votre plugin
}