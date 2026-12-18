<?php
// zabezpieczenie POST i uruchamianie class observatorów ///////////////////////////

class Observers
{
	
	public function __construct() {
		
		
		keyform::checkKeyForm();	
			 
		if(isset($_POST)){
				// observator //////////
			if(isset($_POST['observer'])){
				$observers = is_array($_POST['observer']) ? $_POST['observer'] : array($_POST['observer']);
				foreach ($observers as $obser) {
					if (!is_scalar($obser)) {
						continue;
					}

					$obser = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $obser);
					$checkfile=0;
					if($obser != ''){
						if(file_exists("tipi/local/".$obser."/observer.php") and $checkfile==0){ require_once("tipi/local/".$obser."/observer.php"); $checkfile=1; }
						if(file_exists("tipi/core/".$obser."/observer.php") and $checkfile==0){ require_once("tipi/core/".$obser."/observer.php"); $checkfile=1;} 
						if($checkfile==0){ throw new Exception('Class cannot be found ( ' .$obser.'/observer )'); }
					}
				}
			}
	
		}//if(isset($_POST['observer']))
		

	}//if(isset($_POST))
	
	
	
	

}
