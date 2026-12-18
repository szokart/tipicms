<?php
class tipi
{
    // uruchamienie kontrolera dla każdego modułu //
    public static function controller($typ)
    {
        $className = strtolower($typ);
        if (preg_match('/^[a-z][0-9a-z]*(_[0-9a-z]+)*$/i', $typ)) {
            if (file_exists("tipi/local/".$typ."/controller.php")) {
                require "tipi/local/".$typ."/controller.php";
            } else {
                require "tipi/core/".$typ."/controller.php";
            }
        } else {
            require "tipi/core/error/controller.php";
        }
    }

    public static function val($array, $index)
    {
        if (isset($array[$index])) {
            return $array[$index];
        }

        return '';
    }

    public static function setMsg($text, $id = 2)
    {
        $msg = $_SESSION['msg'] ?? array();
        $msg[$id][] = $text;
        $_SESSION['msg'] = $msg;
    }

    public static function echoMsg()
    {

       //0-error; 1-info; 2-success; 3-oznaczanie pól błędów
        $msg = null;
        if (isset($_SESSION['msg'])) {
            $msg = $_SESSION['msg'];
        }

        if ($msg != null && count($msg) > 0) {
            if (isset($msg[0])) {
                if ($msg[0] && count($msg[0]) > 0) {
                    echo '<div class="alert alert-danger alert-dismissible"><button class="close" type="button" data-dismiss="alert" aria-hidden="true">×</button>';
                    foreach ($msg[0] as $imsg) {
                        echo '<h4><i class="icon fa fa-ban"></i>'.$imsg.'</h4>';
                    }
                    echo '</div>';
                }
            }
            if (isset($msg[1])) {
                if ($msg[1] && count($msg[1]) > 0) {
                    echo '<div class="alert alert-info alert-dismissible"><button class="close" type="button" data-dismiss="alert" aria-hidden="true">×</button>';
                    foreach ($msg[1] as $imsg) {
                        echo '<h4><i class="icon fa fa-info"></i>'.$imsg.'</h4>';
                    }
                    echo '</div>';
                }
            }

            if (isset($msg[2]) && count($msg[2]) > 0) {
                echo '<div class="alert alert-success alert-dismissible"><button class="close" type="button" data-dismiss="alert" aria-hidden="true">×</button>';
                foreach ($msg[2] as $imsg) {
                    echo '<h4><i class="icon fa fa-check"></i>'.$imsg.'</h4>';
                }
                echo '</div>';
            }

            $_SESSION['msg'] = null;
        }
    }
}
