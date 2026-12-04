<?php
declare(strict_types=1);

require_once __DIR__ . "/../includes/content.php";

contentApi(function () {

    return [
        "section" => getSection("why_choose_section"),
        "items" => getItems("why_choose_items"),
    ];

});
