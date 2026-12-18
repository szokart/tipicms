<?php
///////////////////////////////////////////////////////////////////////////////////////////////
// system zarzadzania trescia cmsHOT dedytkowany //////////////////////////////////////////////
// created by Septsite [www.septsite.pl] //////////////////////////////////////////////////////
///////////////////////////////////////////////////////////////////////////////////////////////

class Artykuly {
	
	private array $post = array();
	private string $artykuly = '';
	private ?array $levelmenu = null;
    
     /////////////////////////////////////////////// /////////////////////////////////////////////// ///////////////////////////////////////////////
	function getStart(){
	
	global $parameters;
	$framework = new Framework(); 

		switch($parameters[0])
		{
		   case 'nowy':
			  include($framework->getGS('nowy'));    
			  break;
			case 'edytuj':
			  include($framework->getGS('nowy'));    
			  break;
			case 'del':
			  $this->Del();    
			  break;
			case 'save':
			  $this->Save();      
			  break; 
			case 'zapis':
			  $this->Save();      
			  break; 
			  
		   default:
			 include($framework->getGS('index')); 
			 
		}
	
	}
	
	
	// Pobranie danych /////////////////////////////////////////////// ///////////////////////////////////////////////
	function getData($id)
	{
		
		
		$result = Db::select('artykuly', array('id' => (int) $id), '*', null, '1');
		while ($row = Db::fetch($result)){ return $row; }
		Db::close();

	}
	
	
	// Usuwanie /////////////////////////////////////////////// ///////////////////////////////////////////////
	public function Del()
	{
		global $parameters;
		
					
		$result = Db::delete('artykuly', array('id' => (int) $parameters[1]));
		Db::close();
		
		$frameworky = new Framework();
		$frameworky->Redirect();

	}
	
	
	
	// funckja zapisywania danych /////////////////////////////////////////////// ///////////////////////////////////////////////
	public function Save(){
		
	$data = $_POST;	
	//$data = $post;
	$datafoto = xform::DataImage($_FILES);

	
	//$wer = $this->SaveWeryfikacja($data);
	$frameworkx = new Framework(); 
	
	//Plik ///////////////////////////////////////////////
	if(count($wer)>0){
		
	$errors ='<ul class="error">';
	foreach ($wer as $we){ $errors .='<li>'.$we['msg'].'</li>';   $iev[$we['value']] = 'errorinput'; }
	$errors .='</ul>';
	
	echo $errors;
	include($frameworkx->getGS('nowy')); 
	
	}else{
		
		
	//$data['tresc'] =  $_POST['tresc']; 
	
	$dzialx = $data['dzial'];
	if(count($dzialx)>0){ 
	$dzialo = implode(',', $dzialx);
	}
	$czykm ='n'; 
	$ilosc = count($dzialx);
	for($i=0;$i<$ilosc;$i++){ if($dzialx[$i]=='@16@'){ $czykm ='y'; }  }
	
	if($czykm == 'y' ){
		
	
		$result = Db::select('artykuly', null, '*', 'id DESC', '1');
		while ($row = Db::fetch($result)){ $data['url'] = $row['id'] +1 ; }
	Db::close();
		
	}else{
	$data['url'] = xform::CreoLink($data['nazwa']);
	$data['url'] = $this->checkUrl($data['url'], $data['id']);	
	}
	
	
	
	if($data['data']==NULL){ $data['url']=date("Y-m-d"); }
	
	
	if($datafoto['name'] != NULL){ 
	$data['foto'] = xform::CreoLink($datafoto['nazwa']).date("dmYHis").'.'.$datafoto['roz']; 
	$datafoto['url']=$data['foto'];
	$this->saveImage($datafoto);
	}  

	
	if($data['id']==NULL){
	
	
		$result = Db::insert('artykuly', array(
			'nazwa' => $data['nazwa'] ?? null,
			'url' => $data['url'] ?? null,
			'foto' => $data['foto'] ?? null,
			'galeria' => $data['galeria'] ?? null,
			'tresc' => $data['tresc'] ?? null,
			'ilkom' => $data['ilkom'] ?? null,
			'dzial' => $dzialo ?? null,
			'data' => $data['data'] ?? null,
			'status' => $data['status'] ?? null,
			'gdzial' => $data['gdzial'] ?? null,
			'inbaner' => $data['inbaner'] ?? null,
			'tagi' => $data['tagi'] ?? null,
		));
		
		$lastid = Db::lastInsertId();
	
	Db::close();
	
	global $parameters;
	if($parameters[1]=='k'){ $frameworkx->Redirect('edytuj/'.$lastid); }else{ $frameworkx->Redirect(); }
	
	}else{
	
	
	//podstawowe dane
	
		$result = Db::update('artykuly', array(
			'nazwa' => $data['nazwa'] ?? null,
			'url' => $data['url'] ?? null,
			'galeria' => $data['galeria'] ?? null,
			'tresc' => $data['tresc'] ?? null,
			'gdzial' => $data['gdzial'] ?? null,
			'dzial' => $dzialo ?? null,
			'data' => $data['data'] ?? null,
			'status' => $data['status'] ?? null,
			'inbaner' => $data['inbaner'] ?? null,
			'tagi' => $data['tagi'] ?? null,
		), array('id' => (int) $data['id']));

	
	
		if($data['foto']!=NULL){ $result = Db::update('artykuly', array('foto' => $data['foto']), array('id' => (int) $data['id'])); }
	
	Db::close();
	 
	global $parameters;
	if($parameters[1]=='k'){ $frameworkx->Redirect('edytuj/'.$data['id']); }else{ $frameworkx->Redirect(); }
	
	}
	}}
	
	
	// funckja zapisywania danych /////////////////////////////////////////////// ///////////////////////////////////////////////
	public function autoSave($post){
	$this->post = $post;

	if($this->post['id']!=NULL){
	
	//podstawowe dane
	
	
	$result = Db::update('artykuly', array('tresc' => $this->post['tresc']), array('id' => (int) $this->post['id'])); 
	Db::close();
	
	}
	}
	
	
	
