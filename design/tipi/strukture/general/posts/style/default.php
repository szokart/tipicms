<!-- ===================== Breadcrumbs section ======================= -->
        <section class="breadCrumbArea blogPage">
            <div class="breadOverlay"></div>
            <div class="container">
                <div class="row">
                    <div class="col-12 text-center">
                        <div class="breadContent">
                            <h1>
                             <?php
                             $searchPhrase = isset($_GET['s']) ? trim((string) $_GET['s']) : '';
                             if ($searchPhrase !== '') {
                                 echo '<span> szukana fraza "'.htmlspecialchars($searchPhrase, ENT_QUOTES, 'UTF-8').'" </span>';
                             } else {
                                 echo htmlspecialchars((string) ($infosite['name_site'] ?? ''), ENT_QUOTES, 'UTF-8');
                             }
                             ?>
                            </h1>
                        </div>
                    </div>
                </div>
            </div>
        </section>
<!-- ===================== Blog Post section ======================= -->


<?php $blocks->getBox(4); //Nad centralna kolumna ?>


<!-- ===================== Blog Category section ======================= -->
        <section class="blogCateArea">
            <div class="container">
                <div class="row">
                
                
<?php $step=1; ?>
<?php $itemsPostList = is_array($items_post ?? null) ? $items_post : array(); ?>
<?php if (!empty($itemsPostList)): ?>
<?php foreach($itemsPostList as $itemx): ?>
<?php
// czy kobiece mysli //
$tab_dzial = explode(",", $itemx['dzial'] ?? '');

$czykom = 'n';
for($r=0;$r<count($tab_dzial); $r++){
	if($tab_dzial[$r]=='@16@'){ $czykom = 'y';}
}


?>
                
                
                    <div class="col-12 col-sm-6 wow fadeInUp" data-wow-duration="700ms" data-wow-delay="300ms">
                        <div class="blogPostContent">
                            <div class="row">
                                <div class="col-4 smallAuthor">
                                    <a href="<?php echo $posts->getAdres($itemx['url'], $itemx['gdzial']); ?>">
                                        <img class="image_fade img-fluid" style="width:100%;height:auto;" loading="lazy" src="<?php echo $posts->getImg($itemx['foto'], 'mini') ?>" alt="<?php echo htmlspecialchars($itemx['nazwa'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                    </a>
                                </div>
                                <div class="col-8 blogPost">
                                    <h5><a href="<?php echo $posts->getAdres($itemx['url'], $itemx['gdzial']); ?>"><?php echo $itemx['nazwa']; ?></a></h5>
                                    <p><?php echo $posts->getShortOpis($itemx['tresc']); ?></p>
                                    <?php $postedAt = $itemx['data'] ?? ($itemx['czasp'] ?? ''); ?>
                                    <p class="postedBy"><?php echo $postedAt; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                   
                <?php $step++; ?>
<?php endforeach; ?>
<?php endif; ?>
                
                
                
                </div>
                
                <?php echo $posts->getPodstrony(); ?>
                
            </div>
            
            
        </section>





