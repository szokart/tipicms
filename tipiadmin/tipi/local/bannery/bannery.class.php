<?php

class Bannery{
    
	private $level;
	const TAB = 'bannery';
    
	
// Pobranie danych
function getData($id)
{
		
	//$result = Db::query("SELECT * FROM root WHERE id='$id' ");
	$result = Db::select(self::TAB, ['id' => (int) $id]);
	while ($row = Db::fetch($result)){ return $row; }

}
	
// Usuwanie /////////////////////////////////////////////// ///////////////////////////////////////////////
public function Del()
{
		global $parameters;
		
	
		$result = Db::delete(self::TAB, ['id' => (int)$parameters[2]]);
		
		tipi::setMsg('Banner został usnięty');
		framework::Redirect();
}
	
	
// weryfikacja danych 
function SaveWeryfikacja($data)
{
	
	$msg = $_SESSION['msg'];
	$error = 0;
	if($data['nazwa']==''){ $msg[0][] ='Brak - tytułu artykułu'; $msg[3][] = 'nazwa'; $error=1; }
	

	if($error==1){ $_SESSION['msg'] = $msg; }

	return $error; 
		
}	


	
	
// Zapisywanie do Bazy
function Save()
{
	$data = $_POST;
	$datafoto = xform::DataImage($_FILES);
	//tipi::setMsg(print_r($_POST, true),1);
	
	$error = $this->SaveWeryfikacja($data);
	global $framework;
	
	if($error == 1){
		
		if(isset($data['id'])){
		framework::Redirect('edytuj/'.$data['id']);
		}else{
		framework::Redirect('new');
		}
	
	}else{
				
		if($datafoto['name'] != NULL){ 
		$data['foto'] = xform::CreoLink($datafoto['nazwa']).date("dmYHis").'.'.$datafoto['roz']; 
		$datafoto['url']=$data['foto'];
		$this->saveImage($datafoto);
		}  
		

		
		if($data['id']==NULL){
			
			$result = Db::insert(self::TAB, $data);
			
			tipi::setMsg('Banerł został zapisany');
			framework::Redirect();
	
		}else{
	
			//podstawowe dane
			$result =Db::update(self::TAB, $data, ['id' => (int)$data['id']]);
			
			global $parameters;
			tipi::setMsg('Baner '.$data['name'].' został zapisany');
			
			if($parameters[2]=='k'){
				
				framework::Redirect('edit/'.$data['id']);
				
			}else{ 
			
				framework::Redirect(); 
			}
		}
	}
	
}


//zapis zdjęć   ////////////////////////////////////////////////////////////////////////////////////////////////////////
	private function saveImage($data)
	{
		
		//orginal
		$plik_a=$_SERVER["DOCUMENT_ROOT"].'/media/bannery/'.$data['url'];  
		copy($data['tmp_name'], $plik_a);
	
	}
	
	
// TABELA INDEX
function getRoot()
	{
	
	$tabela = NULL;
	
			$typ[0] = 'Duży (770px x 360px)';
			$typ[1] ='Mały Górny (370px x 169px)';
			$typ[2] ='Mały Dolny (370px x 169px)';
	
			$step=0;
			$result = Db::select(self::TAB, "", '*',  "id ASC");
			while ($row = Db::fetch($result)) {

				
				
				$tabela .= xform::TR();
				$tabela .= xform::TD($row['id']);
				$tabela .= xform::TD($row['nazwa']);
				$tabela .= xform::TD($typ[$row['place']]);
				$tabela .= xform::TD($row['status']);
				
				// edycja ///////////////////////////////////////////////////////////////////////////	
				$tabela .= xform::TD(xform::aButton(framework::getUrla('edit/'.$row['id']), 'fa-edit', 'info'));
					 
				// usuń ////////////////////////////////////////////////////////////////////////////
				$tabela .= xform::TD(xform::delButton($step, framework::getUrla('del/'.$row['id']), 'artykuł'));
				
				$tabela .= xform::endTR();		
				$step++;
			}
	Db::close();
		
	return 	$tabela;
	}

	
}
?> 