	// usuwanie zdjęć   ////////////////////////////////////////////////////////////////////////////////////////////////////////
	public function delImage($data, $id)
	{
	
	unlink("../file/artykuly/".$data);
	unlink("../file/artykuly/mini/".$data);
	
				
	$result = Db::update('artykuly', array('foto' => ''), array('id' => (int) $id));
	Db::close();
	
	$frameworky = new Framework();
	$frameworky->Redirect('edytuj/'.$id);
	
	}
	
	
	
	//zapis zdjęć   ////////////////////////////////////////////////////////////////////////////////////////////////////////
	private function saveImage($data)
	{
		
	//orginal
	$plik_a='../file/artykuly/'.$data['url'];  
	copy($data['tmp_name'], $plik_a);
	
	//mini
	$plik_c='../file/artykuly/mini/'.$data['url'];
	copy($data['tmp_name'], $plik_c);

    // *** Include the class  
    include("resize-class.php");  
    // *** 1) Initialize / load image  
    $resizeObj = new resize($plik_c);  
    // *** 2) Resize image (options: exact, portrait, landscape, auto, crop)  
    $resizeObj -> resizeImage(200, 200, 'landscape');  
    // *** 3) Save image  
    $resizeObj -> saveImage($plik_c, 100);  
	
	
	}
	

	
	
	// sprawdzanie czy adres jest nie powtarzalny  /////////////////////////////////////////////// ///////////////////////////////////////////////
	private function checkUrl($checkurl, $id=NULL)
	{
	$czy_url=0;
	
					
			$tablica_url = array();
			$result = Db::select('artykuly');
			while ($row = Db::fetch($result)){  
			if($id==NULL or $id!=$row['id']){
			$tablica_url[] = $row['url'];
			}
			 }
		Db::close();	
		
		
		if(in_array($checkurl, $tablica_url)){ $czy_url=1; }
		
		if($czy_url==1){
						
			for($o=0; $o<99; $o++) {
				
			if(in_array(($checkurl.$o), $tablica_url)){}else{
			
			$newurl = $checkurl.$o;	
			break;
			
			}}
			
		}else{ $newurl=$checkurl; }
		
		
		return $newurl;
	
	}
	
	

