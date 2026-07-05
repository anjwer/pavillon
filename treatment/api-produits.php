<?php

    require '../inc/function.php';

    // phpinfo();

    echo json_encode(findAllProduits($_GET['label'] ?? null));

?>