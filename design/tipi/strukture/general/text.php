<?php 
$data = $text->getData();
?> 

<h1 class="margin-bottom"><?php echo $data['name_site']; ?></h1>
<?php //echo $data['tresc']; ?>  
<?php echo Wind::popTresc($data['tresc']); ?>  