	//pobranie talicy wszsytkich artykułów  /////////////////////////////////////////////// ///////////////////////////////////////////////
 	function getRoot()
	{
	global $sky;
	global $infosite;
	$framework = new Framework();
	//$typ = $this->getTyp();
		
	
		
			$step=0;
			$this->artykuly='';
			
			
			$result = Db::select('artykuly', null, '*', 'data DESC, id DESC');
			while ($row = Db::fetch($result)) {
				
				//$this->artykuly .= $row['url'];  
				
				$this->artykuly  .= '<tr';
				
				if($row['status']==0){ $this->artykuly  .= ' class="brud" ';}
				
				$this->artykuly  .= '><td >';
				
				// id
				$this->artykuly  .= $row['id'].'</td><td class="tdname" >';
			
				// nazwa
				$this->artykuly  .= $row['nazwa'].'</td><td>';
				
				// typ
				$this->artykuly  .= $this->getDzialy($row['dzial']).'</td><td class="mini">';
				
				// sort
				$this->artykuly  .= $row['data'].'</td><td class="small">';
				
 				// edytuj
				$this->artykuly  .= '<a href="'.$framework->getUrla('edytuj/'.$row['id']).'" /><img src="'.$framework->getImage('edytuj.png').'" alt="edytuj" /></a>';
				$this->artykuly  .= '</td><td class="small">';
				
				// usuń
				$this->artykuly  .=  '<a href="javascript:del('.$row['id'].', \''.$_SERVER['REQUEST_URI'].'\', \'wpis\')" />
					<img src="'.$framework->getImage('cancel.png').'" alt="usuń"  /></a>';
				
				$this->artykuly  .= '</td></tr>';  
				
				//$resultx = Db::query("UPDATE artykuly SET status='1' WHERE id='".$row['id']."'");
				
				//$resultx = Db::query("UPDATE artykuly SET dzial='".$row['dzial'].",@1@' WHERE id='".$row['id']."'");
				if($row['url']==''){  Db::update('artykuly', array('url' => (string) $row['id']), array('id' => (int) $row['id']));  } 
				
				
				$tabn[]=$row['nazwa'];
				$tabid[]=$row['id'];

				$step++;
			}
			
			//$resulta = Db::query("SELECT * FROM news order by  id DESC");
			//while ($rowa = Db::fetch($resulta)) {
			
			//$tabo = explode('-', $rowa['datax']);
			
			//$resultx = Db::query("UPDATE artykuly SET dzial='@".$rowa['dzial']."@' WHERE id='".$rowa['id']."'");
			
			//echo $rowa['datax'].'-'.$rowa['id'].'<br/>';
			
				 
			//}
			
			
		Db::close();
		
		//for($o=0; $o<count($tabn); $o++){
//		
//		$data_url = NULL;
//		$data_url = xform::CreoLink(trim($tabn[$o]));
//		$data_url = $this->checkUrl($data_url, $tabid[$o]);
//		$resultx = Db::query("UPDATE artykuly SET url='".$data_url."' WHERE id='".$tabid[$o]."'");
//		
//		}
	return 	$this->artykuly;
	}
	
	
	
	
	 /////////////////////////////////////////////// /////////////////////////////////////////////// ///////////////////////////////////////////////
	private function getDzialy($dzial)
	{
		$retdzial=NULL;
		$dzials=str_replace('@', '', $dzial);
		$tabdzial = explode(",", $dzials);
		$step=0;
		
	foreach($tabdzial as $dzialx){
		
		
		
			$result = Db::select('root', array('id' => (int) $dzialx), '*', null, '1');
			while ($row = Db::fetch($result)) {
				if($step>0){  $retdzial.=', '; }
				$retdzial.=$row['nazwa'];
				$step++; 
			}
		//Db::close();
	}
	
	return $retdzial; 
	//return $dzials; 

	}
	
