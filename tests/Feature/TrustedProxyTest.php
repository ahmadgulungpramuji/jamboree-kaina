<?php

declare(strict_types=1);

test('request dari proxy dianggap aman saat X-Forwarded-Proto https', function () {
    $this->withHeaders(['X-Forwarded-Proto' => 'https'])->get('/up');

    expect(request()->isSecure())->toBeTrue();
});

test('request tanpa header proxy tetap dianggap http', function () {
    $this->get('/up');

    expect(request()->isSecure())->toBeFalse();
});
