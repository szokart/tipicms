<?php
///////////////////////////////////////////////////////////////////////////////////////////////
// system zarzadzania trescia cmsHOT dedytkowany //////////////////////////////////////////////
// created by Septsite [www.septsite.pl] //////////////////////////////////////////////////////
///////////////////////////////////////////////////////////////////////////////////////////////

class Head
{
    private $title;
    private $description;
    private $keywords;
    private string $plus = '';

    private $mety;

    public function tdkHead()
    {
        global $infosite;

        $pageTitle = '';

        if (isset($infosite['tytul_meta']) && trim((string) $infosite['tytul_meta']) !== '') {
            $pageTitle = trim((string) $infosite['tytul_meta']);
        } elseif (isset($infosite['name_site']) && trim((string) $infosite['name_site']) !== '') {
            $pageTitle = trim((string) $infosite['name_site']);
        } elseif (isset($infosite['module']) && trim((string) $infosite['module']) !== '') {
            $pageTitle = ucfirst(trim((string) $infosite['module']));
        } else {
            $pageTitle = 'Panel';
        }

        $this->title = $pageTitle.' — TIPI admin';
        $this->plus = '';

        $this->mety = '
		<title>'.htmlspecialchars($this->title, ENT_QUOTES, 'UTF-8').'</title>
		'.$this->plus;

        return $this->mety;
    }

    public function headPlus()
    {
        global $infosite;
        $plus_head_url = 'panel/strukture/head/';

        //$plus_head = $plus_head_url.$infosite['module'].'.php'; // opcja do usunięcia
        //if(file_exists($plus_head)){ include_once($plus_head); } // opcja do usunięcia

        $plus_head = 'panel/strukture/general/'.$infosite['module'].'/plus/head.php';
        if (file_exists($plus_head)) {
            include_once($plus_head);
        }
    }

    public function footerPlus()
    {
        global $infosite;
        //$plus_head_url= 'panel/strukture/footer/';

        //$plus_head = $plus_head_url.$infosite['module'].'.php'; // opcja do usunięcia
        //if(file_exists($plus_head)){ include_once($plus_head); } // opcja do usunięcia

        $plus_head = 'panel/strukture/general/'.$infosite['module'].'/plus/footer.php';
        if (file_exists($plus_head)) {
            include_once($plus_head);
        }

        if (isset($_SESSION['typedit'])) {

        //$plus_head = $plus_head_url.$_SESSION['typedit'].'.php'; // opcja do usunięcia
            //if(file_exists($plus_head)){ include_once($plus_head); } // opcja do usunięcia

            $plus_head = 'panel/strukture/general/'.$_SESSION['typedit'].'/plus/footer.php';
            if (file_exists($plus_head)) {
                include_once($plus_head);
            }

            unset($_SESSION['typedit']);
        }
    }

    public function getDefault($name)
    {
        $plus_head = 'panel/strukture/footer/'.$name.'.php';
        if (file_exists($plus_head)) {
            include_once($plus_head);
        }
    }
}
