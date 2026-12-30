<?php
  /**
 *
 * @brief Class LocalGizwits de communication avec le serveur Gizwits 
 *
 */
  
  
class LocalGizwits {
	
	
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
	
	
} //class LocalGizwits