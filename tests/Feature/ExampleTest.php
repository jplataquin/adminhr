<?php

it('returns a successful response and displays employee portal link', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
    $response->assertSee('Employee Portal');
    $response->assertSee(route('portal.login'));
});
