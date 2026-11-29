<?php

it('answers favicon requests without auth or noise', function () {
    $this->get('/favicon.ico')->assertNoContent();
});