	 /////////////////////////////////////////////// /////////////////////////////////////////////// ///////////////////////////////////////////////
	function getXgroot()
	{
	
	//$xlevel[]= array( 'id'=>0, 'nazwa'=>'BRAK' );
	$level0=$this->getXlevel(0,0);
	
	
// level 0 /////////////////////
	for($o=0;$o<count($level0);$o++){
	$xlevel[]= array( 'id'=>$level0[$o]['id'], 'nazwa'=>$level0[$o]['nazwa']);
	
	
	// level 1 /////////////////////
		$level1=$this->getXlevel(1,$level0[$o]['id']);
		for($z=0;$z<count($level1);$z++){
			$xlevel[]= array( 'id'=>$level1[$z]['id'], 'nazwa'=>'&nbsp;&nbsp; - '.$level1[$z]['nazwa']);
		
		
		// level 2 /////////////////////
			$level2=$this->getXlevel(2,$level1[$z]['id']);
			for($y=0;$y<count($level2);$y++){
			$xlevel[]= array( 'id'=>$level2[$y]['id'], 'nazwa'=>'&nbsp;&nbsp; -+ '.$level2[$y]['nazwa']);
			
			
			// level 3 /////////////////////
				$level3=$this->getXlevel(3,$level2[$y]['id']);
				for($x=0;$x<count($level3);$x++){
				$xlevel[]= array( 'id'=>$level3[$x]['id'], 'nazwa'=>'&nbsp;&nbsp; -+- '.$level3[$x]['nazwa']);
				
				// level 4 /////////////////////
					$level4=$this->getXlevel(4,$level3[$x]['id']);
					for($a=0;$a<count($level4);$a++){
					$xlevel[]= array( 'id'=>$level4[$a]['id'], 'nazwa'=>'&nbsp;&nbsp; -+-+ '.$level4[$a]['nazwa']);

					//// w razie kontulacji ///
					}
				// end - level 4 /////////////////////
				
				}
			// end - level 3 /////////////////////
			
			}
		// end - level 2 /////////////////////
		
		}
	// end - level 1 /////////////////////
	
	
	}
// end - level 0 /////////////////////


	return 	$xlevel;	
	}
	
	 /////////////////////////////////////////////// /////////////////////////////////////////////// ///////////////////////////////////////////////
	function getXroot()
	{
	
	$xlevel[]= array( 'id'=>0, 'nazwa'=>'BRAK' );
	
	$level0=$this->getXlevel(0,0);
	
	// level 0 /////////////////////
	$ilosc_l0 = count($level0);
	for($o=0;$o<count($ilosc_l0);$o++){
	$xlevel[]= array( 'id'=>'@'.$level0[$o]['id'].'@', 'nazwa'=>$level0[$o]['nazwa']);
	
	
	// level 1 /////////////////////
		$level1=$this->getXlevel(1,$level0[$o]['id']);
		$ilosc_l1 = count($level1);
		for($z=0;$z<$ilosc_l1;$z++){
			$xlevel[]= array( 'id'=>'@'.$level1[$z]['id'].'@', 'nazwa'=>'&nbsp;&nbsp; - '.$level1[$z]['nazwa']);
		
		
		// level 2 /////////////////////
			$level2=$this->getXlevel(2,$level1[$z]['id']);
			$ilosc_l2 = count($level2);
			for($y=0;$y<$ilosc_l2 ;$y++){
			$xlevel[]= array( 'id'=>'@'.$level2[$y]['id'].'@', 'nazwa'=>'&nbsp;&nbsp; -+ '.$level2[$y]['nazwa']);
			
			
			// level 3 /////////////////////
				$level3=$this->getXlevel(3,$level2[$y]['id']);
				$ilosc_l3 = count($level3);
				for($x=0;$x<$ilosc_l3;$x++){
				$xlevel[]= array( 'id'=>'@'.$level3[$x]['id'].'@', 'nazwa'=>'&nbsp;&nbsp; -+- '.$level3[$x]['nazwa']);
				
				// level 4 /////////////////////
					$level4=$this->getXlevel(4,$level3[$x]['id']);
					$ilosc_l4 = count($level4);
					for($a=0;$a<$ilosc_l4;$a++){
					$xlevel[]= array( 'id'=>'@'.$level4[$a]['id'].'@', 'nazwa'=>'&nbsp;&nbsp; -+-+ '.$level4[$a]['nazwa']);

					//// w razie kontulacji ///
					}
				// end - level 4 /////////////////////
				
				}
			// end - level 3 /////////////////////
			
			}
		// end - level 2 /////////////////////
		
		}
	// end - level 1 /////////////////////
	
	
	}
// end - level 0 /////////////////////


	return 	$xlevel;	
	}
	
	 /////////////////////////////////////////////// /////////////////////////////////////////////// ///////////////////////////////////////////////
	private function getXlevel($level, $parents)
	{
		
	
		
			$step=0;
			$this->levelmenu=NULL;
			
			$result = Db::select('root', array('poziom' => (string) $level, 'rodzic' => (string) $parents, 'typ' => '4'), '*', 'sort ASC, id');
			while ($row = Db::fetch($result)) {
				
				$this->levelmenu[$step]['id'] = $row['id'];
				$this->levelmenu[$step]['nazwa'] .= $row['nazwa'];
				 
				$step++;
			}
		Db::close();
		
	return 	$this->levelmenu;
	}
	   

	
}
?> 