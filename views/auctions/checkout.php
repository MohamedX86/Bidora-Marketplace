<?php

header(
    'Location: index.php?page=checkout&auction_id='
    . (int)$auction['id'],
    true,
    303
);

exit;