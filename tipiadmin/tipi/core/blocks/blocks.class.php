<?php

class Blocks{
    
	private $level;
	private ?array $typ = null;
	const TAB = 'blocks';
	const TABT = 'typ_box';

	private function flushCacheTags(array $tags)
	{
		if (class_exists('ReadModels', false)) {
			ReadModels::markDirtyForTags($tags);
		}

		try {
			\Tipi\Cache::flushTags($tags);
		} catch (\Throwable $e) {
			if (class_exists('logger')) {
				logger::addEvent(2, __FILE__, __LINE__, 'Blocks cache flush warning: ' . $e->getMessage());
			}
		}
	}

	private function normalizeTargetPages($value)
	{
		if (is_array($value)) {
			$items = $value;
		} else {
			$items = explode(',', (string) $value);
		}

		$targets = array();
		foreach ($items as $item) {
			$targets[] = (int) $item;
		}

		$targets = array_values(array_unique($targets));
		return $targets === array() ? array(0) : $targets;
	}

	private function buildBlockPayload($data, $targetPageId)
	{
		$status = (string) ($data['status'] ?? '');
		if ($status === '') {
			$status = ((string) ($data['stan'] ?? '0') === '0') ? '1' : '0';
		}

		return array(
			'nazwa' => (string) ($data['nazwa'] ?? ''),
			'typ' => (string) ($data['typ'] ?? 'html'),
			'tresc' => (string) ($data['tresc'] ?? ''),
			'dest' => (int) ($data['poziom'] ?? 1),
			'strona' => (int) $targetPageId,
			'sort' => (int) ($data['sort'] ?? 0),
			'status' => $status === '1' ? '1' : '0',
		);
	}

	private function normalizeBlockRow($row)
	{
		if (!is_array($row)) {
			return $row;
		}

		$row['poziom'] = $row['dest'] ?? 1;
		$row['dest'] = (string) ($row['strona'] ?? 0);
		$row['stan'] = ((string) ($row['status'] ?? '1') === '1') ? '0' : '1';
		$row['linkx'] = $row['linkx'] ?? '';
		$row['tresc_b'] = $row['tresc_b'] ?? '';

		return $row;
	}
    
	
// Pobranie danych
function getData($id)
{
		
	
	//$result = Db::query("SELECT * FROM root WHERE id='$id' ");
	$result = Db::select(self::TAB, ['id' => (int) $id]);
	while ($row = Db::fetch($result)){ return $this->normalizeBlockRow($row); }
	Db::close();

}
	
// Usuwanie /////////////////////////////////////////////// ///////////////////////////////////////////////
public function Del()
{
		global $parameters;
		$blockId = (int) ($parameters[2] ?? 0);
		if ($blockId <= 0) { framework::Redirect(); }
		
					
		$result = Db::delete(self::TAB, ['id' => $blockId]);
		Db::close();
		$this->flushCacheTags(array('blocks', 'content', 'pages'));
		
		tipi::setMsg('Artykuł został usnięty');
		framework::Redirect();
}
	
	
// weryfikacja danych 
function SaveWeryfikacja($data)
{
	
	$msg = $_SESSION['msg'];
	$error = 0;
	if($data['nazwa']==''){ $msg[0][] ='Brak - nazwy boksa'; $msg[3][] = 'nazwa'; $error=1; }
	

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
		
		if(isset($data['id'])){
		framework::Redirect('edytuj/'.$data['id']);
		}else{
		framework::Redirect('new');
		}
	
	}else{
		
		$targetPages = $this->normalizeTargetPages($data['dest'] ?? array(0));
		$payload = $this->buildBlockPayload($data, $targetPages[0] ?? 0);
				
		if(($data['id'] ?? null)==NULL){
			
			
			$result = false;
			foreach ($targetPages as $targetPageId) {
				$result = Db::insert(self::TAB, $this->buildBlockPayload($data, $targetPageId));
			}
			Db::close();
			$this->flushCacheTags(array('blocks', 'content', 'pages'));
			
			tipi::setMsg('Artykuł został zapisany');
			framework::Redirect();
	
		}else{
	
			//podstawowe dane
				
			$result =Db::update(self::TAB, $payload, ['id' => (int) $data['id']]);
			Db::close();
			$this->flushCacheTags(array('blocks', 'content', 'pages'));
			
			global $parameters;
			tipi::setMsg('Artykuł '.($data['nazwa'] ?? '').' został zapisany');
			
			if($parameters[2]=='k'){
				
				framework::Redirect('edit/'.$data['id']);
				
			}else{ 
			
				framework::Redirect(); 
			}
		}
	}
	
}

