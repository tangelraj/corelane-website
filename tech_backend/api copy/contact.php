<?php
declare(strict_types=1);

require_once __DIR__ . "/../includes/content.php";

contentApi(function () {

    return getSection("contact_section");

});
