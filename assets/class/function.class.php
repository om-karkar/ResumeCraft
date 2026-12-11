<?php
    class Functions
    {
        public function redirect($address)
        {
            header("Location:".$address);
        }    
    }

    $fn = new Functions();
?>