// tablica select przeznaczenia /////////////////////////////////////////////////////////////////////////////////////
	public function getDest()
	{
		$this->typ=NULL;
		
		$this->typ[] = array('id'=>0, 'nazwa'=>'Wszystkie' );
		
		$rowsByParent = array();
		$result = Db::select('root', '', '*', "poziom ASC, rodzic ASC, sort ASC, id DESC");
		while ($row = Db::fetch($result)) {
			$level = (int) ($row['poziom'] ?? 0);
			if ($level < 0 || $level > 2) {
				continue;
			}

			$parentId = (int) ($row['rodzic'] ?? 0);
			if (!isset($rowsByParent[$parentId])) {
				$rowsByParent[$parentId] = array();
			}
			$rowsByParent[$parentId][] = $row;
		}
		Db::close();

		foreach (($rowsByParent[0] ?? array()) as $row) {
			if ((int) ($row['poziom'] ?? 0) !== 0) {
				continue;
			}
			$this->typ[] = array('id'=>$row['id'], 'nazwa'=>$row['nazwa']);

			foreach (($rowsByParent[(int) $row['id']] ?? array()) as $rowb) {
				if ((int) ($rowb['poziom'] ?? 0) !== 1) {
					continue;
				}
				$this->typ[] = array('id'=>$rowb['id'], 'nazwa'=>$row['nazwa'].' > '.$rowb['nazwa']);

				foreach (($rowsByParent[(int) $rowb['id']] ?? array()) as $rowc) {
					if ((int) ($rowc['poziom'] ?? 0) !== 2) {
						continue;
					}
					$this->typ[] = array('id'=>$rowc['id'], 'nazwa'=>$row['nazwa'].' > '.$rowb['nazwa'].' > '.$rowc['nazwa']);
				}
			}
		}
		
		return $this->typ;
	}
	
	
// TABELA INDEX
function getRoot()
	{
		
	
	
	$tabela = NULL;
	global $sky;
	$poziomy = $sky['boxdest'];
	
	$step=0;
			$result = Db::select(self::TAB, "", '*',  "id ASC");
			while ($row = Db::fetch($result)) {
				$tenpoziom = '';
				
				foreach ($poziomy as $itemp) {
				if($row['dest']==$itemp['id']){ $tenpoziom = $itemp['nazwa']; }
				}
			
				
				$tabela .= xform::TR();
				$tabela .= xform::TD($row['id']);
				$tabela .= xform::TD($row['nazwa']);
				
				$tabela .= xform::TD($this->getNameTyp($row['typ']));
				$tabela .= xform::TD($tenpoziom);
				$tabela .= xform::TD($row['sort']);
				
				// edycja ///////////////////////////////////////////////////////////////////////////	
				$tabela .= xform::TD(xform::aButton(framework::getUrla('edit/'.$row['id']), 'fa-edit', 'info'));
					 
				// usuń ////////////////////////////////////////////////////////////////////////////
				$tabela .= xform::TD(xform::delButton($step, framework::getUrla('del/'.$row['id']), 'blok'));
				
				$tabela .= xform::endTR();		
				$step++;
				
			}
	Db::close();
		
	return 	$tabela;
	}
	
//  tablica select typów /////////////////////////////////////////////////////////////////////////////////////////
public function getTypy(){
		$this->typ=NULL;
		$this->typ[] = array('id'=>'html', 'nazwa'=>'HTML');
		$this->typ[] = array('id'=>'rootbox', 'nazwa'=>'Rootbox migrated');
		return $this->typ;
		
		 // Łączymy z bazą danych
		$result = Db::select(self::TABT);
		while ($row = Db::fetch($result)) {
			$this->typ[] = array('id'=>$row['id'], 'nazwa'=>$row['nazwa']);
		}
		Db::close();
		
		return $this->typ;
}	

//  czy wyswig/////////////////////////////////////////////////////////////////////////////////////////
	public function czyWyswig($id)
	{
		return 1;

		 // Łączymy z bazą danych
		//$result = Db::query("SELECT * FROM typ_box WHERE id=".$id);
		$result = Db::select(self::TABT, ['id' => (int) $id]);
		while ($row = Db::fetch($result)) {
			return  $row['czywyswig'];
		}
		Db::close();
		
	}
	
// code typu boxa //////////////////////////////////////////////////////////////////////////////////////////////
	private function getNameTyp($typ){
		if ($typ === 'rootbox') {
			return 'Rootbox migrated';
		}

		return 'HTML';
		
		
			//$result = Db::query("SELECT nazwa FROM typ_box WHERE id='".$typ."' ");
			$result = Db::select(self::TABT, ['id' => (int) $typ], 'nazwa');
			while ($row = Db::fetch($result)){  return $row['nazwa'];  }			
		Db::close();

	}
	
	
	
	
}
?> 
