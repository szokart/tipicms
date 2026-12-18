<?php

class Users{
    
	private $level;
	const TAB = 'users';

	public static function getAccessOptions(): array
	{
		return array(
			array('id' => Tipi::ADMIN_ACCESS_ALL, 'nazwa' => 'Pełny dostęp'),
			array('id' => Tipi::ADMIN_ACCESS_DEMO, 'nazwa' => 'DEMO (tylko podgląd)'),
		);
	}

	private static function getAccessLabel(?string $access): string
	{
		return Tipi::isAdminDemoAccess($access)
			? 'DEMO'
			: 'Pełny';
	}
    
	
// Pobranie danych
function getData($id)
{
	$id = (int) $id;
	$result = Db::select(self::TAB, ['id' => $id], '*', null, '1');
	while ($row = Db::fetch($result)){ return $row; }
	Db::close();

}
	
// Usuwanie /////////////////////////////////////////////// ///////////////////////////////////////////////
public function Del()
{
		global $parameters;
		$uid = isset($parameters[2]) ? (int) $parameters[2] : 0;
		if ($uid <= 0) { framework::Redirect(); }

		$result = Db::delete(self::TAB, ['id' => $uid]);
		Db::close();
		
		tipi::setMsg('Użytkownik został usnięty');
		framework::Redirect();
}
	
	
// weryfikacja danych 
function SaveWeryfikacja($data)
{
	
	$msg = $_SESSION['msg'] ?? [];
	$error = 0;
	if($data['name']==''){ $msg[0][] ='Brak - nazwy użytkownika'; $msg[3][] = 'name'; $error=1; }
	if($data['emailo']==''){ $msg[0][] ='Brak - adresu e-mail'; $msg[3][] = 'emailo'; $error=1; }
	elseif(!filter_var($data['emailo'], FILTER_VALIDATE_EMAIL)){ $msg[0][] ='Adres e-mail jest nieprawidłowy'; $msg[3][] = 'emailo'; $error=1; }
	
	if(!empty($data['password']) || !empty($data['return'])){
	
		if(($data['password'] ?? '') !== ($data['return'] ?? '')){
			$msg[0][] ='Wprowadzone hasła nie są identyczne'; $msg[3][] = 'password'; $error=1;
		} elseif(strlen((string)$data['password']) < 8){
			$msg[0][] ='Hasło musi mieć co najmniej 8 znaków'; $msg[3][] = 'password'; $error=1;
		}
	}
	

	if($error==1){ $_SESSION['msg'] = $msg; }

	return $error; 
		
}	
	
	
// Zapisywanie do Bazy
function Save()
{
	$data = $_POST;
	$error = $this->SaveWeryfikacja($data);
	global $framework;
	
	if($error == 1){
		
		if(isset($data['id']) && $data['id'] !== ''){
		framework::Redirect('edytuj/'.(int)$data['id']);
		}else{
		framework::Redirect('new');
		}
	
	}else{
		
		// generowanie unikalnego keyx
		$tabkeyx = array();
		$result = Db::select(self::TAB, "", "*", "id ASC");
		while ($row = Db::fetch($result)) { $tabkeyx[] = $row['keyx'];  }
		
		$test = 0;
		if(count($tabkeyx) > 0 ){
		
			while($test == 0){
				
				$keyx = random_int(100000, 999999);
				if(!in_array($keyx, $tabkeyx)){$test = 1; $data['keyx'] = $keyx; }
		
			}
		
		}
		
		// Hashowanie hasla (bcrypt). Jezeli puste - nie zmieniamy/nie ustawiamy.
		$data['access'] = Tipi::normalizeAdminAccess((string) ($data['access'] ?? ''));
		if(!empty($data['password'])){
			$data['pass'] = password_hash($data['password'], PASSWORD_BCRYPT);
			$data['password_changed_at'] = date('Y-m-d H:i:s');
		}
		// Pola pomocnicze formularza nie naleza do tabeli
		unset($data['password'], $data['return']);
	
		if(empty($data['id'])){
			
			unset($data['id']);
			$result = Db::insert(self::TAB, $data);
			Db::close();
			
			tipi::setMsg('Użytkownik został zapisany');
			framework::Redirect();
	
		}else{
	
			$uid = (int) $data['id'];
			$result = Db::update(self::TAB, $data, ['id' => $uid]);
			Db::close();
			
			global $parameters;
			tipi::setMsg('Użytkownik '.$data['name'].' został zapisany');
			
			if(isset($parameters[2]) && $parameters[2]=='k'){
				
				framework::Redirect('edit/'.$uid);
				
			}else{ 
			
				framework::Redirect(); 
			}
		}
	}
	
}
	
	

	
	

function getRoot()
{
		
	global $user;
	
	
	$tabela = NULL;
			$step=0;
			$result = Db::select(self::TAB, "", "*", "id ASC");
			while ($row = Db::fetch($result)) {
				 
				$tabela .= xform::TR();
				$tabela .= xform::TD($row['id']);
				$tabela .= xform::TD($row['name']);
				$tabela .= xform::TD($row['emailo']);
				$tabela .= xform::TD(self::getAccessLabel($row['access'] ?? ''));
				
				// edycja ///////////////////////////////////////////////////////////////////////////	
				$tabela .= xform::TD(xform::aButton(framework::getUrla('edit/'.$row['id']), 'fa-edit', 'info'));
					
				if($user['id'] != $row['id']){	 
					// usuń ////////////////////////////////////////////////////////////////////////////
					$tabela .= xform::TD(xform::delButton($step, framework::getUrla('del/'.$row['id'])));
				}else{
					$tabela .= xform::TD(''); 
				}
				
				
				$tabela .= xform::endTR();		
				$step++;
			}
	Db::close();
		
	return 	$tabela;
}
	
	
	public function LogOut(){
		global $user;

		// Nowy keyx uniewaznia wydane ciasteczka (rowniez skopiowane).
		if (!empty($user['id']) && !Tipi::isAdminDemoAccess($user['access'] ?? '')) {
			Db::update(self::TAB, ['keyx' => random_int(100000, 999999)], ['id' => (int) $user['id']]);
		}

		Login::clearLoggedUserSession();
		setcookie('tipi', '', \Tipi\Security\SessionCookie::options(time() - 3600));
		framework::Redirect();

	}


}
?> 