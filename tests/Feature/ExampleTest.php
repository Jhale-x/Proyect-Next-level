<?php

test('the public root redirects to the institutional portal', function () {
    $response = $this->get('/');

    $response->assertRedirect(route('portal'));
});
